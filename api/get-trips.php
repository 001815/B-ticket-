<?php
require_once __DIR__ . "/bootstrap.php";
$agencyId = require_agency();

$stmt = $conn->prepare("
    SELECT
        trips.*,
        buses.plate_number AS bus_plate,
        buses.total_seats AS total_seats,
        (SELECT COUNT(*) FROM bookings WHERE bookings.trip_id = trips.id AND bookings.status != 'Cancelled') AS booked
    FROM trips
    JOIN buses ON trips.bus_id = buses.id
    WHERE trips.agency_id = ?
    ORDER BY trips.travel_date DESC, trips.departure_time DESC
");
$stmt->execute([$agencyId]);

json_response($stmt->fetchAll());
