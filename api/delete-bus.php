<?php
require_once __DIR__ . "/bootstrap.php";
$agencyId = require_agency();

$id = (int) ($_POST["id"] ?? 0);

if (!$id) {
    json_response(["error" => "Missing bus id."], 400);
}

// A bus that's currently used on a trip shouldn't be silently deleted underneath it
$check = $conn->prepare("SELECT COUNT(*) AS c FROM trips WHERE bus_id = ?");
$check->execute([$id]);
if ($check->fetch()["c"] > 0) {
    json_response(["error" => "This bus is assigned to one or more trips and cannot be deleted. Remove or reassign those trips first."], 409);
}

$conn->prepare("DELETE FROM buses WHERE id = ? AND agency_id = ?")->execute([$id, $agencyId]);

json_response(["message" => "Bus deleted successfully."]);
