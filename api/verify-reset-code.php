<?php
require_once __DIR__ . "/bootstrap.php";

const MAX_RESET_ATTEMPTS = 5;

$phone = preg_replace('/[\s-]+/', "", trim($_POST["phone"] ?? ""));
$code  = trim($_POST["code"] ?? "");

if (!$phone || !$code) {
    json_response(["success" => false, "message" => "Please enter the verification code."]);
}

// Latest live code for this phone
$stmt = $conn->prepare("
    SELECT id, code, attempts FROM password_resets
    WHERE identifier = ? AND used = 0 AND expires_at > NOW()
    ORDER BY id DESC LIMIT 1
");
$stmt->execute([$phone]);
$reset = $stmt->fetch();

if (!$reset || (int) $reset["attempts"] >= MAX_RESET_ATTEMPTS) {
    json_response(["success" => false, "message" => "Invalid or expired code. Please request a new one."]);
}

if (!hash_equals((string) $reset["code"], $code)) {
    $conn->prepare("UPDATE password_resets SET attempts = attempts + 1 WHERE id = ?")->execute([$reset["id"]]);
    json_response(["success" => false, "message" => "Invalid or expired code."]);
}

json_response(["success" => true, "message" => "Code verified."]);
