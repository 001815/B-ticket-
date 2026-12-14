<?php
require_once __DIR__ . "/bootstrap.php";

const MAX_RESET_ATTEMPTS = 5;

$phone    = preg_replace('/[\s-]+/', "", trim($_POST["phone"] ?? ""));
$code     = trim($_POST["code"] ?? "");
$password = $_POST["password"] ?? "";

if (!$phone || !$code) {
    json_response(["success" => false, "message" => "Your verification session has expired. Please start again."]);
}
if (strlen($password) < 8) {
    json_response(["success" => false, "message" => "Password must be at least 8 characters."]);
}

// The code itself must be supplied and must match the latest live code.
// (Previously any unused code on file was enough, which let anyone reset
// any account that had requested a code.)
$stmt = $conn->prepare("
    SELECT id, code, attempts FROM password_resets
    WHERE identifier = ? AND used = 0 AND expires_at > NOW()
    ORDER BY id DESC LIMIT 1
");
$stmt->execute([$phone]);
$reset = $stmt->fetch();

if (!$reset || (int) $reset["attempts"] >= MAX_RESET_ATTEMPTS) {
    json_response(["success" => false, "message" => "Your verification session has expired. Please start again."]);
}

if (!hash_equals((string) $reset["code"], $code)) {
    $conn->prepare("UPDATE password_resets SET attempts = attempts + 1 WHERE id = ?")->execute([$reset["id"]]);
    json_response(["success" => false, "message" => "Invalid or expired code."]);
}

$user = $conn->prepare("SELECT id FROM users WHERE phone = ?");
$user->execute([$phone]);
$user = $user->fetch();

if (!$user) {
    json_response(["success" => false, "message" => "Account not found."]);
}

$hashed = password_hash($password, PASSWORD_DEFAULT);
$conn->prepare("UPDATE users SET password = ?, failed_logins = 0, locked_until = NULL WHERE id = ?")
     ->execute([$hashed, $user["id"]]);
$conn->prepare("UPDATE password_resets SET used = 1 WHERE identifier = ?")->execute([$phone]);

json_response(["success" => true, "message" => "Password reset successfully. You can now log in."]);
