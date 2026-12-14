<?php
require_once __DIR__ . "/bootstrap.php";
$userId = require_login();

$stmt = $conn->prepare("SELECT full_name, phone, email, gender, address, photo FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    json_response(["error" => "User not found."], 404);
}

json_response([
    "fullname" => $user["full_name"],
    "phone" => $user["phone"],
    "email" => $user["email"],
    "gender" => $user["gender"],
    "address" => $user["address"],
    "photo" => $user["photo"] ? "uploads/" . $user["photo"] : "",
]);
