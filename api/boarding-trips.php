<?php
require_once __DIR__ . "/bootstrap.php";
require_once __DIR__ . "/boarding-common.php";
$agencyId = require_agency();
boarding_require_column($conn);

/* Trips of this agency from yesterday to tomorrow, with booked/boarded counts. */
$stmt = $conn->prepare("
    SELECT t.id, t.from_city, t.to_city, t.travel_date, t.departure_time, t.status,
           buses.plate_number, buses.bus_type, buses.total_seats,
           (t.travel_date = CURDATE()) AS is_today,
           SUM(b.status = 'Confirmed') AS booked,
           SUM(b.status = 'Confirmed' AND b.boarded_at IS NOT NULL) AS boarded
    FROM trips t
    JOIN buses ON buses.id = t.bus_id
    LEFT JOIN bookings b ON b.trip_id = t.id
    WHERE t.agency_id = ? AND t.status <> 'Cancelled'
      AND t.travel_date BETWEEN DATE_SUB(CURDATE(), INTERVAL 1 DAY) AND DATE_ADD(CURDATE(), INTERVAL 1 DAY)
    GROUP BY t.id
    ORDER BY t.travel_date, t.departure_time
");
$stmt->execute([$agencyId]);
$out = [];
foreach ($stmt->fetchAll() as $r) {
    $out[] = [
        "id" => (int) $r["id"], "route" => $r["from_city"] . " → " . $r["to_city"], "date" => $r["travel_date"],
        "time" => substr($r["departure_time"], 0, 5), "bus" => $r["plate_number"] . " (" . $r["bus_type"] . ")",
        "seats" => (int) $r["total_seats"], "booked" => (int) $r["booked"], "boarded" => (int) $r["boarded"],
        "is_today" => (bool) $r["is_today"],
    ];
}
json_response($out);
