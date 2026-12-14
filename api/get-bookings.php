<?php
require_once __DIR__ . "/bootstrap.php";
$agencyId = require_agency();

$stmt = $conn->prepare("
    SELECT
        bookings.id,
        bookings.reference AS ticket_no,
        bookings.passenger_name,
        bookings.passenger_phone AS phone,
        bookings.seat_no AS seat_number,
        bookings.amount,
        bookings.status,
        trips.from_city,
        trips.to_city,
        trips.travel_date
    FROM bookings
    JOIN trips ON bookings.trip_id = trips.id
    WHERE bookings.agency_id = ?
    ORDER BY bookings.id DESC
");
$stmt->execute([$agencyId]);

json_response($stmt->fetchAll());
