<?php
require_once __DIR__ . "/bootstrap.php";
$agencyId = require_agency();

$busId = (int) ($_POST["bus_id"] ?? 0);
$fromCity = trim($_POST["from_city"] ?? "");
$toCity = trim($_POST["to_city"] ?? "");
$travelDate = trim($_POST["travel_date"] ?? "");
$departureTime = trim($_POST["departure_time"] ?? "");
$fare = (float) ($_POST["fare"] ?? 0);
$remarks = trim($_POST["remarks"] ?? "");

if (!$busId || !$fromCity || !$toCity || !$travelDate || !$departureTime || $fare <= 0) {
    json_response(["error" => "Please fill in all required fields."], 400);
}

// Confirm the bus belongs to this agency
$own = $conn->prepare("SELECT id FROM buses WHERE id = ? AND agency_id = ?");
$own->execute([$busId, $agencyId]);
if (!$own->fetch()) {
    json_response(["error" => "Invalid bus selected."], 400);
}

$stmt = $conn->prepare("
    INSERT INTO trips (agency_id, bus_id, from_city, to_city, travel_date, departure_time, fare, remarks, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Active')
");
$stmt->execute([$agencyId, $busId, $fromCity, $toCity, $travelDate, $departureTime, $fare, $remarks]);
$newId = (int) $conn->lastInsertId();

log_activity($conn, $agencyId, require_login(), "New trip added: $fromCity to $toCity on $travelDate.");

json_response(["message" => "Trip added successfully.", "id" => $newId]);
