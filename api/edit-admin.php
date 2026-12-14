<?php
require_once __DIR__ . "/bootstrap.php";
require_role("admin");

$id = (int) ($_POST["id"] ?? 0);
$name = trim($_POST["name"] ?? "");
$email = trim($_POST["email"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$agencyId = (int) ($_POST["agency_id"] ?? 0);

if (!$id || !$name || !$email || !$phone || !$agencyId) {
    json_response(["error" => "Please fill in all required fields."], 400);
}

$stmt = $conn->prepare("
    UPDATE users
    SET full_name = ?, email = ?, phone = ?, agency_id = ?
    WHERE id = ? AND role = 'agency'
");
$stmt->execute([$name, $email, $phone, $agencyId, $id]);

log_activity($conn, $agencyId, require_login(), "Agency admin \"$name\" details were updated.");

json_response(["message" => "Administrator updated successfully."]);
