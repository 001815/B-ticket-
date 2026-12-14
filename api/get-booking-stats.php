<?php
require_once __DIR__ . "/bootstrap.php";
require_role("admin");

$total = $conn->query("SELECT COUNT(*) AS c FROM bookings")->fetch()["c"];
$confirmed = $conn->query("SELECT COUNT(*) AS c FROM bookings WHERE status='Confirmed'")->fetch()["c"];
$pending = $conn->query("SELECT COUNT(*) AS c FROM bookings WHERE status='Pending'")->fetch()["c"];
$cancelled = $conn->query("SELECT COUNT(*) AS c FROM bookings WHERE status='Cancelled'")->fetch()["c"];
$revenue = $conn->query("SELECT COALESCE(SUM(amount),0) AS t FROM bookings WHERE status != 'Cancelled'")->fetch()["t"];

json_response([
    "total" => (int) $total,
    "confirmed" => (int) $confirmed,
    "pending" => (int) $pending,
    "cancelled" => (int) $cancelled,
    "revenue" => (float) $revenue,
]);
