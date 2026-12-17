<?php
require_once __DIR__ . "/bootstrap.php";
require_once __DIR__ . "/boarding-common.php";
$agencyId = require_agency();
boarding_require_column($conn);

$tripId = (int) ($_GET["trip_id"] ?? 0);
$stmt = $conn->prepare("
    SELECT b.id, b.reference, b.seat_no, b.passenger_name, b.passenger_phone, b.status, b.boarded_at,
           t.travel_date, t.status AS trip_status, CURDATE() AS today
    FROM bookings b JOIN trips t ON t.id = b.trip_id
    WHERE b.trip_id = ? AND b.agency_id = ? AND b.status = 'Confirmed'
    ORDER BY CAST(SUBSTRING(b.seat_no, 2) AS UNSIGNED), b.seat_no
");
$stmt->execute([$tripId, $agencyId]);
$out = [];
foreach ($stmt->fetchAll() as $r) {
    [$state, $text] = boarding_state($r);
    $out[] = ["id" => (int) $r["id"], "reference" => $r["reference"], "seat" => $r["seat_no"],
              "passenger" => $r["passenger_name"], "phone" => $r["passenger_phone"], "state" => $state, "message" => $text];
}
json_response($out);
