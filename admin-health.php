<?php
require_once __DIR__ . "/session.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: login.php");
    exit();
}

/*
 * System health: read-only checks that explain most "it stopped working" problems
 * (database, missing tables/columns, files cut off during upload, e-mail settings).
 * It never shows passwords or secret values.
 */

$checks = [];   // [section => [[ok(bool|null), label, detail], ...]]
function add(array &$checks, string $section, ?bool $ok, string $label, string $detail = ""): void {
    $checks[$section][] = [$ok, $label, $detail];
}

/* ---------- server ---------- */
add($checks, "Server", PHP_VERSION_ID >= 80000, "PHP version", PHP_VERSION);
foreach (["pdo_mysql", "mbstring", "json", "fileinfo"] as $ext) {
    add($checks, "Server", extension_loaded($ext), "PHP extension: $ext", extension_loaded($ext) ? "loaded" : "missing");
}
add($checks, "Server", true, "Server time", date("Y-m-d H:i:s") . " (" . date_default_timezone_get() . ")");

/* ---------- database ---------- */
$conn = null;
try {
    ob_start();
    require __DIR__ . "/db.php";
    ob_end_clean();
    if (isset($conn) && $conn instanceof PDO) {
        add($checks, "Database", true, "Connection", "connected");
        $ver = $conn->query("SELECT VERSION() AS v, NOW() AS n")->fetch(PDO::FETCH_ASSOC);
        add($checks, "Database", true, "Server version", $ver["v"]);
        add($checks, "Database", true, "Database time", $ver["n"] . " (this is the clock used to decide which trips are still in the future)");
    } else {
        add($checks, "Database", false, "Connection", "db.php did not create a connection");
    }
} catch (Throwable $e) {
    @ob_end_clean();
    add($checks, "Database", false, "Connection", "failed (" . get_class($e) . ")");
}

if ($conn instanceof PDO) {
    $tables = ["users", "agencies", "agency_settings", "buses", "trips", "bookings", "payments", "activity_logs", "password_resets", "reviews", "promo_codes", "waiting_list"];
    $existing = $conn->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $t) {
        $has = in_array($t, $existing, true);
        $detail = "missing - run the latest migration-*.sql file in phpMyAdmin";
        if ($has) {
            try { $detail = number_format((int) $conn->query("SELECT COUNT(*) FROM `$t`")->fetchColumn()) . " rows"; }
            catch (Throwable $e) { $detail = "exists, could not be read"; }
        }
        add($checks, "Database tables", $has, $t, $detail);
    }

    $cols = ["users" => ["failed_logins", "locked_until"], "bookings" => ["cancel_token", "boarded_at"], "password_resets" => ["attempts"]];
    foreach ($cols as $t => $list) {
        foreach ($list as $c) {
            try {
                $ok = (bool) $conn->query("SHOW COLUMNS FROM `$t` LIKE " . $conn->quote($c))->fetch();
            } catch (Throwable $e) { $ok = false; }
            add($checks, "Latest database changes", $ok, "$t.$c", $ok ? "present" : "missing - run migration-2026-12.sql");
        }
    }

    try {
        $admins = (int) $conn->query("SELECT COUNT(*) FROM users WHERE role='admin' AND status='Active'")->fetchColumn();
        add($checks, "Data", $admins >= 1, "Active admin accounts", (string) $admins);
        $up = (int) $conn->query("SELECT COUNT(*) FROM trips t JOIN buses b ON b.id=t.bus_id JOIN agencies a ON a.id=t.agency_id WHERE t.status='Active' AND b.status='Active' AND a.status='Active' AND TIMESTAMP(t.travel_date,t.departure_time) > NOW()")->fetchColumn();
        add($checks, "Data", $up > 0, "Bookable upcoming trips", (string) $up);
        $last = $conn->query("SELECT MAX(travel_date) FROM trips WHERE status='Active'")->fetchColumn();
        add($checks, "Data", $last !== null && $last >= date("Y-m-d", strtotime("+7 days")), "Trips scheduled until", $last ?: "none");
    } catch (Throwable $e) {
        add($checks, "Data", false, "Data checks", "could not run");
    }
}

/* ---------- files cut off during upload ---------- */
$empty = [];
$scanned = 0;
foreach (["", "api", "assets", "images"] as $sub) {
    $dir = __DIR__ . ($sub === "" ? "" : "/" . $sub);
    if (!is_dir($dir)) continue;
    $it = ($sub === "") ? new DirectoryIterator($dir) : new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!$f->isFile()) continue;
        if (!preg_match('/\.(php|js|css|svg|png|jpe?g|webp)$/i', $f->getFilename())) continue;
        $scanned++;
        if ($f->getSize() === 0) $empty[] = str_replace(__DIR__ . "/", "", $f->getPathname());
    }
}
add($checks, "Files", count($empty) === 0, "Empty files (uploads that got cut off)",
    count($empty) === 0 ? "none found among $scanned files" : implode(", ", array_slice($empty, 0, 12)) . (count($empty) > 12 ? " ..." : "") . " - delete these in the file manager, then re-run the deploy");
foreach (["db.php", "session.php", "api/bootstrap.php", "errors.js", "esc.js"] as $must) {
    $p = __DIR__ . "/" . $must;
    $ok = is_file($p) && filesize($p) > 0;
    add($checks, "Files", $ok, "Required file: $must", $ok ? number_format(filesize($p)) . " bytes" : "missing or empty");
}
$up = __DIR__ . "/uploads";
add($checks, "Files", is_dir($up) && is_writable($up), "uploads folder writable (logos and photos)", is_dir($up) ? (is_writable($up) ? "yes" : "no - set permissions to 755 or 775") : "folder missing");

/* ---------- e-mail / SMS ---------- */
try {
    ob_start(); require_once __DIR__ . "/mail-config.php"; ob_end_clean();
} catch (Throwable $e) { @ob_end_clean(); }
$smtp = defined("SMTP_HOST") && SMTP_HOST !== "" && defined("SMTP_USER") && SMTP_USER !== "" && defined("SMTP_PASS") && SMTP_PASS !== "";
add($checks, "E-mail", $smtp ? true : null, "Booking confirmation e-mails", $smtp ? "SMTP settings are filled in (not tested here)" : "not set up - bookings work, but no e-mail is sent");
try {
    ob_start(); require_once __DIR__ . "/sms-config.php"; ob_end_clean();
} catch (Throwable $e) { @ob_end_clean(); }
$sms = defined("SMS_API_KEY") && SMS_API_KEY !== "";
add($checks, "SMS", $sms ? true : null, "SMS provider key", $sms ? "set" : "not set (postponed) - SMS is off");

/* ---------- summary ---------- */
$bad = 0; $warn = 0;
foreach ($checks as $rows) foreach ($rows as $r) { if ($r[0] === false) $bad++; elseif ($r[0] === null) $warn++; }
function h($s) { return htmlspecialchars((string) $s, ENT_QUOTES, "UTF-8"); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>System health | B-TICKET</title>
<link href="vendor/css/bootstrap.min.css" rel="stylesheet">
<link href="vendor/fontawesome/css/all.min.css" rel="stylesheet">
<style>
body{background:#f4f7fb}
.summary{border-radius:16px;color:#fff;padding:22px 24px}
.summary.ok{background:linear-gradient(135deg,#198754,#20c997)}
.summary.bad{background:linear-gradient(135deg,#dc3545,#fd7e14)}
.card-sec{background:#fff;border-radius:14px;box-shadow:0 3px 12px rgba(0,0,0,.07);margin-bottom:18px;overflow:hidden}
.card-sec h2{font-size:15px;font-weight:700;margin:0;padding:14px 18px;background:#eef3fb;color:#0a2c66}
.row-chk{display:flex;gap:12px;padding:11px 18px;border-top:1px solid #eef0f3;align-items:flex-start}
.row-chk .ic{width:22px;flex:0 0 22px;text-align:center;padding-top:1px}
.row-chk .lbl{font-weight:600}
.row-chk .det{color:#6c757d;font-size:14px;word-break:break-word}
</style>
</head>
<body>
<div class="container py-4" style="max-width:860px">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h1 class="h4 m-0"><i class="fa fa-heart-pulse text-danger"></i> System health</h1>
        <div>
            <a href="admin-health.php" class="btn btn-outline-primary btn-sm"><i class="fa fa-rotate"></i> Run again</a>
            <a href="super-dashboard.php" class="btn btn-primary btn-sm">Dashboard</a>
        </div>
    </div>

    <div class="summary <?php echo $bad ? "bad" : "ok"; ?> mb-4">
        <div class="h5 m-0">
            <?php if ($bad): ?>
                <i class="fa fa-triangle-exclamation"></i> <?php echo $bad; ?> problem<?php echo $bad > 1 ? "s need" : " needs"; ?> attention
            <?php else: ?>
                <i class="fa fa-circle-check"></i> Everything important looks good
            <?php endif; ?>
        </div>
        <?php if ($warn): ?><div class="mt-1" style="opacity:.9"><?php echo $warn; ?> optional item<?php echo $warn > 1 ? "s" : ""; ?> not set up (shown in yellow).</div><?php endif; ?>
    </div>

    <?php foreach ($checks as $section => $rows): ?>
    <div class="card-sec">
        <h2><?php echo h($section); ?></h2>
        <?php foreach ($rows as [$ok, $label, $detail]): ?>
        <div class="row-chk">
            <div class="ic">
                <?php if ($ok === true): ?><i class="fa fa-circle-check text-success"></i>
                <?php elseif ($ok === null): ?><i class="fa fa-circle-minus text-warning"></i>
                <?php else: ?><i class="fa fa-circle-xmark text-danger"></i><?php endif; ?>
            </div>
            <div>
                <div class="lbl"><?php echo h($label); ?></div>
                <?php if ($detail !== ""): ?><div class="det"><?php echo h($detail); ?></div><?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>

    <p class="text-muted small">Checked <?php echo h(date("Y-m-d H:i:s")); ?>. This page only reads information; it changes nothing.</p>
</div>
</body>
</html>
