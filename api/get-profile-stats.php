<?php
require_once __DIR__ . "/bootstrap.php";
$userId = require_login();

$total = $conn->prepare("SELECT COUNT(*) AS c FROM bookings WHERE user_id = ?");
$total->execute([$userId]);
$total = (int) $total->fetch()["c"];

$completed = $conn->prepare("
    SELECT COUNT(*) AS c FROM bookings
    JOIN trips ON bookings.trip_id = trips.id
    WHERE bookings.user_id = ? AND bookings.status = 'Confirmed' AND trips.travel_date < CURDATE()
");
$completed->execute([$userId]);
$completed = (int) $completed->fetch()["c"];

$cancelled = $conn->prepare("SELECT COUNT(*) AS c FROM bookings WHERE user_id = ? AND status = 'Cancelled'");
$cancelled->execute([$userId]);
$cancelled = (int) $cancelled->fetch()["c"];

json_response([
    "total_bookings" => $total,
    "completed" => $completed,
    "cancelled" => $cancelled,
]);
