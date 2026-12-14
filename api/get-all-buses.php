<?php
require_once __DIR__ . "/bootstrap.php";
require_role("admin");

$agencyId = (int) ($_GET["agency_id"] ?? 0);
$status = $_GET["status"] ?? "";

$sql = "
    SELECT
        buses.*,
        agencies.name AS agency_name,
        (SELECT COUNT(*) FROM trips WHERE trips.bus_id = buses.id) AS total_trips
    FROM buses
    JOIN agencies ON buses.agency_id = agencies.id
    WHERE 1=1
";

$params = [];

if ($agencyId) {
    $sql .= " AND agencies.id = ?";
    $params[] = $agencyId;
}

if ($status && in_array($status, ["Active", "Maintenance", "Inactive"])) {
    $sql .= " AND buses.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY buses.id DESC LIMIT 500";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

json_response($stmt->fetchAll());
