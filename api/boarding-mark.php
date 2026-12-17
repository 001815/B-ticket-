<?php
require_once __DIR__ . "/bootstrap.php";
require_once __DIR__ . "/boarding-common.php";
$agencyId = require_agency();
$userId = require_login();
boarding_require_column($conn);

/*
 * POST: booking_ids[] (this agency's bookings), action = board | undo, force = 1 to allow another day
 */
$ids = array_values(array_unique(array_filter(array_map("intval", (array) ($_POST["booking_ids"] ?? [])))));
$action = ($_POST["action"] ?? "board") === "undo" ? "undo" : "board";
$force = ($_POST["force"] ?? "") === "1";
if (!$ids || count($ids) > 60) {
    json_response(["error" => "Choose at least one ticket."], 400);
}

$sel = $conn->prepare("
    SELECT b.id, b.reference, b.status, b.boarded_at, t.travel_date, t.status AS trip_status, CURDATE() AS today
    FROM bookings b JOIN trips t ON t.id = b.trip_id
    WHERE b.id = ? AND b.agency_id = ?
");
$board = $conn->prepare("UPDATE bookings SET boarded_at = NOW() WHERE id = ? AND agency_id = ? AND boarded_at IS NULL");
$undo  = $conn->prepare("UPDATE bookings SET boarded_at = NULL WHERE id = ? AND agency_id = ?");

$done = 0; $problems = [];
foreach ($ids as $id) {
    $sel->execute([$id, $agencyId]);
    $b = $sel->fetch();
    if (!$b) { $problems[] = "Ticket not found."; continue; }
    if ($action === "undo") {
        $undo->execute([$id, $agencyId]); $done++;
        continue;
    }
    [$state, $text] = boarding_state($b);
    if ($state === "wrong_day" && $force) $state = "ok";
    if ($state !== "ok") { $problems[] = $b["reference"] . ": " . $text; continue; }
    $board->execute([$id, $agencyId]);
    $done += $board->rowCount();
}

if ($done > 0) {
    log_activity($conn, $agencyId, $userId, ($action === "undo" ? "Boarding undone" : "Boarded") . " $done passenger(s).");
}
$ok = $done > 0;
$msg = $ok ? ($action === "undo" ? "Boarding undone." : "Marked as boarded.") : "";
if ($problems) $msg = trim($msg . " " . implode(" ", array_slice($problems, 0, 3)));
json_response(["success" => $ok, "done" => $done, "message" => $msg ?: "Nothing to do."], $ok || !$problems ? 200 : 409);
