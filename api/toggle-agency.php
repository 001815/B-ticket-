<?php
require_once __DIR__ . "/bootstrap.php";
require_role("admin");

$id = (int) ($_POST["id"] ?? 0);

if (!$id) {
    json_response(["error" => "Missing agency id."], 400);
}

$stmt = $conn->prepare("SELECT status FROM agencies WHERE id = ?");
$stmt->execute([$id]);
$agency = $stmt->fetch();

if (!$agency) {
    json_response(["error" => "Agency not found."], 404);
}

$newStatus = $agency["status"] === "Active" ? "Suspended" : "Active";

$conn->prepare("UPDATE agencies SET status = ? WHERE id = ?")->execute([$newStatus, $id]);

// Suspending/reactivating an agency also affects its admin account's ability to log in
$conn->prepare("UPDATE users SET status = ? WHERE agency_id = ? AND role = 'agency'")
     ->execute([$newStatus, $id]);

log_activity($conn, $id, require_login(), "Agency status changed to $newStatus.");

json_response(["message" => "Status updated.", "status" => $newStatus]);
