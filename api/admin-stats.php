<?php
require_once __DIR__ . "/bootstrap.php";
require_role("admin");

$total = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='agency'")->fetch()["c"];
$active = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='agency' AND status='Active'")->fetch()["c"];
$suspended = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='agency' AND status='Suspended'")->fetch()["c"];
$agencies = $conn->query("SELECT COUNT(*) AS c FROM agencies")->fetch()["c"];

json_response([
    "total" => (int) $total,
    "active" => (int) $active,
    "suspended" => (int) $suspended,
    "agencies" => (int) $agencies,
]);
