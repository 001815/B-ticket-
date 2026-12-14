<?php
require_once __DIR__ . "/bootstrap.php";
require_role("admin");

$total = $conn->query("SELECT COUNT(*) AS c FROM buses")->fetch()["c"];
$active = $conn->query("SELECT COUNT(*) AS c FROM buses WHERE status='Active'")->fetch()["c"];
$maintenance = $conn->query("SELECT COUNT(*) AS c FROM buses WHERE status='Maintenance'")->fetch()["c"];
$inactive = $conn->query("SELECT COUNT(*) AS c FROM buses WHERE status='Inactive'")->fetch()["c"];

json_response([
    "total" => (int) $total,
    "active" => (int) $active,
    "maintenance" => (int) $maintenance,
    "inactive" => (int) $inactive,
]);
