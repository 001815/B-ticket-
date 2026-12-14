<?php
require_once __DIR__ . "/bootstrap.php";
require_login();

$tripId = (int) ($_GET["trip_id"] ?? 0);

if (!$tripId) {
    json_response(["error" => "Missing trip id."], 400);
}

$stmt = $conn->prepare("
    SELECT
        trips.*,
        buses.plate_number, buses.bus_type, buses.total_seats,
        agencies.name AS agency_name
    FROM trips
    JOIN buses ON trips.bus_id = buses.id
    JOIN agencies ON trips.agency_id = agencies.id
    WHERE trips.id = ? AND trips.status = 'Active'
");
$stmt->execute([$tripId]);
$trip = $stmt->fetch();

if (!$trip) {
    json_response(["error" => "Trip not found or no longer available."], 404);
}

json_response($trip);
