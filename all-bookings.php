<?php
require_once __DIR__ . "/session.php";

require_once __DIR__ . "/db.php";

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {
    header("Location: login.php");
    exit();
}

$adminName = $_SESSION["full_name"] ?? "Super Administrator";
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>B-Ticket | All Bookings</title>

    <link rel="icon" href="mylogo.png">

    <link rel="stylesheet" href="vendor/css/bootstrap.min.css">

    <link rel="stylesheet" href="vendor/fontawesome/css/all.min.css">

    <link rel="stylesheet" href="styles.css">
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

            <div class="brand">
                <i class="fa-solid fa-bus"></i> B-Ticket
            </div>

            <a href="super-dashboard.php">
                <i class="fa fa-gauge"></i> Dashboard
            </a>

            <a href="manage-agencies.php">
                <i class="fa fa-building"></i> Agencies
            </a>

            <a href="manage-admins.php">
                <i class="fa fa-user-tie"></i> Agency Admins
            </a>

            <a href="all-buses.php">
                <i class="fa fa-bus"></i> Buses
            </a>
            <a href="all-bookings.php" class="active">
                <i class="fa fa-ticket"></i> Bookings
            </a>

            <a href="manage-payments.php">
                <i class="fa fa-money-bill-wave"></i> Payments
            </a>

            <a href="reports.php">
                <i class="fa fa-chart-line"></i> Reports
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
                        All Bookings
                    </h3>

                    <p class="text-muted mb-0">
                        Every booking, across every agency
                    </p>

                </div>

                <div class="d-flex align-items-center gap-2">

                    <button class="btn btn-outline-dark" id="darkModeBtn">
                        <i class="fa fa-moon"></i>
                    </button>

                </div>

            </div>

            <!-- ================= STATS ================= -->

            <div class="row g-3 mb-4">

                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <h6 class="text-muted">Total Bookings</h6>
                        <h3 id="totalBookings">0</h3>
                    </div>
                </div>

                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <h6 class="text-muted">Confirmed</h6>
                        <h3 id="confirmedBookings" class="text-success">0</h3>
                    </div>
                </div>

                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <h6 class="text-muted">Pending / Cancelled</h6>
                        <h3><span id="pendingBookings" class="text-warning">0</span> / <span id="cancelledBookings"
                                class="text-danger">0</span></h3>
                    </div>
                </div>

                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <h6 class="text-muted">Total Revenue</h6>
                        <h3 id="totalRevenue">XAF 0</h3>
                    </div>
                </div>

            </div>

            <!-- ================= FILTERS + TABLE ================= -->

            <div class="topbar mb-3 py-3">

                <div class="row g-2 w-100">

                    <div class="col-md-4">
                        <select id="filterAgency" class="form-select">
                            <option value="">All Agencies</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <select id="filterStatus" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="Confirmed">Confirmed</option>
                            <option value="Pending">Pending</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>

                    <div class="col-md-4 text-md-end">
                        <button class="btn btn-primary" onclick="loadBookings()">
                            <i class="fa fa-filter"></i> Apply Filters
                        </button>
                    </div>

                </div>

            </div>

            <div class="stat-card">

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">
                            <tr>
                                <th>Reference</th>
                                <th>Passenger</th>
                                <th>Agency</th>
                                <th>Route</th>
                                <th>Seat</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>

                        <tbody id="bookingsTable">
                            <tr>
                                <td colspan="8" class="text-center text-muted">Loading bookings...</td>
                            </tr>
                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>

    <script src="jquery-3.7.1.min.js"></script>
<script src="esc.js"></script>
    <script src="vendor/js/bootstrap.bundle.min.js"></script>

    <script>

        if (typeof API_URL === "undefined") { var API_URL = "api/"; }

        $(function () {

            loadAgenciesFilter();
            loadBookingStats();
            loadBookings();

            if (localStorage.getItem("darkMode") === "true") {
                $("body").addClass("dark-mode");
            }

            $("#darkModeBtn").click(function () {
                $("body").toggleClass("dark-mode");
                localStorage.setItem("darkMode", $("body").hasClass("dark-mode"));
            });

        });

        function loadAgenciesFilter() {

            $.getJSON(API_URL + "get-agencies.php", function (agencies) {

                let html = '<option value="">All Agencies</option>';

                agencies.forEach(function (a) {
                    html += `<option value="${a.id}">${esc(a.name)}</option>`;
                });

                $("#filterAgency").html(html);

            });

        }

        function loadBookingStats() {

            $.getJSON(API_URL + "get-booking-stats.php", function (r) {

                $("#totalBookings").text(r.total);
                $("#confirmedBookings").text(r.confirmed);
                $("#pendingBookings").text(r.pending);
                $("#cancelledBookings").text(r.cancelled);
                $("#totalRevenue").text("XAF " + Number(r.revenue).toLocaleString());

            });

        }

        function loadBookings() {

            let agencyId = $("#filterAgency").val();
            let status = $("#filterStatus").val();

            $("#bookingsTable").html('<tr><td colspan="8" class="text-center text-muted">Loading bookings...</td></tr>');

            $.getJSON(API_URL + "get-all-bookings.php", { agency_id: agencyId, status: status }, function (bookings) {

                if (bookings.length === 0) {
                    $("#bookingsTable").html('<tr><td colspan="8" class="text-center text-muted">No bookings found</td></tr>');
                    return;
                }

                let html = "";

                bookings.forEach(function (b) {

                    let badge = b.status === "Confirmed" ? "success" : (b.status === "Cancelled" ? "danger" : "warning");

                    html += `<tr>
                <td>${esc(b.reference)}</td>
                <td>${esc(b.passenger_name)}</td>
                <td>${esc(b.agency_name)}</td>
                <td>${esc(b.from_city)} &rarr; ${esc(b.to_city)}</td>
                <td>${esc(b.seat_no)}</td>
                <td>XAF ${Number(b.amount).toLocaleString()}</td>
                <td><span class="badge bg-${badge}">${esc(b.status)}</span></td>
                <td>${b.booking_date}</td>
            </tr>`;

                });

                $("#bookingsTable").html(html);

            });

        }

    </script>

<script src="errors.js?v=3"></script>
</body>

</html>