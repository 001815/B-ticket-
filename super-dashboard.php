<?php
require_once __DIR__ . "/session.php";

require_once __DIR__ . "/db.php";

/* ======================================================
   SECURITY
====================================================== */

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {

    header("Location: login.php");
    exit();

}

/* ======================================================
   ADMIN DETAILS
====================================================== */

$adminID   = $_SESSION["user_id"];
$adminName = $_SESSION["full_name"];

/* ======================================================
   DASHBOARD STATISTICS
====================================================== */

// Agencies
$stmt = $conn->query("
SELECT COUNT(*) AS total
FROM agencies
");

$totalAgencies = $stmt->fetch(PDO::FETCH_ASSOC)["total"];

// Passengers
$stmt = $conn->query("
SELECT COUNT(*) AS total
FROM users
WHERE role='passenger'
");

$totalPassengers = $stmt->fetch(PDO::FETCH_ASSOC)["total"];

// Agency Admins
$stmt = $conn->query("
SELECT COUNT(*) AS total
FROM users
WHERE role='agency'
");

$totalAgencyAdmins = $stmt->fetch(PDO::FETCH_ASSOC)["total"];

// Trips
$stmt = $conn->query("
SELECT COUNT(*) AS total
FROM trips
");

$totalTrips = $stmt->fetch(PDO::FETCH_ASSOC)["total"];

// Buses
$stmt = $conn->query("
SELECT COUNT(*) AS total
FROM buses
");

$totalBuses = $stmt->fetch(PDO::FETCH_ASSOC)["total"];

// Bookings
$stmt = $conn->query("
SELECT COUNT(*) AS total
FROM bookings
");

$totalBookings = $stmt->fetch(PDO::FETCH_ASSOC)["total"];

// Revenue

$stmt = $conn->query("
SELECT IFNULL(SUM(amount),0) AS revenue
FROM payments
WHERE status='Paid'
");

$totalRevenue = $stmt->fetch(PDO::FETCH_ASSOC)["revenue"];

/* ======================================================
   RECENT BOOKINGS
====================================================== */

$recentBookings = $conn->query("
SELECT
bookings.reference,
users.full_name,
agencies.name AS agency,
trips.from_city AS departure,
trips.to_city AS destination,
bookings.seat_no,
payments.amount,
bookings.status

FROM bookings

LEFT JOIN users
ON bookings.user_id=users.id

LEFT JOIN agencies
ON bookings.agency_id=agencies.id

LEFT JOIN trips
ON bookings.trip_id=trips.id

LEFT JOIN payments
ON payments.booking_id=bookings.id

ORDER BY bookings.id DESC

LIMIT 10

");

/* ======================================================
   RECENT AGENCIES
====================================================== */

$recentAgencies = $conn->query("
SELECT *

FROM agencies

ORDER BY id DESC

LIMIT 10

");
?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>

        B-Ticket | Super Admin Dashboard

    </title>

    <link rel="icon" href="mylogo.png">

    <link rel="stylesheet" href="vendor/css/bootstrap.min.css">

    <link rel="stylesheet" href="vendor/fontawesome/css/all.min.css">

    <link rel="stylesheet" href="styles.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        body {

            background: #f5f7fb;

            font-family: Segoe UI, sans-serif;

            overflow-x: hidden;

        }

        .wrapper {

            display: flex;

        }

        .sidebar {

            position: fixed;

            left: 0;

            top: 0;

            width: 270px;

            height: 100vh;

            background: #0d6efd;

            padding: 20px;

            overflow-y: auto;

        }

        .sidebar img {

            display: block;

            margin: auto;

            margin-bottom: 20px;

        }

        .sidebar .brand {

            font-size: 24px;

            font-weight: bold;

            text-align: center;

            color: #fff;

            margin-bottom: 25px;

        }

        .sidebar a {

            display: block;

            padding: 13px 16px;

            border-radius: 12px;

            text-decoration: none;

            color: #fff;

            margin-bottom: 8px;

            transition: .3s;

        }

        .sidebar a:hover,

        .sidebar a.active {

            background: rgba(255, 255, 255, .18);

        }

        .main-content {

            margin-left: 270px;

            width: calc(100% - 270px);

            padding: 25px;

        }

        .topbar {

            background: #fff;

            border-radius: 16px;

            padding: 18px 22px;

            display: flex;

            justify-content: space-between;

            align-items: center;

            box-shadow: 0 5px 18px rgba(0, 0, 0, .08);

            margin-bottom: 25px;

        }

        .stat-card {

            background: #fff;

            border-radius: 18px;

            padding: 22px;

            display: flex;

            align-items: center;

            box-shadow: 0 5px 18px rgba(0, 0, 0, .08);

            transition: .3s;

            height: 100%;

            cursor: pointer;

        }

        .stat-card:hover {

            transform: translateY(-5px);

        }

        .stat-icon {

            width: 65px;

            height: 65px;

            border-radius: 50%;

            display: flex;

            justify-content: center;

            align-items: center;

            font-size: 28px;

            color: #fff;

            margin-right: 18px;

        }

        .bg-blue {

            background: #0d6efd;

        }

        .bg-green {

            background: #198754;

        }

        .bg-purple {

            background: #6f42c1;

        }

        .bg-orange {

            background: #fd7e14;

        }

        .bg-danger {

            background: #dc3545;

        }

        .bg-dark {

            background: #212529;

        }

        .chart-box {

            background: #fff;

            border-radius: 18px;

            padding: 20px;

            margin-top: 25px;

            box-shadow: 0 5px 18px rgba(0, 0, 0, .08);

        }

        /* ================= DARK MODE ================= */

        body.dark-mode {
            background: #121826;
            color: #e5e9f0;
        }

        body.dark-mode .sidebar {
            background: #0a2c66;
        }

        body.dark-mode .topbar,
        body.dark-mode .stat-card,
        body.dark-mode .chart-box,
        body.dark-mode .table-wrapper,
        body.dark-mode .modal-content {
            background: #1c2333;
            color: #e5e9f0;
            box-shadow: 0 5px 18px rgba(0, 0, 0, .35);
        }

        body.dark-mode .topbar h4,
        body.dark-mode .topbar h5,
        body.dark-mode .stat-card h2,
        body.dark-mode .stat-card h6,
        body.dark-mode h2,
        body.dark-mode h3,
        body.dark-mode h4,
        body.dark-mode h5,
        body.dark-mode h6 {
            color: #f1f3f9;
        }

        body.dark-mode .table {
            color: #e5e9f0;
        }

        body.dark-mode .table thead {
            background: #232b3d;
            color: #e5e9f0;
        }

        body.dark-mode .table td,
        body.dark-mode .table th {
            border-color: #2c3549;
        }

        body.dark-mode .table-hover tbody tr:hover {
            background: #232b3d;
        }

        body.dark-mode .form-control,
        body.dark-mode .form-select {
            background: #232b3d;
            color: #e5e9f0;
            border-color: #3a4359;
        }

        body.dark-mode .form-control::placeholder {
            color: #8891a5;
        }

        body.dark-mode .text-muted {
            color: #a2abc0 !important;
        }

        body.dark-mode .btn-light,
        body.dark-mode .table-light {
            background: #232b3d;
            color: #e5e9f0;
        }
    </style>

    <link rel="stylesheet" href="mobile-nav.css">
    <script src="mobile-nav.js" defer></script>
</head>

<body>

    <div class="wrapper">

        <!-- ================= SIDEBAR ================= -->

        <div class="sidebar">

            <img src="mylogo.png" width="170" class="rounded">

            <a href="super-dashboard.php" class="active">
                <i class="fa fa-gauge"></i> Dashboard
            </a>

            <a href="manage-agencies.php">
                <i class="fa fa-building"></i> Agencies
            </a>
            <a href="manage-admins.php">
                <i class="fa fa-user-tie"></i> Agency Admins
            </a>
            <a href="all-bookings.php">
                <i class="fa fa-people"></i>Bookings
            </a>
             <a href="all-buses.php">
                <i class="fa fa-user-tie"></i> Buses
            </a>

            <a href="manage-payments.php">
                <i class="fa fa-money-bill-wave"></i> Payments
            </a>

            <a href="reports.php">
                <i class="fa fa-chart-line"></i> Reports
            </a>

            <a href="admin-health.php">
                <i class="fa fa-heart-pulse"></i> System Health
            </a>

            <a href="logout.php">
                <i class="fa fa-right-from-bracket"></i> Logout
            </a>

        </div>

        <!-- ================= MAIN CONTENT ================= -->

        <div class="main-content">

            <!-- ================= TOP BAR ================= -->

            <div class="topbar">

                <div>

                    <h3 class="fw-bold">

                        Welcome,
                        <?php echo htmlspecialchars($adminName); ?> 👋

                    </h3>

                    <p class="text-muted mb-0">

                        Super Administrator Dashboard

                    </p>

                </div>

                <div class="d-flex align-items-center gap-2">

                    <button class="btn btn-outline-dark" id="darkModeBtn">

                        <i class="fa fa-moon"></i>

                    </button>

                    <a href="manage-agencies.php?new=1" class="btn btn-primary">

                        <i class="fa fa-plus"></i>

                        New Agency

                    </a>

                </div>

            </div>

            <!-- ================= STATISTICS ================= -->

            <div class="row g-4">

                <div class="col-lg-4">

                    <div class="stat-card">

                        <div class="stat-icon bg-blue">

                            <i class="fa fa-building"></i>

                        </div>

                        <div>

                            <small class="text-muted">

                                Agencies

                            </small>

                            <h2>

                                <?php echo number_format($totalAgencies); ?>

                            </h2>

                        </div>

                    </div>

                </div>

                <div class="col-lg-4">

                    <div class="stat-card">

                        <div class="stat-icon bg-green">

                            <i class="fa fa-users"></i>

                        </div>

                        <div>

                            <small class="text-muted">

                                Passengers

                            </small>

                            <h2>

                                <?php echo number_format($totalPassengers); ?>

                            </h2>

                        </div>

                    </div>

                </div>

                <div class="col-lg-4">

                    <div class="stat-card">

                        <div class="stat-icon bg-purple">

                            <i class="fa fa-user-tie"></i>

                        </div>

                        <div>

                            <small class="text-muted">

                                Agency Admins

                            </small>

                            <h2>

                                <?php echo number_format($totalAgencyAdmins); ?>

                            </h2>

                        </div>

                    </div>

                </div>

                <div class="col-lg-4">

                    <div class="stat-card">

                        <div class="stat-icon bg-orange">

                            <i class="fa fa-route"></i>

                        </div>

                        <div>

                            <small class="text-muted">

                                Trips

                            </small>

                            <h2>

                                <?php echo number_format($totalTrips); ?>

                            </h2>

                        </div>

                    </div>

                </div>

                <div class="col-lg-4">

                    <div class="stat-card">

                        <div class="stat-icon bg-danger">

                            <i class="fa fa-bus"></i>

                        </div>

                        <div>

                            <small class="text-muted">

                                Buses

                            </small>

                            <h2>

                                <?php echo number_format($totalBuses); ?>

                            </h2>

                        </div>

                    </div>

                </div>

                <div class="col-lg-4">

                    <div class="stat-card">

                        <div class="stat-icon bg-dark">

                            <i class="fa fa-coins"></i>

                        </div>

                        <div>

                            <small class="text-muted">

                                Revenue

                            </small>

                            <h2>

                                XAF
                                <?php echo number_format($totalRevenue); ?>

                            </h2>

                        </div>

                    </div>

                </div>

            </div>
            <!-- ================= DASHBOARD CONTENT ================= -->

            <div class="row mt-4">

                <!-- Revenue Chart -->

                <div class="col-lg-8">

                    <div class="chart-box">

                        <div class="d-flex justify-content-between align-items-center mb-3">

                            <h5 class="mb-0">

                                Monthly Revenue

                            </h5>

                            <button class="btn btn-success btn-sm" onclick="window.print()">

                                <i class="fa fa-download"></i>

                                Export Report

                            </button>

                        </div>

                        <canvas id="revenueChart" height="120"></canvas>

                    </div>

                </div>

                <!-- System Status -->

                <div class="col-lg-4">

                    <div class="chart-box">

                        <h5 class="mb-3">

                            System Status

                        </h5>

                        <table class="table">

                            <tr>

                                <td>Database</td>

                                <td>

                                    <span class="badge bg-success">

                                        Connected

                                    </span>

                                </td>

                            </tr>

                            <tr>

                                <td>PHP</td>

                                <td>

                                    <?php echo phpversion(); ?>

                                </td>

                            </tr>

                            <tr>

                                <td>Server Time</td>

                                <td id="clock"></td>

                            </tr>

                            <tr>

                                <td>Logged In As</td>

                                <td>

                                    <?php echo htmlspecialchars($adminName); ?>

                                </td>

                            </tr>

                        </table>

                    </div>

                </div>

            </div>


            <!-- ================= RECENT AGENCIES ================= -->

            <div class="chart-box">

                <div class="d-flex justify-content-between align-items-center mb-3">

                    <h5>

                        Recent Agencies

                    </h5>

                    <a href="manage-agencies.php" class="btn btn-primary btn-sm">

                        View All

                    </a>

                </div>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>

                                <th>ID</th>

                                <th>Agency</th>

                                <th>Email</th>

                                <th>Phone</th>

                                <th>Status</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php

            if($recentAgencies->rowCount()>0){

                while($agency=$recentAgencies->fetch(PDO::FETCH_ASSOC)){

            ?>

                            <tr>

                                <td>
                                    <?php echo $agency["id"]; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($agency["name"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($agency["email"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($agency["phone"]); ?>
                                </td>

                                <td>

                                    <?php

                    if($agency["status"]=="Active"){

                        echo '<span class="badge bg-success">Active</span>';

                    }else{

                        echo '<span class="badge bg-danger">'.$agency["status"].'</span>';

                    }

                    ?>

                                </td>

                            </tr>

                            <?php

                }

            }else{

                echo "<tr><td colspan='5' class='text-center'>No agencies found.</td></tr>";

            }

            ?>

                        </tbody>

                    </table>

                </div>

            </div>



            <!-- ================= RECENT BOOKINGS ================= -->

            <div class="chart-box">

                <h5 class="mb-3">

                    Latest Bookings

                </h5>

                <div class="table-responsive">

                    <table class="table table-striped">

                        <thead>

                            <tr>

                                <th>Reference</th>

                                <th>Passenger</th>

                                <th>Agency</th>

                                <th>Route</th>

                                <th>Seat</th>

                                <th>Amount</th>

                                <th>Status</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php

if($recentBookings->rowCount()>0){

while($booking=$recentBookings->fetch(PDO::FETCH_ASSOC)){

?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($booking["reference"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($booking["full_name"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($booking["agency"]) ?>
                                </td>

                                <td>

                                    <?= htmlspecialchars($booking["departure"]) ?>

                                    →

                                    <?= htmlspecialchars($booking["destination"]) ?>

                                </td>

                                <td>
                                    <?= htmlspecialchars($booking["seat_no"]) ?>
                                </td>

                                <td>

                                    XAF

                                    <?= number_format($booking["amount"]) ?>

                                </td>

                                <td>

                                    <span class="badge bg-success">

                                        <?= htmlspecialchars($booking["status"]) ?>

                                    </span>

                                </td>

                            </tr>

                            <?php

}

}else{

?>

                            <tr>

                                <td colspan="7" class="text-center">

                                    No bookings found.

                                </td>

                            </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

            </div>


        </div>

    </div>

    <script src="jquery-3.7.1.min.js"></script>

    <script src="vendor/js/bootstrap.bundle.min.js"></script>


    <script>

        function updateClock() {

            document.getElementById("clock").innerHTML =

                new Date().toLocaleString();

        }

        updateClock();

        setInterval(updateClock, 1000);



        $("#darkModeBtn").click(function () {

            $("body").toggleClass("dark-mode");

            localStorage.setItem(

                "darkMode",

                $("body").hasClass("dark-mode")

            );

        });



        if (localStorage.getItem("darkMode") == "true") {

            $("body").addClass("dark-mode");

        }



        new Chart(

            document.getElementById("revenueChart"),

            {

                type: "line",

                data: {

                    labels: ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"],

                    datasets: [{

                        label: "Revenue",

                        data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0],

                        borderWidth: 3,

                        fill: true,

                        tension: .4

                    }]

                },

                options: {

                    responsive: true,

                    plugins: {

                        legend: {

                            display: true

                        }

                    }

                }

            }

        );

    </script>

</body>

</html>