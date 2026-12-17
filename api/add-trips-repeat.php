<?php
require_once __DIR__ . "/bootstrap.php";
$agencyId = require_agency();
$userId = require_login();

/*
 * Creates the same trip on many days (a schedule).
 * POST: bus_id, from_city, to_city, travel_date (first day), repeat_until (last day),
 *       weekdays[] (1 = Monday ... 7 = Sunday), departure_time, fare, remarks
 * Days where this bus already has a trip at that time, or whose departure time has
 * already passed, are skipped and reported back.
 */

const MAX_SPAN_DAYS = 90;
const MAX_TRIPS     = 120;

$busId  = (int) ($_POST["bus_id"] ?? 0);
$from   = clean_text($_POST["from_city"] ?? "");
$to     = clean_text($_POST["to_city"] ?? "");
$start  = trim($_POST["travel_date"] ?? "");
$until  = trim($_POST["repeat_until"] ?? "");
$time   = trim($_POST["departure_time"] ?? "");
$fare   = (float) ($_POST["fare"] ?? 0);
$remarks = clean_text($_POST["remarks"] ?? "");
$weekdays = array_values(array_unique(array_filter(array_map("intval", (array) ($_POST["weekdays"] ?? [])), fn($d) => $d >= 1 && $d <= 7)));

if (!$busId || $from === "" || $to === "" || $fare <= 0) {
    json_response(["error" => "Please fill in the cities, bus and fare."], 400);
}
if (mb_strtolower($from) === mb_strtolower($to)) {
    json_response(["error" => "Departure and destination must be different."], 400);
}
$d1 = DateTime::createFromFormat("Y-m-d", $start);
$d2 = DateTime::createFromFormat("Y-m-d", $until);
if (!$d1 || $d1->format("Y-m-d") !== $start || !$d2 || $d2->format("Y-m-d") !== $until) {
    json_response(["error" => "Please choose a valid first day and a valid last day."], 400);
}
if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $time)) {
    json_response(["error" => "Please choose a valid departure time."], 400);
}
if (strlen($time) === 5) $time .= ":00";
if ($d2 < $d1) {
    json_response(["error" => "The last day must not be before the first day."], 400);
}
if ($d1->diff($d2)->days > MAX_SPAN_DAYS) {
    json_response(["error" => "You can schedule at most " . MAX_SPAN_DAYS . " days at a time."], 400);
}
if (!$weekdays) {
    json_response(["error" => "Choose at least one day of the week."], 400);
}

$own = $conn->prepare("SELECT id FROM buses WHERE id = ? AND agency_id = ? AND status = 'Active'");
$own->execute([$busId, $agencyId]);
if (!$own->fetch()) {
    json_response(["error" => "Choose one of your active buses."], 400);
}

$isFuture = $conn->prepare("SELECT TIMESTAMP(?, ?) > NOW()");
$exists   = $conn->prepare("SELECT 1 FROM trips WHERE bus_id = ? AND travel_date = ? AND departure_time = ? AND status <> 'Cancelled' LIMIT 1");
$insert   = $conn->prepare("
    INSERT INTO trips (agency_id, bus_id, from_city, to_city, travel_date, departure_time, fare, remarks, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Active')
");

$created = 0; $skippedPast = 0; $skippedDuplicate = 0;
$conn->beginTransaction();
try {
    for ($d = clone $d1; $d <= $d2; $d->modify("+1 day")) {
        if (!in_array((int) $d->format("N"), $weekdays, true)) continue;
        $date = $d->format("Y-m-d");

        $isFuture->execute([$date, $time]);
        if (!(int) $isFuture->fetchColumn()) { $skippedPast++; continue; }

        $exists->execute([$busId, $date, $time]);
        if ($exists->fetch()) { $skippedDuplicate++; continue; }

        if ($created >= MAX_TRIPS) {
            throw new RuntimeException("Too many trips at once (maximum " . MAX_TRIPS . "). Choose a shorter period.");
        }
        $insert->execute([$agencyId, $busId, $from, $to, $date, $time, $fare, $remarks]);
        $created++;
    }
    if ($created === 0) {
        $conn->rollBack();
        $why = $skippedPast ? "Those departure times have already passed."
             : ($skippedDuplicate ? "Those trips already exist for this bus."
             : "None of the chosen weekdays falls between the first and last day.");
        json_response(["error" => "No trips were created. " . $why], 400);
    }
    $conn->commit();
} catch (RuntimeException $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    json_response(["error" => $e->getMessage()], 400);
}

log_activity($conn, $agencyId, $userId, "Scheduled $created trips: $from to $to from $start to $until.");

$msg = "$created trip" . ($created === 1 ? "" : "s") . " scheduled.";
if ($skippedDuplicate) $msg .= " $skippedDuplicate skipped because that bus already has a trip at that time.";
if ($skippedPast)      $msg .= " $skippedPast skipped because the time has already passed.";
json_response(["message" => $msg, "created" => $created, "skipped_duplicate" => $skippedDuplicate, "skipped_past" => $skippedPast]);
