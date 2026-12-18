<?php
require_once __DIR__ . "/bootstrap.php";
require_role("admin");

/*
 * Sales report for admins.
 *   GET from=YYYY-MM-DD  to=YYYY-MM-DD  group=agency|day|month  [agency_id]  [format=csv]
 * Counts Confirmed seats, by booking date. Revenue = sum of the seat prices paid.
 */
$from = trim($_GET["from"] ?? "");
$to = trim($_GET["to"] ?? "");
$group = $_GET["group"] ?? "agency";
$agencyId = (int) ($_GET["agency_id"] ?? 0);
$csv = ($_GET["format"] ?? "") === "csv";

$okDate = fn($s) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) && strtotime($s) !== false;
if ($to === "") $to = date("Y-m-d");
if ($from === "") $from = date("Y-m-d", strtotime("-29 days"));
if (!$okDate($from) || !$okDate($to)) json_response(["error" => "Please choose valid dates."], 400);
if ($to < $from) json_response(["error" => "The end date is before the start date."], 400);
if ((strtotime($to) - strtotime($from)) > 366 * 86400) json_response(["error" => "Please choose a period of 1 year or less."], 400);
if (!in_array($group, ["agency", "day", "month"], true)) $group = "agency";

$periodExpr = $group === "month" ? "DATE_FORMAT(b.booking_date, '%Y-%m')" : "DATE(b.booking_date)";
if ($group === "agency") {
    $sql = "SELECT a.name AS label, COUNT(b.id) AS seats, COUNT(DISTINCT b.trip_id) AS trips, COALESCE(SUM(b.amount),0) AS revenue
            FROM bookings b JOIN agencies a ON a.id = b.agency_id
            WHERE b.status = 'Confirmed' AND DATE(b.booking_date) BETWEEN ? AND ?" . ($agencyId ? " AND b.agency_id = ?" : "") . "
            GROUP BY a.id, a.name ORDER BY revenue DESC";
} else {
    $sql = "SELECT $periodExpr AS label, COUNT(b.id) AS seats, COUNT(DISTINCT b.trip_id) AS trips, COALESCE(SUM(b.amount),0) AS revenue
            FROM bookings b
            WHERE b.status = 'Confirmed' AND DATE(b.booking_date) BETWEEN ? AND ?" . ($agencyId ? " AND b.agency_id = ?" : "") . "
            GROUP BY label ORDER BY label";
}
$params = [$from, $to];
if ($agencyId) $params[] = $agencyId;
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$tot = ["seats" => 0, "revenue" => 0];
foreach ($rows as &$r) {
    $r["seats"] = (int) $r["seats"]; $r["trips"] = (int) $r["trips"]; $r["revenue"] = (float) $r["revenue"];
    $tot["seats"] += $r["seats"]; $tot["revenue"] += $r["revenue"];
}
unset($r);

if (!$csv) {
    json_response(["from" => $from, "to" => $to, "group" => $group, "rows" => $rows, "totals" => $tot]);
}

function csv_cell($v): string {
    $v = (string) $v;
    if ($v !== "" && strpos("=+-@\t\r", $v[0]) !== false && !is_numeric($v)) $v = "'" . $v;
    return '"' . str_replace('"', '""', $v) . '"';
}
while (ob_get_level() > 0) ob_end_clean();
header_remove("Content-Encoding");
header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=\"b-ticket-sales-$group-$from-to-$to.csv\"");
$head = $group === "agency" ? "Agency" : ($group === "month" ? "Month" : "Date");
echo "\xEF\xBB\xBF";
echo implode(",", array_map("csv_cell", [$head, "Seats sold", "Trips", "Revenue (XAF)"])) . "\r\n";
foreach ($rows as $r) {
    echo implode(",", array_map("csv_cell", [$r["label"], $r["seats"], $r["trips"], (int) round($r["revenue"])])) . "\r\n";
}
echo implode(",", array_map("csv_cell", ["TOTAL", $tot["seats"], "", (int) round($tot["revenue"])])) . "\r\n";
exit;
