<?php
require_once __DIR__ . "/bootstrap.php";
require_login();

$tripId = (int) ($_GET["trip_id"] ?? 0);

if (!$tripId) {
    json_response(["error" => "Missing trip id."], 400);
}

$stmt = $conn->prepare("
    SELECT buses.total_seats
    FROM trips JOIN buses ON trips.bus_id = buses.id
    WHERE trips.id = ?
");
$stmt->execute([$tripId]);
$trip = $stmt->fetch();

if (!$trip) {
    json_response(["error" => "Trip not found."], 404);
}

$totalSeats = (int) $trip["total_seats"];

$bookedStmt = $conn->prepare("
    SELECT seat_no FROM bookings
    WHERE trip_id = ? AND status != 'Cancelled'
");
$bookedStmt->execute([$tripId]);
$bookedSeats = array_column($bookedStmt->fetchAll(), "seat_no");

$seats = [];
for ($i = 1; $i <= $totalSeats; $i++) {
    $number = "S" . $i;
    $seats[] = [
        "number" => $number,
        "booked" => in_array($number, $bookedSeats) ? 1 : 0,
    ];
}

json_response($seats);
