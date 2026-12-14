<?php
require_once __DIR__ . "/bootstrap.php";
$agencyId = require_agency();

$activeOnly = isset($_GET["active"]) && $_GET["active"] == "1";

$sql = "
    SELECT
        buses.*,
        (SELECT COUNT(*) FROM trips WHERE trips.bus_id = buses.id) AS total_trips
    FROM buses
    WHERE buses.agency_id = ?
";

if ($activeOnly) {
    $sql .= " AND buses.status = 'Active'";
}

$sql .= " ORDER BY buses.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$agencyId]);

json_response($stmt->fetchAll());
