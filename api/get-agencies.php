<?php
require_once __DIR__ . "/bootstrap.php";
require_role("admin");

$stmt = $conn->query("
    SELECT
        agencies.id,
        agencies.name,
        agencies.code,
        agencies.email,
        agencies.phone,
        agencies.address,
        agencies.logo,
        agencies.status,
        agencies.created_at,
        (SELECT u.email FROM users u WHERE u.agency_id = agencies.id AND u.role='agency' ORDER BY u.id ASC LIMIT 1) AS admin_email
    FROM agencies
    ORDER BY agencies.id DESC
");

$agencies = $stmt->fetchAll();

foreach ($agencies as &$a) {
    $a["admin_email"] = $a["admin_email"] ?? "";
    $a["logo"] = $a["logo"] ?? "";
}

json_response($agencies);
