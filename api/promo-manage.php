<?php
require_once __DIR__ . "/bootstrap.php";
require_once __DIR__ . "/promo-common.php";
$agencyId = require_agency();

if (!promo_tables_ready($conn)) {
    json_response(["error" => "Promo codes need a one-time database update. Ask the administrator to run migration-promo-waitlist.sql in phpMyAdmin."], 503);
}

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    $stmt = $conn->prepare("SELECT id, code, discount_type, discount_value, valid_from, valid_until, max_uses, used_count, is_active FROM promo_codes WHERE agency_id = ? ORDER BY id DESC");
    $stmt->execute([$agencyId]);
    json_response($stmt->fetchAll(PDO::FETCH_ASSOC));
}

$action = $_POST["action"] ?? "";

if ($action === "create") {
    $code = promo_clean_code($_POST["code"] ?? "");
    $type = ($_POST["discount_type"] ?? "") === "fixed" ? "fixed" : "percent";
    $value = (int) ($_POST["discount_value"] ?? 0);
    $from = trim($_POST["valid_from"] ?? "");
    $until = trim($_POST["valid_until"] ?? "");
    $max = trim($_POST["max_uses"] ?? "");

    if (strlen($code) < 3 || strlen($code) > 30) json_response(["error" => "The code must be 3 to 30 letters or digits."], 400);
    if ($type === "percent" && ($value < 1 || $value > 90)) json_response(["error" => "A percentage discount must be between 1 and 90."], 400);
    if ($type === "fixed" && ($value < 100 || $value > 1000000)) json_response(["error" => "A fixed discount must be at least 100 XAF."], 400);

    $d = fn($s) => $s !== "" && preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) && strtotime($s) !== false;
    if ($from !== "" && !$d($from)) json_response(["error" => "Invalid start date."], 400);
    if ($until !== "" && !$d($until)) json_response(["error" => "Invalid end date."], 400);
    if ($from !== "" && $until !== "" && $until < $from) json_response(["error" => "The end date is before the start date."], 400);
    if ($until !== "" && $until < date("Y-m-d")) json_response(["error" => "The end date is in the past."], 400);
    if ($max !== "" && (!ctype_digit($max) || (int) $max < 1 || (int) $max > 100000)) json_response(["error" => "Maximum uses must be a whole number of 1 or more."], 400);

    try {
        $conn->prepare("INSERT INTO promo_codes (agency_id, code, discount_type, discount_value, valid_from, valid_until, max_uses) VALUES (?,?,?,?,?,?,?)")
            ->execute([$agencyId, $code, $type, $value, $from ?: null, $until ?: null, $max === "" ? null : (int) $max]);
    } catch (PDOException $e) {
        if ($e->getCode() == "23000") json_response(["error" => "That code already exists. Choose another one."], 409);
        throw $e;
    }
    log_activity($conn, $agencyId, $_SESSION["user_id"], "Created promo code $code.");
    json_response(["success" => true, "message" => "Promo code $code created."]);
}

$id = (int) ($_POST["id"] ?? 0);
$stmt = $conn->prepare("SELECT id, code, is_active FROM promo_codes WHERE id = ? AND agency_id = ?");
$stmt->execute([$id, $agencyId]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) json_response(["error" => "Promo code not found."], 404);

if ($action === "toggle") {
    $new = $row["is_active"] ? 0 : 1;
    $conn->prepare("UPDATE promo_codes SET is_active = ? WHERE id = ?")->execute([$new, $id]);
    json_response(["success" => true, "message" => $new ? "Code activated." : "Code paused."]);
}
if ($action === "delete") {
    $conn->prepare("DELETE FROM promo_codes WHERE id = ?")->execute([$id]);
    log_activity($conn, $agencyId, $_SESSION["user_id"], "Deleted promo code " . $row["code"] . ".");
    json_response(["success" => true, "message" => "Code deleted."]);
}
json_response(["error" => "Unknown action."], 400);
