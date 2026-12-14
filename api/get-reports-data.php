<?php
require_once __DIR__ . "/bootstrap.php";
require_role("admin");

// Revenue and bookings for each of the last 12 months (oldest first)
$monthlyRevenue = [];
$monthlyBookings = [];
$labels = [];

for ($i = 11; $i >= 0; $i--) {
    $stmt = $conn->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN payments.status='Paid' THEN payments.amount ELSE 0 END),0) AS revenue,
            COUNT(DISTINCT bookings.id) AS bookings
        FROM bookings
        LEFT JOIN payments ON payments.booking_id = bookings.id
        WHERE bookings.status != 'Cancelled'
        AND MONTH(bookings.booking_date) = MONTH(DATE_SUB(CURDATE(), INTERVAL ? MONTH))
        AND YEAR(bookings.booking_date) = YEAR(DATE_SUB(CURDATE(), INTERVAL ? MONTH))
    ");
    $stmt->execute([$i, $i]);
    $row = $stmt->fetch();

    $labels[] = date("M", strtotime("-$i months"));
    $monthlyRevenue[] = (float) $row["revenue"];
    $monthlyBookings[] = (int) $row["bookings"];
}

// Top 5 agencies by paid revenue
$topAgencies = $conn->query("
    SELECT
        agencies.name,
        COALESCE(SUM(CASE WHEN payments.status='Paid' THEN payments.amount ELSE 0 END),0) AS revenue,
        COUNT(DISTINCT bookings.id) AS bookings
    FROM agencies
    LEFT JOIN bookings ON bookings.agency_id = agencies.id AND bookings.status != 'Cancelled'
    LEFT JOIN payments ON payments.booking_id = bookings.id
    GROUP BY agencies.id, agencies.name
    ORDER BY revenue DESC
    LIMIT 5
")->fetchAll();

// Top 5 routes by number of bookings
$topRoutes = $conn->query("
    SELECT
        trips.from_city, trips.to_city,
        COUNT(bookings.id) AS bookings
    FROM bookings
    JOIN trips ON bookings.trip_id = trips.id
    WHERE bookings.status != 'Cancelled'
    GROUP BY trips.from_city, trips.to_city
    ORDER BY bookings DESC
    LIMIT 5
")->fetchAll();

json_response([
    "labels" => $labels,
    "monthly_revenue" => $monthlyRevenue,
    "monthly_bookings" => $monthlyBookings,
    "top_agencies" => $topAgencies,
    "top_routes" => $topRoutes,
]);
