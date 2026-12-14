<?php
require_once __DIR__ . "/bootstrap.php";
$userId = require_login();

if (($_SESSION["role"] ?? "") !== "passenger") {
    json_response(["success" => false, "message" => "Only passengers can leave reviews."], 403);
}

$bookingId = (int) ($_POST["booking_id"] ?? 0);
$rating = (int) ($_POST["rating"] ?? 0);
$comment = trim($_POST["comment"] ?? "");

if (!$bookingId || $rating < 1 || $rating > 5) {
    json_response(["success" => false, "message" => "Please provide a rating between 1 and 5."]);
}

// Confirm this booking belongs to the passenger, is confirmed, and the trip has already happened
$stmt = $conn->prepare("
    SELECT bookings.agency_id, trips.travel_date
    FROM bookings
    JOIN trips ON bookings.trip_id = trips.id
    WHERE bookings.id = ? AND bookings.user_id = ? AND bookings.status = 'Confirmed'
");
$stmt->execute([$bookingId, $userId]);
$booking = $stmt->fetch();

if (!$booking) {
    json_response(["success" => false, "message" => "This booking could not be found or is not eligible for a review."]);
}

if ($booking["travel_date"] >= date("Y-m-d")) {
    json_response(["success" => false, "message" => "You can review a trip once it's completed."]);
}

try {
    $stmt = $conn->prepare("
        INSERT INTO reviews (booking_id, user_id, agency_id, rating, comment)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$bookingId, $userId, $booking["agency_id"], $rating, $comment ?: null]);

    json_response(["success" => true, "message" => "Thanks for your feedback!"]);

} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        json_response(["success" => false, "message" => "You've already reviewed this trip."]);
    }
    json_response(["success" => false, "message" => "Could not submit your review. Please try again."]);
}
