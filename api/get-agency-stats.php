<?php
require_once __DIR__ . "/bootstrap.php";
$agencyId = require_agency();

$activeBuses = $conn->prepare("SELECT COUNT(*) AS c FROM buses WHERE agency_id = ? AND status = 'Active'");
$activeBuses->execute([$agencyId]);
$activeBuses = (int) $activeBuses->fetch()["c"];

$todayTripsStmt = $conn->prepare("
    SELECT trips.id, trips.from_city, trips.to_city, trips.departure_time, buses.plate_number
    FROM trips
    JOIN buses ON trips.bus_id = buses.id
    WHERE trips.agency_id = ? AND trips.travel_date = CURDATE() AND trips.status = 'Active'
    ORDER BY trips.departure_time ASC
");
$todayTripsStmt->execute([$agencyId]);
$todayTrips = $todayTripsStmt->fetchAll();

$monthBookings = $conn->prepare("
    SELECT COUNT(*) AS c FROM bookings
    WHERE agency_id = ? AND status != 'Cancelled'
    AND MONTH(booking_date) = MONTH(CURDATE()) AND YEAR(booking_date) = YEAR(CURDATE())
");
$monthBookings->execute([$agencyId]);
$monthBookings = (int) $monthBookings->fetch()["c"];

$revenue = $conn->prepare("
    SELECT COALESCE(SUM(amount),0) AS total FROM bookings
    WHERE agency_id = ? AND status != 'Cancelled'
    AND MONTH(booking_date) = MONTH(CURDATE()) AND YEAR(booking_date) = YEAR(CURDATE())
");
$revenue->execute([$agencyId]);
$revenue = (float) $revenue->fetch()["total"];

// Occupancy: seats booked today across today's trips vs. total capacity today
$capacityStmt = $conn->prepare("
    SELECT COALESCE(SUM(buses.total_seats),0) AS capacity
    FROM trips
    JOIN buses ON trips.bus_id = buses.id
    WHERE trips.agency_id = ? AND trips.travel_date = CURDATE()
");
$capacityStmt->execute([$agencyId]);
$capacity = (int) $capacityStmt->fetch()["capacity"];

$bookedTodayStmt = $conn->prepare("
    SELECT COUNT(*) AS c
    FROM bookings
    JOIN trips ON bookings.trip_id = trips.id
    WHERE trips.agency_id = ? AND trips.travel_date = CURDATE() AND bookings.status != 'Cancelled'
");
$bookedTodayStmt->execute([$agencyId]);
$bookedToday = (int) $bookedTodayStmt->fetch()["c"];

$occupancyRate = $capacity > 0 ? round(($bookedToday / $capacity) * 100) : 0;

$activityStmt = $conn->prepare("
    SELECT message, created_at FROM activity_logs
    WHERE agency_id = ?
    ORDER BY id DESC
    LIMIT 8
");
$activityStmt->execute([$agencyId]);
$activity = $activityStmt->fetchAll();

$stmt = $conn->prepare("SELECT full_name FROM users WHERE id = ?");
$stmt->execute([$_SESSION["user_id"]]);
$adminName = $stmt->fetch()["full_name"] ?? "Agency Admin";

$stmt2 = $conn->prepare("SELECT name FROM agencies WHERE id = ?");
$stmt2->execute([$agencyId]);
$agencyName = $stmt2->fetch()["name"] ?? "";

json_response([
    "admin_name" => $adminName,
    "agency_name" => $agencyName,
    "active_buses" => $activeBuses,
    "active_trips_today" => count($todayTrips),
    "month_bookings" => $monthBookings,
    "revenue" => $revenue,
    "occupancy_rate" => $occupancyRate,
    "booked_today" => $bookedToday,
    "today_trips" => $todayTrips,
    "activity" => $activity,
]);
