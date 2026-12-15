<?php
require_once __DIR__ . "/bootstrap.php";
require_role("admin");

$id = (int) ($_POST["id"] ?? 0);

if (!$id) {
    json_response(["error" => "Missing agency id."], 400);
}

// ON DELETE CASCADE on buses/trips/bookings and ON DELETE SET NULL on users
// handles cleanup automatically once the agency row is removed.
// Its staff must not keep a working login once the agency is gone.
$conn->prepare("UPDATE users SET status = 'Suspended' WHERE agency_id = ? AND role = 'agency'")->execute([$id]);

$stmt = $conn->prepare("DELETE FROM agencies WHERE id = ?");
$stmt->execute([$id]);

json_response(["message" => "Agency deleted successfully."]);
