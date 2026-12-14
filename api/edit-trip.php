<?php
require_once __DIR__ . "/bootstrap.php";
$agencyId = require_agency();

$id = (int) ($_POST["id"] ?? 0);
$busId = (int) ($_POST["bus_id"] ?? 0);
$fromCity = trim($_POST["from_city"] ?? "");
$toCity = trim($_POST["to_city"] ?? "");
$travelDate = trim($_POST["travel_date"] ?? "");
$departureTime = trim($_POST["departure_time"] ?? "");
$fare = (float) ($_POST["fare"] ?? 0);
$remarks = trim($_POST["remarks"] ?? "");

if (!$id || !$busId || !$fromCity || !$toCity || !$travelDate || !$departureTime || $fare <= 0) {
    json_response(["error" => "Please fill in all required fields."], 400);
}

$own = $conn->prepare("SELECT id FROM buses WHERE id = ? AND agency_id = ?");
$own->execute([$busId, $agencyId]);
if (!$own->fetch()) {
    json_response(["error" => "Invalid bus selected."], 400);
}

$stmt = $conn->prepare("
    UPDATE trips
    SET bus_id = ?, from_city = ?, to_city = ?, travel_date = ?, departure_time = ?, fare = ?, remarks = ?
    WHERE id = ? AND agency_id = ?
");
$stmt->execute([$busId, $fromCity, $toCity, $travelDate, $departureTime, $fare, $remarks, $id, $agencyId]);

log_activity($conn, $agencyId, require_login(), "Trip #$id was updated.");

json_response(["message" => "Trip updated successfully."]);
