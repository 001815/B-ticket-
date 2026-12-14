<?php
require_once __DIR__ . "/bootstrap.php";
require_role("admin");

$agencyId = (int) ($_GET["agency_id"] ?? 0);
$status = $_GET["status"] ?? "";

$sql = "
    SELECT
        bookings.id, bookings.reference, bookings.passenger_name, bookings.passenger_phone,
        bookings.seat_no, bookings.amount, bookings.status, bookings.booking_date,
        agencies.name AS agency_name,
        trips.from_city, trips.to_city, trips.travel_date
    FROM bookings
    JOIN agencies ON bookings.agency_id = agencies.id
    JOIN trips ON bookings.trip_id = trips.id
    WHERE 1=1
";

$params = [];

if ($agencyId) {
    $sql .= " AND agencies.id = ?";
    $params[] = $agencyId;
}

if ($status && in_array($status, ["Pending", "Confirmed", "Cancelled"])) {
    $sql .= " AND bookings.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY bookings.id DESC LIMIT 500";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

json_response($stmt->fetchAll());
