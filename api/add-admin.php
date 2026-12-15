<?php
require_once __DIR__ . "/bootstrap.php";
require_role("admin");

$name = trim($_POST["name"] ?? "");
$email = trim($_POST["email"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$password = $_POST["password"] ?? "";
$agencyId = (int) ($_POST["agency_id"] ?? 0);
$status = $_POST["status"] ?? "Active";

if (!$name || !$email || !$phone || !$password || !$agencyId) {
    json_response(["error" => "Please fill in all required fields."], 400);
}

$check = $conn->prepare("SELECT id FROM users WHERE email = ? OR phone = ?");
$check->execute([$email, $phone]);
if ($check->rowCount() > 0) {
    json_response(["error" => "That email or phone number is already in use."], 409);
}

$hashed = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("
    INSERT INTO users (full_name, email, phone, password, role, agency_id, status)
    VALUES (?, ?, ?, ?, 'agency', ?, ?)
");
$stmt->execute([$name, $email, $phone, $hashed, $agencyId, $status]);
$newId = (int) $conn->lastInsertId();

log_activity($conn, $agencyId, require_login(), "Agency admin \"$name\" was created.");

json_response(["message" => "Administrator created successfully.", "id" => $newId]);
