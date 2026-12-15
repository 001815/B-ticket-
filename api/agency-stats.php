<?php
require_once __DIR__ . "/bootstrap.php";
require_role("admin");

$total = $conn->query("SELECT COUNT(*) AS c FROM agencies")->fetch()["c"];
$active = $conn->query("SELECT COUNT(*) AS c FROM agencies WHERE status='Active'")->fetch()["c"];
$suspended = $conn->query("SELECT COUNT(*) AS c FROM agencies WHERE status='Suspended'")->fetch()["c"];
$admins = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='agency'")->fetch()["c"];

json_response([
    "total" => (int) $total,
    "active" => (int) $active,
    "suspended" => (int) $suspended,
    "admins" => (int) $admins,
]);

// (re-upload marker)
