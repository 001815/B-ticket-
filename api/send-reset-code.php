<?php
require_once __DIR__ . "/bootstrap.php";
require_once __DIR__ . "/../sms-config.php";
require_once __DIR__ . "/Sms.php";

$phone = preg_replace('/[\s-]+/', "", trim($_POST["phone"] ?? ""));
$method = $_POST["method"] ?? "sms";

if (!$phone) {
    json_response(["success" => false, "message" => "Please enter your phone number."]);
}

$check = $conn->prepare("SELECT id FROM users WHERE phone = ?");
$check->execute([$phone]);

if ($check->rowCount() === 0) {
    // Don't reveal whether the number exists — respond the same way either way
    json_response(["success" => true, "message" => "If this number is registered, a verification code has been sent."]);
}

// Throttle: at most 3 codes per phone number per 15 minutes
$recent = $conn->prepare("
    SELECT COUNT(*) FROM password_resets
    WHERE identifier = ? AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
");
$recent->execute([$phone]);
if ((int) $recent->fetchColumn() >= 3) {
    json_response(["success" => false, "message" => "Too many requests. Please wait a few minutes and try again."], 429);
}

// Invalidate any earlier codes so only the newest one can ever work
$conn->prepare("UPDATE password_resets SET used = 1 WHERE identifier = ? AND used = 0")->execute([$phone]);

$code = (string) random_int(100000, 999999);

$stmt = $conn->prepare("
    INSERT INTO password_resets (identifier, code, expires_at)
    VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))
");
$stmt->execute([$phone, $code]);

$message = "Your B-Ticket verification code is $code. It expires in 10 minutes.";

$sms = new Sms();
$sent = $sms->send($phone, $message);

if (!$sent) {
    error_log("[SMS reset code] Failed to send to $phone: " . $sms->getLastError());
}

$response = [
    "success" => true,
    "message" => $sent
        ? "A verification code has been sent via " . strtoupper($method) . "."
        : "We couldn't send the code via SMS right now. Please try again shortly.",
];

// Only ever expose the code directly when debug mode is on — this should
// be false in production once SMS is confirmed working.
if (SMS_DEBUG_MODE) {
    $response["dev_code"] = $code;
}

json_response($response);
