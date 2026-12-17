<?php
require_once __DIR__ . "/bootstrap.php";
require_once __DIR__ . "/boarding-common.php";
$agencyId = require_agency();
boarding_require_column($conn);

$ref = boarding_clean_reference($_GET["ref"] ?? "");
if ($ref === "") {
    json_response(["error" => "That does not look like a ticket reference (example: TG-AB12CD or TG-AB12CD-S3)."], 400);
}

$stmt = $conn->prepare("
    SELECT b.id, b.reference, b.seat_no, b.passenger_name, b.passenger_phone, b.status, b.boarded_at,
           t.id AS trip_id, t.from_city, t.to_city, t.travel_date, t.departure_time, t.status AS trip_status,
           CURDATE() AS today
    FROM bookings b JOIN trips t ON t.id = b.trip_id
    WHERE b.agency_id = ? AND (b.reference = ? OR b.reference LIKE ?)
    ORDER BY b.seat_no
");
$stmt->execute([$agencyId, $ref, $ref . "-%"]);
$rows = $stmt->fetchAll();

if (!$rows) {
    json_response(["found" => false, "message" => "No ticket $ref found for your agency."]);
}

$tickets = [];
foreach ($rows as $r) {
    [$state, $text] = boarding_state($r);
    $tickets[] = [
        "id" => (int) $r["id"], "reference" => $r["reference"], "seat" => $r["seat_no"],
        "passenger" => $r["passenger_name"], "phone" => $r["passenger_phone"],
        "route" => $r["from_city"] . " → " . $r["to_city"], "date" => $r["travel_date"],
        "time" => substr($r["departure_time"], 0, 5), "state" => $state, "message" => $text,
    ];
}
json_response(["found" => true, "tickets" => $tickets]);
