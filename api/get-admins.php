<?php
require_once __DIR__ . "/bootstrap.php";
require_role("admin");

$stmt = $conn->query("
    SELECT
        users.id,
        users.full_name AS name,
        users.email,
        users.phone,
        users.status,
        users.agency_id,
        users.last_login,
        agencies.name AS agency_name
    FROM users
    LEFT JOIN agencies ON users.agency_id = agencies.id
    WHERE users.role = 'agency'
    ORDER BY users.id DESC
");

$admins = $stmt->fetchAll();

foreach ($admins as &$a) {
    $a["agency_name"] = $a["agency_name"] ?? "Unassigned";
    $a["last_login"] = $a["last_login"] ?? "Never";
}

json_response($admins);
