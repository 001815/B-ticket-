<?php
require_once __DIR__ . "/bootstrap.php";
$userId = require_login();

if (($_SESSION["role"] ?? "") !== "passenger") {
    json_response(["success" => false, "message" => "Only passengers can cancel their own bookings."], 403);
}

$bookingId = (int) ($_POST["booking_id"] ?? 0);

if (!$bookingId) {
    json_response(["success" => false, "message" => "Missing booking id."]);
}

// Confirm this booking belongs to the passenger, and pull the trip date to check it hasn't already happened
$stmt = $conn->prepare("
    SELECT bookings.status, bookings.reference, trips.travel_date, trips.departure_time
    FROM bookings
    JOIN trips ON bookings.trip_id = trips.id
    WHERE bookings.id = ? AND bookings.user_id = ?
");
$stmt->execute([$bookingId, $userId]);
$booking = $stmt->fetch();

if (!$booking) {
    json_response(["success" => false, "message" => "Booking not found."]);
}

if ($booking["status"] === "Cancelled") {
    json_response(["success" => false, "message" => "This booking is already cancelled."]);
}

$departureDateTime = strtotime($booking["travel_date"] . " " . $booking["departure_time"]);

if ($departureDateTime <= time()) {
    json_response(["success" => false, "message" => "This trip has already departed and can no longer be cancelled."]);
}

// Cancel the booking. No refund policy — the payment stays exactly as it
// is (still "Paid"), the money is forfeited, and this just frees the seat
// for someone else to book.
$conn->prepare("UPDATE bookings SET status = 'Cancelled', cancel_token = id WHERE id = ? AND user_id = ?")
     ->execute([$bookingId, $userId]);

json_response(["success" => true, "message" => "Booking {$booking['reference']} has been cancelled."]);
