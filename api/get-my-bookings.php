<?php
require_once __DIR__ . "/bootstrap.php";
$userId = require_login();

$limit = (int) ($_GET["limit"] ?? 20);
if ($limit < 1 || $limit > 100) $limit = 20;

$stmt = $conn->prepare("
    SELECT
        bookings.id, bookings.reference, bookings.seat_no AS seat, bookings.status, bookings.amount,
        trips.from_city, trips.to_city, trips.travel_date, trips.departure_time,
        agencies.name AS agency,
        (reviews.id IS NOT NULL) AS reviewed
    FROM bookings
    JOIN trips ON bookings.trip_id = trips.id
    LEFT JOIN agencies ON agencies.id = trips.agency_id
    LEFT JOIN reviews ON reviews.booking_id = bookings.id
    WHERE bookings.user_id = ?
    ORDER BY bookings.id DESC
    LIMIT $limit
");
$stmt->execute([$userId]);
$rows = $stmt->fetchAll();

$today = date("Y-m-d");

foreach ($rows as &$r) {
    $r["reviewed"] = (bool) $r["reviewed"];
    $r["can_review"] = $r["status"] === "Confirmed" && $r["travel_date"] < $today && !$r["reviewed"];
    $r["departure_time"] = $r["travel_date"] . " " . $r["departure_time"];
}

json_response($rows);

// (re-upload marker)
