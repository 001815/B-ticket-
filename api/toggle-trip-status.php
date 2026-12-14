<?php
require_once __DIR__ . "/bootstrap.php";
$agencyId = require_agency();

$id = (int) ($_POST["id"] ?? 0);

if (!$id) {
    json_response(["error" => "Missing trip id."], 400);
}

$stmt = $conn->prepare("SELECT status FROM trips WHERE id = ? AND agency_id = ?");
$stmt->execute([$id, $agencyId]);
$trip = $stmt->fetch();

if (!$trip) {
    json_response(["error" => "Trip not found."], 404);
}

$newStatus = $trip["status"] === "Active" ? "Cancelled" : "Active";

$conn->prepare("UPDATE trips SET status = ? WHERE id = ? AND agency_id = ?")
     ->execute([$newStatus, $id, $agencyId]);

// If the trip is being cancelled, cancel its pending/confirmed bookings too
if ($newStatus === "Cancelled") {
    $conn->prepare("UPDATE bookings SET status = 'Cancelled', cancel_token = id WHERE trip_id = ? AND status != 'Cancelled'")
         ->execute([$id]);
}

json_response(["message" => "Status updated.", "status" => $newStatus]);
