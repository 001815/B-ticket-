<?php
require_once __DIR__ . "/bootstrap.php";
$userId = require_login();

$bookingId = (int) ($_GET["booking_id"] ?? 0);

if (!$bookingId) {
    json_response(["error" => "Missing booking id."], 400);
}

$stmt = $conn->prepare("
    SELECT bookings.*, trips.from_city, trips.to_city, trips.travel_date, trips.departure_time, agencies.name AS agency
    FROM bookings
    JOIN trips ON bookings.trip_id = trips.id
    JOIN agencies ON bookings.agency_id = agencies.id
    WHERE bookings.id = ?
");
$stmt->execute([$bookingId]);
$booking = $stmt->fetch();

if (!$booking) {
    json_response(["error" => "Booking not found."], 404);
}

// Only the passenger who made the booking (or a super admin) may view it
if ($booking["user_id"] != $userId && ($_SESSION["role"] ?? "") !== "admin") {
    json_response(["error" => "Not authorized to view this ticket."], 403);
}

// Bookings made together share a reference prefix, e.g. TG-9F3K7Q-S1, TG-9F3K7Q-S2
$prefix = preg_replace('/-S[A-Za-z0-9]+$/', '', $booking["reference"]);

$groupStmt = $conn->prepare("
    SELECT seat_no, amount FROM bookings
    WHERE reference LIKE ? AND trip_id = ? AND user_id = ?
");
$groupStmt->execute([$prefix . "-%", $booking["trip_id"], $booking["user_id"]]);
$group = $groupStmt->fetchAll();

$seats = array_column($group, "seat_no");
$totalAmount = array_sum(array_column($group, "amount"));

$payStmt = $conn->prepare("SELECT method, status FROM payments WHERE booking_id = ? LIMIT 1");
$payStmt->execute([$bookingId]);
$payment = $payStmt->fetch();

json_response([
    "ticket_no" => $prefix,
    "agency" => $booking["agency"],
    "passenger" => $booking["passenger_name"],
    "phone" => $booking["passenger_phone"],
    "from_city" => $booking["from_city"],
    "to_city" => $booking["to_city"],
    "departure_time" => $booking["travel_date"] . " " . $booking["departure_time"],
    "seats" => implode(", ", $seats),
    "amount" => $totalAmount,
    "payment_method" => $payment["method"] ?? "N/A",
    "status" => $booking["status"],
]);
