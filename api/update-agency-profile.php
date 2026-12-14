<?php
require_once __DIR__ . "/bootstrap.php";
$agencyId = require_agency();

$name = trim($_POST["name"] ?? "");
$email = trim($_POST["email"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$address = trim($_POST["address"] ?? "");

if (!$name || !$email || !$phone) {
    json_response(["error" => "Please fill in all required fields."], 400);
}

$logoClause = "";
$params = [$name, $email, $phone, $address];

if (!empty($_FILES["logo"]["name"])) {
    $uploadDir = __DIR__ . "/../uploads/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $ext = strtolower(pathinfo($_FILES["logo"]["name"], PATHINFO_EXTENSION));
    if (in_array($ext, ["jpg", "jpeg", "png", "webp"]) && is_valid_image_upload("logo")) {
        $logoName = "agency_" . time() . "_" . random_int(1000, 9999) . "." . $ext;
        move_uploaded_file($_FILES["logo"]["tmp_name"], $uploadDir . $logoName);
        $logoClause = ", logo = ?";
        $params[] = $logoName;
    }
}

$params[] = $agencyId;

$stmt = $conn->prepare("
    UPDATE agencies
    SET name = ?, email = ?, phone = ?, address = ? $logoClause
    WHERE id = ?
");
$stmt->execute($params);

// Keep the session name in sync if it's shown anywhere in the agency UI
$_SESSION["agency_name"] = $name;

log_activity($conn, $agencyId, require_login(), "Agency profile was updated.");

json_response(["message" => "Profile updated successfully."]);
