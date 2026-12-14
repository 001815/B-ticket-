<?php
require_once __DIR__ . "/bootstrap.php";
require_role("admin");

$agencyId = (int) ($_GET["agency_id"] ?? 0);
$status = $_GET["status"] ?? "";

$sql = "
    SELECT
        payments.id, payments.amount, payments.method, payments.status AS payment_status,
        payments.transaction_ref, payments.paid_at, payments.created_at,
        bookings.reference, bookings.passenger_name, bookings.status AS booking_status,
        agencies.id AS agency_id, agencies.name AS agency_name,
        trips.from_city, trips.to_city, trips.travel_date
    FROM payments
    JOIN bookings ON payments.booking_id = bookings.id
    JOIN agencies ON bookings.agency_id = agencies.id
    JOIN trips ON bookings.trip_id = trips.id
    WHERE 1=1
";

$params = [];

if ($agencyId) {
    $sql .= " AND agencies.id = ?";
    $params[] = $agencyId;
}

if ($status && in_array($status, ["Pending", "Paid", "Failed"])) {
    $sql .= " AND payments.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY payments.id DESC LIMIT 500";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

json_response($stmt->fetchAll());
