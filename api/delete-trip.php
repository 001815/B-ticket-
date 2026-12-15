<?php
require_once __DIR__ . "/bootstrap.php";
$agencyId = require_agency();

$id = (int) ($_POST["id"] ?? 0);

if (!$id) {
    json_response(["error" => "Missing trip id."], 400);
}

$check = $conn->prepare("SELECT COUNT(*) AS c FROM bookings WHERE trip_id = ? AND status != 'Cancelled'");
$check->execute([$id]);
if ($check->fetch()["c"] > 0) {
    json_response(["error" => "This trip has active bookings and cannot be deleted. Cancel it instead."], 409);
}

$conn->prepare("DELETE FROM trips WHERE id = ? AND agency_id = ?")->execute([$id, $agencyId]);

json_response(["message" => "Trip deleted successfully."]);

// (re-upload marker)
