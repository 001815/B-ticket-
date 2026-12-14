<?php
require_once __DIR__ . "/bootstrap.php";
$agencyId = require_agency();

$id = (int) ($_POST["id"] ?? 0);

if (!$id) {
    json_response(["error" => "Missing booking id."], 400);
}

$stmt = $conn->prepare("SELECT reference FROM bookings WHERE id = ? AND agency_id = ?");
$stmt->execute([$id, $agencyId]);
$booking = $stmt->fetch();

if (!$booking) {
    json_response(["error" => "Booking not found."], 404);
}

$conn->prepare("UPDATE bookings SET status = 'Cancelled', cancel_token = id WHERE id = ? AND agency_id = ?")
     ->execute([$id, $agencyId]);

// Reflect the cancellation on any associated payment record
$conn->prepare("UPDATE payments SET status = 'Failed' WHERE booking_id = ? AND status = 'Pending'")
     ->execute([$id]);

json_response(["message" => "Booking {$booking['reference']} has been cancelled."]);
