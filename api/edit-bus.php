<?php
require_once __DIR__ . "/bootstrap.php";
$agencyId = require_agency();

$id = (int) ($_POST["id"] ?? 0);
$plate = trim($_POST["plate_number"] ?? "");
$busType = trim($_POST["bus_type"] ?? "");
$seats = (int) ($_POST["total_seats"] ?? 0);
$description = trim($_POST["description"] ?? "");
$maintenanceDate = trim($_POST["maintenance_date"] ?? "") ?: null;
$status = $_POST["status"] ?? "Active";

if (!$id || !$plate || !$busType || $seats < 1) {
    json_response(["error" => "Please fill in all required fields."], 400);
}

// Confirm the bus belongs to this agency before touching it
$own = $conn->prepare("SELECT photo FROM buses WHERE id = ? AND agency_id = ?");
$own->execute([$id, $agencyId]);
$bus = $own->fetch();

if (!$bus) {
    json_response(["error" => "Bus not found."], 404);
}

$photoName = $bus["photo"];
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
    UPDATE buses
    SET plate_number = ?, bus_type = ?, total_seats = ?, description = ?, photo = ?, maintenance_date = ?, status = ?
    WHERE id = ? AND agency_id = ?
");
$stmt->execute([$plate, $busType, $seats, $description, $photoName, $maintenanceDate, $status, $id, $agencyId]);

log_activity($conn, $agencyId, require_login(), "Bus \"$plate\" details were updated.");

json_response(["message" => "Bus updated successfully."]);
