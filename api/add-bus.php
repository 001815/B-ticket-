<?php
require_once __DIR__ . "/bootstrap.php";
$agencyId = require_agency();

$plate = trim($_POST["plate_number"] ?? "");
$busType = trim($_POST["bus_type"] ?? "");
$seats = (int) ($_POST["total_seats"] ?? 0);
$description = trim($_POST["description"] ?? "");
$maintenanceDate = trim($_POST["maintenance_date"] ?? "") ?: null;
$status = $_POST["status"] ?? "Active";

if (!$plate || !$busType || $seats < 1) {
    json_response(["error" => "Please fill in all required fields."], 400);
}

$check = $conn->prepare("SELECT id FROM buses WHERE plate_number = ?");
$check->execute([$plate]);
if ($check->rowCount() > 0) {
    json_response(["error" => "A bus with that plate number already exists."], 409);
}

$photoName = "";
if (!empty($_FILES["photo"]["name"])) {
    $uploadDir = __DIR__ . "/../uploads/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $ext = strtolower(pathinfo($_FILES["photo"]["name"], PATHINFO_EXTENSION));
    if (in_array($ext, ["jpg", "jpeg", "png", "webp"]) && is_valid_image_upload("photo")) {
        $photoName = "bus_" . time() . "_" . random_int(1000, 9999) . "." . $ext;
        move_uploaded_file($_FILES["photo"]["tmp_name"], $uploadDir . $photoName);
    }
}

$stmt = $conn->prepare("
    INSERT INTO buses (agency_id, plate_number, bus_type, total_seats, description, photo, maintenance_date, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");
$stmt->execute([$agencyId, $plate, $busType, $seats, $description, $photoName, $maintenanceDate, $status]);
$newId = (int) $conn->lastInsertId();

log_activity($conn, $agencyId, require_login(), "Bus \"$plate\" was added to the fleet.");

json_response(["message" => "Bus added successfully.", "id" => $newId]);
