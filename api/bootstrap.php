<?php
// Shared API bootstrap (session, database, helpers).
/*
================================================================
 Shared bootstrap for every file inside /api/
 - Starts the session
 - Connects to the database
 - Provides helper functions for auth checks + JSON responses
================================================================
*/

// Never print PHP warnings/deprecations into the JSON (hosts run newer PHP than we test on); log them instead.
@ini_set("display_errors", "0");
@ini_set("log_errors", "1");

// If a script crashes (fatal error), answer with a JSON error instead of an empty page.
// Admins also get the reason, so problems on the live server can be diagnosed from the screen.
register_shutdown_function(function () {
    $e = error_get_last();
    if (!$e || !in_array($e["type"], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) return;
    error_log("[B-Ticket fatal] " . $e["message"] . " in " . $e["file"] . ":" . $e["line"]);
    while (ob_get_level() > 0) { @ob_end_clean(); }
    if (!headers_sent()) {
        http_response_code(500);
        header("Content-Type: application/json; charset=utf-8");
    }
    $detail = (($_SESSION["role"] ?? "") === "admin")
        ? ": " . basename($e["file"]) . " line " . $e["line"] . " - " . substr($e["message"], 0, 200) : "";
    echo json_encode(["error" => "Server error" . $detail]);
});

// Buffer everything so a stray blank line in any file can never corrupt the JSON answer.
if (ob_get_level() === 0) { ob_start(); }

require_once __DIR__ . "/../session.php";
require_once __DIR__ . "/../db.php";
if (ob_get_level() > 0) { @ob_clean(); } // drop anything the config files printed (BOM, blank lines)

header("Content-Type: application/json; charset=utf-8");

// CSRF defence: reject cross-site state-changing requests.
if (!is_same_origin_request()) {
    http_response_code(403);
    echo json_encode(["error" => "Cross-site request blocked."]);
    exit;
}

// Defence in depth against stored XSS: angle brackets are never legitimate in
// any field this app accepts, so strip them from all posted text (passwords
// are left untouched). Output is ALSO escaped on the pages (see esc.js).
foreach ($_POST as $__k => $__v) {
    if (is_string($__v) && stripos($__k, "pass") === false) {
        $_POST[$__k] = str_replace(["<", ">"], "", $__v);
    }
}
unset($__k, $__v);

/**
 * Send a JSON response and stop execution.
 */
function json_response($data, int $statusCode = 200) {
    while (ob_get_level() > 0) { @ob_end_clean(); }
    http_response_code($statusCode);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($data);
    exit;
}

/**
 * Send the JSON answer to the browser right away, THEN run slower work
 * (like sending an email) so the customer never waits for it.
 */
function json_response_then(array $data, callable $after, int $statusCode = 200): void {
    ignore_user_abort(true);
    @ini_set("zlib.output_compression", "0");
    if (function_exists("apache_setenv")) { @apache_setenv("no-gzip", "1"); }
    while (ob_get_level() > 0) { @ob_end_clean(); } // drop any stray output so Content-Length is exact
    http_response_code($statusCode);
    $body = json_encode($data);
    header("Content-Type: application/json; charset=utf-8");
    header("Content-Encoding: identity"); // stop the host compressing it (would break Content-Length)
    header("Content-Length: " . strlen($body));
    header("Connection: close");
    echo $body;
    while (ob_get_level() > 0) { @ob_end_flush(); }
    flush();
    if (function_exists("fastcgi_finish_request")) { fastcgi_finish_request(); }
    try { $after(); } catch (Throwable $e) { error_log("[after-response] " . $e->getMessage()); }
    exit;
}

/**
 * Re-check, against the database, that the logged-in account still exists
 * and is not suspended (and that its agency is still active). Without this a
 * suspended user would keep working until their session expired.
 * Result is cached for the request.
 */
function assert_account_active(): void {
    global $conn;
    static $checked = false;
    if ($checked) return;

    $stmt = $conn->prepare("SELECT role, status, agency_id FROM users WHERE id = ?");
    $stmt->execute([(int) $_SESSION["user_id"]]);
    $u = $stmt->fetch();

    if (!$u || strcasecmp((string) $u["status"], "Active") !== 0) {
        $_SESSION = [];
        session_destroy();
        json_response(["error" => "Your account is not active."], 403);
    }

    // Keep the session in sync with the database (role / agency may change).
    $_SESSION["role"] = $u["role"];
    $_SESSION["agency_id"] = $u["agency_id"];

    if ($u["role"] === "agency" && empty($u["agency_id"])) {
        json_response(["error" => "Your account is not linked to an agency."], 403);
    }
    if ($u["role"] === "agency" && !empty($u["agency_id"])) {
        $a = $conn->prepare("SELECT status FROM agencies WHERE id = ?");
        $a->execute([(int) $u["agency_id"]]);
        $st = $a->fetchColumn();
        if ($st === false || strcasecmp((string) $st, "Active") !== 0) {
            json_response(["error" => "Your agency is not active."], 403);
        }
    }
    $checked = true;
}

/**
 * Require the logged-in user to have a specific role.
 * Sends a 401/403 JSON error and stops execution otherwise.
 */
function require_role(string $role) {
    if (!isset($_SESSION["user_id"])) {
        json_response(["error" => "Not authenticated."], 401);
    }
    assert_account_active();
    if (($_SESSION["role"] ?? "") !== $role) {
        json_response(["error" => "Not authorized."], 403);
    }
}

/**
 * Require the logged-in user to be an active agency admin,
 * and return their agency_id.
 */
function require_agency(): int {
    require_role("agency");
    if (empty($_SESSION["agency_id"])) {
        json_response(["error" => "No agency linked to this account."], 403);
    }
    return (int) $_SESSION["agency_id"];
}

/**
 * Require any authenticated user (any role) and return their user_id.
 */
function require_login(): int {
    if (!isset($_SESSION["user_id"])) {
        json_response(["error" => "Not authenticated."], 401);
    }
    assert_account_active();
    return (int) $_SESSION["user_id"];
}

/**
 * Clean a free-text value coming from a client: trim, strip tags,
 * collapse control characters and cap the length.
 */
function clean_text($value, int $max = 255): string {
    $v = trim((string) $value);
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $v);
    $v = strip_tags($v);
    $v = str_replace(["<", ">"], "", $v);
    return mb_substr($v, 0, $max);
}

/**
 * True only for a real uploaded image (jpg/png/webp) of at most 3 MB.
 * Checks the actual file contents, not just the file name.
 */
function is_valid_image_upload(string $field = "photo"): bool {
    $f = $_FILES[$field] ?? null;
    if (!$f || ($f["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return false;
    if (!is_uploaded_file($f["tmp_name"]) || $f["size"] > 3 * 1024 * 1024) return false;
    $info = @getimagesize($f["tmp_name"]);
    return $info !== false && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true);
}

/**
 * Log an activity entry (used by add-activity.php and internally
 * by other endpoints so the dashboards have a live feed).
 */
function log_activity(PDO $conn, ?int $agencyId, ?int $userId, string $message) {
    $stmt = $conn->prepare("
        INSERT INTO activity_logs (agency_id, user_id, message)
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$agencyId, $userId, $message]);
}

/**
 * Generate a short unique booking reference, e.g. TG-9F3K7Q
 */
function generate_reference(PDO $conn): string {
    do {
        $ref = "TG-" . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        $stmt = $conn->prepare("SELECT id FROM bookings WHERE reference = ?");
        $stmt->execute([$ref]);
    } while ($stmt->rowCount() > 0);

    return $ref;
}

/**
 * Send a booking confirmation email to a passenger.
 * Never throws — a broken/unconfigured SMTP setup should never break
 * the booking flow that triggered this. Errors are logged instead.
 *
 * @param array $data Expected keys: to_email, to_name, reference,
 *                     agency, from_city, to_city, travel_date,
 *                     departure_time, seats (comma-separated string),
 *                     amount, ticket_url (link to confirmation.php)
 */
function send_booking_confirmation_email(array $data): bool {

    require_once __DIR__ . "/../mail-config.php";

    // Email is optional: with no SMTP settings the booking simply sends nothing.
    if (SMTP_HOST === "" || SMTP_USER === "" || SMTP_PASS === "") {
        return false;
    }

    require_once __DIR__ . "/Mailer.php";

    $subject = "Your B-Ticket booking is confirmed — {$data['reference']}";

    $html = "
    <div style='font-family:Segoe UI,sans-serif;background:#f4f7fb;padding:30px;'>
        <div style='max-width:520px;margin:0 auto;background:#fff;border-radius:14px;overflow:hidden;'>

            <div style='background:#0a2c66;color:#fff;padding:25px;text-align:center;'>
                <h2 style='margin:0;'>🚌 B-Ticket</h2>
                <p style='margin:5px 0 0;opacity:.85;'>Booking Confirmed</p>
            </div>

            <div style='padding:25px;color:#333;'>

                <p>Hi " . htmlspecialchars($data['to_name']) . ",</p>

                <p>Your trip is booked and paid for. Here are your details:</p>

                <table style='width:100%;border-collapse:collapse;margin:20px 0;'>
                    <tr><td style='padding:8px 0;color:#888;'>Ticket Reference</td><td style='padding:8px 0;text-align:right;font-weight:bold;'>" . htmlspecialchars($data['reference']) . "</td></tr>
                    <tr><td style='padding:8px 0;color:#888;'>Agency</td><td style='padding:8px 0;text-align:right;'>" . htmlspecialchars($data['agency']) . "</td></tr>
                    <tr><td style='padding:8px 0;color:#888;'>Route</td><td style='padding:8px 0;text-align:right;'>" . htmlspecialchars($data['from_city']) . " &rarr; " . htmlspecialchars($data['to_city']) . "</td></tr>
                    <tr><td style='padding:8px 0;color:#888;'>Travel Date</td><td style='padding:8px 0;text-align:right;'>" . htmlspecialchars($data['travel_date']) . " at " . htmlspecialchars($data['departure_time']) . "</td></tr>
                    <tr><td style='padding:8px 0;color:#888;'>Seat(s)</td><td style='padding:8px 0;text-align:right;'>" . htmlspecialchars($data['seats']) . "</td></tr>
                    <tr><td style='padding:8px 0;color:#888;'>Amount Paid</td><td style='padding:8px 0;text-align:right;font-weight:bold;'>XAF " . number_format((float) $data['amount']) . "</td></tr>
                </table>

                <div style='text-align:center;margin:25px 0;'>
                    <a href='" . htmlspecialchars($data['ticket_url']) . "' style='background:#0d6efd;color:#fff;padding:12px 28px;border-radius:8px;text-decoration:none;font-weight:600;display:inline-block;'>
                        View My Ticket
                    </a>
                </div>

                <p style='color:#888;font-size:13px;'>
                    Show your ticket's QR code at boarding. Safe travels!
                </p>

            </div>

        </div>
    </div>
    ";

    $mailer = new Mailer();
    $sent = $mailer->send($data['to_email'], $data['to_name'], $subject, $html);

    if (!$sent) {
        error_log("Booking confirmation email failed for {$data['reference']}: " . $mailer->getLastError());
    }

    return $sent;
}
