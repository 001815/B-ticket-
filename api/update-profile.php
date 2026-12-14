<?php
require_once __DIR__ . "/bootstrap.php";
$userId = require_login();

$fullname = trim($_POST["fullname"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$email = trim($_POST["email"] ?? "");
$gender = $_POST["gender"] ?? null;
$address = trim($_POST["address"] ?? "");

if (!$fullname || !$phone || !$email) {
    json_response(["error" => "Please fill in all required fields."], 400);
}

$check = $conn->prepare("SELECT id FROM users WHERE (email = ? OR phone = ?) AND id != ?");
$check->execute([$email, $phone, $userId]);
if ($check->rowCount() > 0) {
    json_response(["error" => "That email or phone number is already in use by another account."], 409);
}

$photoClause = "";
$params = [$fullname, $phone, $email, $gender, $address];

if (!empty($_FILES["photo"]["name"])) {
    $uploadDir = __DIR__ . "/../uploads/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $ext = strtolower(pathinfo($_FILES["photo"]["name"], PATHINFO_EXTENSION));
    if (in_array($ext, ["jpg", "jpeg", "png", "webp"]) && is_valid_image_upload("photo")) {
        $photoName = "user_" . time() . "_" . random_int(1000, 9999) . "." . $ext;
        move_uploaded_file($_FILES["photo"]["tmp_name"], $uploadDir . $photoName);
        $photoClause = ", photo = ?";
        $params[] = $photoName;
    }
}

$params[] = $userId;

$stmt = $conn->prepare("
    UPDATE users
    SET full_name = ?, phone = ?, email = ?, gender = ?, address = ? $photoClause
    WHERE id = ?
");
$stmt->execute($params);

$_SESSION["full_name"] = $fullname;
$_SESSION["email"] = $email;
$_SESSION["phone"] = $phone;

json_response(["message" => "Profile updated successfully."]);
