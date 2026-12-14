<?php
require_once __DIR__ . "/bootstrap.php";
$agencyId = require_agency();

$id = (int) ($_POST["id"] ?? 0);

if (!$id) {
    json_response(["error" => "Missing bus id."], 400);
}

$stmt = $conn->prepare("SELECT status FROM buses WHERE id = ? AND agency_id = ?");
$stmt->execute([$id, $agencyId]);
$bus = $stmt->fetch();

if (!$bus) {
    json_response(["error" => "Bus not found."], 404);
}

$newStatus = $bus["status"] === "Active" ? "Inactive" : "Active";

$conn->prepare("UPDATE buses SET status = ? WHERE id = ? AND agency_id = ?")
     ->execute([$newStatus, $id, $agencyId]);

json_response(["message" => "Status updated.", "status" => $newStatus]);
