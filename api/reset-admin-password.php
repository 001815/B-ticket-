<?php
require_once __DIR__ . "/bootstrap.php";
require_role("admin");

$id = (int) ($_POST["id"] ?? 0);
$password = $_POST["password"] ?? "";

if (!$id || strlen($password) < 6) {
    json_response(["error" => "Password must be at least 6 characters."], 400);
}

$hashed = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ? AND role = 'agency'");
$stmt->execute([$hashed, $id]);

json_response(["message" => "Password reset successfully."]);
