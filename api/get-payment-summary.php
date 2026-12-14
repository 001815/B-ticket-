<?php
require_once __DIR__ . "/bootstrap.php";
require_role("admin");

$totalRevenue = $conn->query("SELECT COALESCE(SUM(amount),0) AS t FROM payments WHERE status='Paid'")->fetch()["t"];
$paidCount = $conn->query("SELECT COUNT(*) AS c FROM payments WHERE status='Paid'")->fetch()["c"];
$pendingCount = $conn->query("SELECT COUNT(*) AS c FROM payments WHERE status='Pending'")->fetch()["c"];
$failedCount = $conn->query("SELECT COUNT(*) AS c FROM payments WHERE status='Failed'")->fetch()["c"];

$thisMonthRevenue = $conn->query("
    SELECT COALESCE(SUM(amount),0) AS t FROM payments
    WHERE status='Paid' AND MONTH(paid_at)=MONTH(CURDATE()) AND YEAR(paid_at)=YEAR(CURDATE())
")->fetch()["t"];

json_response([
    "total_revenue" => (float) $totalRevenue,
    "this_month_revenue" => (float) $thisMonthRevenue,
    "paid_count" => (int) $paidCount,
    "pending_count" => (int) $pendingCount,
    "failed_count" => (int) $failedCount,
]);
