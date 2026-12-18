<?php
require_once __DIR__ . "/bootstrap.php";
$userId = require_login();
if (($_SESSION["role"] ?? "") !== "passenger") json_response(["success" => false, "message" => "Only passengers can join a waiting list."], 403);

$tripId = (int) ($_POST["trip_id"] ?? 0);
$name = clean_text($_POST["full_name"] ?? "", 120);
$phone = preg_replace('/[\s-]+/', "", clean_text($_POST["phone"] ?? "", 30));
$seats = max(1, min(10, (int) ($_POST["seats"] ?? 1)));

if ($tripId <= 0 || $name === "") json_response(["success" => false, "message" => "Please enter your name."], 400);
if (!preg_match('/^\+?[0-9]{8,15}$/', $phone)) json_response(["success" => false, "message" => "Please enter a valid phone number."], 400);

try { $conn->query("SELECT 1 FROM waiting_list LIMIT 1"); }
catch (Throwable $e) { json_response(["success" => false, "message" => "The waiting list is not available yet."], 503); }

$stmt = $conn->prepare("
    SELECT trips.id, trips.agency_id, buses.total_seats,
           (SELECT COUNT(*) FROM bookings WHERE bookings.trip_id = trips.id AND bookings.status != 'Cancelled') AS booked
    FROM trips JOIN buses ON buses.id = trips.bus_id
    WHERE trips.id = ? AND trips.status = 'Active' AND TIMESTAMP(trips.travel_date, trips.departure_time) > NOW()");
$stmt->execute([$tripId]);
$t = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$t) json_response(["success" => false, "message" => "This trip is no longer available."], 404);
if ((int) $t["total_seats"] - (int) $t["booked"] > 0) json_response(["success" => false, "message" => "This trip still has seats. Please book one directly."], 409);

try {
    $conn->prepare("INSERT INTO waiting_list (trip_id, agency_id, user_id, full_name, phone, seats_wanted) VALUES (?,?,?,?,?,?)")
        ->execute([$tripId, $t["agency_id"], $userId, $name, $phone, $seats]);
} catch (PDOException $e) {
    if ($e->getCode() == "23000") json_response(["success" => true, "message" => "You are already on the waiting list for this trip."]);
    throw $e;
}
json_response(["success" => true, "message" => "You are on the waiting list. The agency will call you if a seat becomes free."]);
