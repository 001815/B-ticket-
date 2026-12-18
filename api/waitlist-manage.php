<?php
require_once __DIR__ . "/bootstrap.php";
$agencyId = require_agency();

try { $conn->query("SELECT 1 FROM waiting_list LIMIT 1"); }
catch (Throwable $e) { json_response(["error" => "The waiting list needs a one-time database update. Ask the administrator to run migration-promo-waitlist.sql in phpMyAdmin."], 503); }

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    $stmt = $conn->prepare("
        SELECT w.id, w.full_name, w.phone, w.seats_wanted, w.status, w.created_at,
               t.from_city, t.to_city, t.travel_date, t.departure_time, t.id AS trip_id,
               (b.total_seats - (SELECT COUNT(*) FROM bookings k WHERE k.trip_id = t.id AND k.status != 'Cancelled')) AS seats_free
        FROM waiting_list w
        JOIN trips t ON t.id = w.trip_id
        JOIN buses b ON b.id = t.bus_id
        WHERE w.agency_id = ? AND TIMESTAMP(t.travel_date, t.departure_time) > NOW() - INTERVAL 1 DAY
        ORDER BY t.travel_date, t.departure_time, w.created_at");
    $stmt->execute([$agencyId]);
    json_response($stmt->fetchAll(PDO::FETCH_ASSOC));
}

$id = (int) ($_POST["id"] ?? 0);
$action = $_POST["action"] ?? "";
$own = $conn->prepare("SELECT id FROM waiting_list WHERE id = ? AND agency_id = ?");
$own->execute([$id, $agencyId]);
if (!$own->fetch()) json_response(["error" => "Entry not found."], 404);

if ($action === "contacted") {
    $conn->prepare("UPDATE waiting_list SET status = 'Contacted' WHERE id = ?")->execute([$id]);
    json_response(["success" => true, "message" => "Marked as contacted."]);
}
if ($action === "remove") {
    $conn->prepare("DELETE FROM waiting_list WHERE id = ?")->execute([$id]);
    json_response(["success" => true, "message" => "Removed from the list."]);
}
json_response(["error" => "Unknown action."], 400);
