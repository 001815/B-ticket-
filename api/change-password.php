<?php
require_once __DIR__ . "/bootstrap.php";
$userId = require_login();

$current = $_POST["current_password"] ?? "";
$new = $_POST["new_password"] ?? "";
$confirm = $_POST["confirm_password"] ?? null;

if (!$current || !$new) {
    json_response(["success" => false, "message" => "Please fill in all password fields."]);
}

if ($confirm !== null && $new !== $confirm) {
    json_response(["success" => false, "message" => "New password and confirmation do not match."]);
}

if (strlen($new) < 6) {
    json_response(["success" => false, "message" => "New password must be at least 6 characters."]);
}

$stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user || !password_verify($current, $user["password"])) {
    json_response(["success" => false, "message" => "Current password is incorrect."]);
}

$hashed = password_hash($new, PASSWORD_DEFAULT);
$conn->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hashed, $userId]);

json_response(["success" => true, "message" => "Password changed successfully."]);
