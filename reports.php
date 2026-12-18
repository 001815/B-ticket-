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

    <title>B-Ticket | Reports</title>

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
        .main-content{overflow-x:hidden}
</style>

    <style>
        .chart-box {
            background: #fff;
            border-radius: 18px;
            padding: 22px;
            box-shadow: 0 5px 18px rgba(0, 0, 0, .08);
            margin-bottom: 25px;
        }

        body.dark-mode .chart-box {
            background: #1c2333;
            color: #e5e9f0;
        }

        .rank-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }

        body.dark-mode .rank-row {
            border-color: #2c3549;
        }

        .rank-row:last-child {
            border-bottom: none;
        }

        .rank-badge {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #0d6efd;
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            font-weight: 700;
            margin-right: 10px;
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


            <a href="super-dashboard.php">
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

            <a href="reports.php" class="active">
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
                        Reports
                    </h3>

                    <p class="text-muted mb-0">
                        Platform performance over the last 12 months
                    </p>

                </div>

                <div class="d-flex align-items-center gap-2">

                    <button class="btn btn-outline-dark" id="darkModeBtn">
                        <i class="fa fa-moon"></i>
                    </button>

                </div>

            </div>

            <!-- ================= SALES REPORT ================= -->

            <div class="chart-box mb-4" id="salesReport">
                <h6 class="fw-bold mb-3"><i class="fa fa-file-csv text-success"></i> Sales report</h6>
                <form id="srForm" class="row g-2 align-items-end">
                    <div class="col-6 col-md-3"><label class="form-label small mb-1">From</label><input type="date" id="srFrom" class="form-control form-control-sm"></div>
                    <div class="col-6 col-md-3"><label class="form-label small mb-1">To</label><input type="date" id="srTo" class="form-control form-control-sm"></div>
                    <div class="col-6 col-md-2"><label class="form-label small mb-1">Group by</label>
                        <select id="srGroup" class="form-select form-select-sm"><option value="agency">Agency</option><option value="day">Day</option><option value="month">Month</option></select></div>
                    <div class="col-6 col-md-2"><label class="form-label small mb-1">Agency</label>
                        <select id="srAgency" class="form-select form-select-sm"><option value="0">All</option></select></div>
                    <div class="col-12 col-md-2 d-flex gap-2">
                        <button class="btn btn-primary btn-sm flex-fill" type="submit">Show</button>
                        <a class="btn btn-success btn-sm flex-fill" id="srCsv" href="#"><i class="fa fa-download"></i> CSV</a>
                    </div>
                </form>
                <div id="srMsg" class="small mt-2"></div>
                <div class="table-responsive mt-2">
                    <table class="table table-sm align-middle mb-0" id="srTable" style="display:none">
                        <thead><tr><th id="srHead">Agency</th><th class="text-end">Seats sold</th><th class="text-end">Trips</th><th class="text-end">Revenue (XAF)</th></tr></thead>
                        <tbody></tbody>
                        <tfoot><tr class="fw-bold"><td>Total</td><td class="text-end" id="srTotSeats"></td><td></td><td class="text-end" id="srTotRev"></td></tr></tfoot>
                    </table>
                </div>
                <div class="small text-muted mt-2">Counts confirmed tickets by booking date. The CSV opens in Excel.</div>
            </div>

            <script>
            (function () {
                function ymd(d) { return d.toISOString().slice(0, 10); }
                var f = document.getElementById("srForm"), msg = document.getElementById("srMsg");
                var to = new Date(), from = new Date(Date.now() - 29 * 86400000);
                document.getElementById("srTo").value = ymd(to);
                document.getElementById("srFrom").value = ymd(from);
                function qs(extra) {
                    return "from=" + encodeURIComponent(document.getElementById("srFrom").value) +
                        "&to=" + encodeURIComponent(document.getElementById("srTo").value) +
                        "&group=" + document.getElementById("srGroup").value +
                        "&agency_id=" + document.getElementById("srAgency").value + (extra || "");
                }
                function setCsv() { document.getElementById("srCsv").href = "api/sales-report.php?" + qs("&format=csv"); }
                function esc2(t) { var d = document.createElement("div"); d.textContent = t; return d.innerHTML; }
                function run() {
                    setCsv(); msg.className = "small mt-2 text-muted"; msg.textContent = "Loading...";
                    fetch("api/sales-report.php?" + qs(), { credentials: "same-origin" })
                        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
                        .then(function (x) {
                            var t = document.getElementById("srTable");
                            if (!x.ok) { t.style.display = "none"; msg.className = "small mt-2 text-danger"; msg.textContent = x.j.error || "Could not load the report."; return; }
                            var g = document.getElementById("srGroup").value;
                            document.getElementById("srHead").textContent = g === "agency" ? "Agency" : (g === "month" ? "Month" : "Date");
                            var body = t.querySelector("tbody");
                            body.innerHTML = x.j.rows.map(function (r) {
                                return "<tr><td>" + esc2(r.label) + '</td><td class="text-end">' + r.seats + '</td><td class="text-end">' + r.trips + '</td><td class="text-end">' + Math.round(r.revenue).toLocaleString("en-US") + "</td></tr>";
                            }).join("");
                            document.getElementById("srTotSeats").textContent = x.j.totals.seats;
                            document.getElementById("srTotRev").textContent = Math.round(x.j.totals.revenue).toLocaleString("en-US");
                            t.style.display = x.j.rows.length ? "" : "none";
                            msg.className = "small mt-2 text-muted"; msg.textContent = x.j.rows.length ? "" : "No sales in this period.";
                        })
                        .catch(function () { msg.className = "small mt-2 text-danger"; msg.textContent = "Could not load the report."; });
                }
                f.addEventListener("submit", function (e) { e.preventDefault(); run(); });
                ["srFrom", "srTo", "srGroup", "srAgency"].forEach(function (id) { document.getElementById(id).addEventListener("change", setCsv); });
                fetch("api/get-agencies.php", { credentials: "same-origin" }).then(function (r) { return r.json(); }).then(function (rows) {
                    var sel = document.getElementById("srAgency");
                    (Array.isArray(rows) ? rows : []).forEach(function (a) { var o = document.createElement("option"); o.value = a.id; o.textContent = a.name; sel.appendChild(o); });
                }).catch(function () {});
                run();
            })();
            </script>

            <!-- ================= CHARTS ================= -->

            <div class="row">

                <div class="col-lg-8">

                    <div class="chart-box">
                        <h6 class="fw-bold mb-3">Revenue (Last 12 Months)</h6>
                        <canvas id="revenueChart" height="110"></canvas>
                    </div>

                    <div class="chart-box">
                        <h6 class="fw-bold mb-3">Bookings (Last 12 Months)</h6>
                        <canvas id="bookingsChart" height="110"></canvas>
                    </div>

                </div>

                <div class="col-lg-4">

                    <div class="chart-box">
                        <h6 class="fw-bold mb-3"><i class="fa fa-trophy text-warning"></i> Top Agencies by Revenue</h6>
                        <div id="topAgencies">
                            <p class="text-muted text-center mb-0">Loading...</p>
                        </div>
                    </div>

                    <div class="chart-box">
                        <h6 class="fw-bold mb-3"><i class="fa fa-route text-primary"></i> Top Routes</h6>
                        <div id="topRoutes">
                            <p class="text-muted text-center mb-0">Loading...</p>
                        </div>
                    </div>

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

            if (localStorage.getItem("darkMode") === "true") {
                $("body").addClass("dark-mode");
            }

            $("#darkModeBtn").click(function () {
                $("body").toggleClass("dark-mode");
                localStorage.setItem("darkMode", $("body").hasClass("dark-mode"));
            });

            loadReports();

        });

        function loadReports() {

            $.getJSON(API_URL + "get-reports-data.php", function (r) {

                new Chart(document.getElementById("revenueChart"), {
                    type: "line",
                    data: {
                        labels: r.labels,
                        datasets: [{
                            label: "Revenue (XAF)",
                            data: r.monthly_revenue,
                            borderColor: "#0d6efd",
                            backgroundColor: "rgba(13,110,253,.1)",
                            borderWidth: 3,
                            tension: .3,
                            fill: true
                        }]
                    },
                    options: {
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true } }
                    }
                });

                new Chart(document.getElementById("bookingsChart"), {
                    type: "bar",
                    data: {
                        labels: r.labels,
                        datasets: [{
                            label: "Bookings",
                            data: r.monthly_bookings,
                            backgroundColor: "#ffc107",
                            borderRadius: 6
                        }]
                    },
                    options: {
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                    }
                });

                let agenciesHtml = "";

                if (r.top_agencies.length === 0 || !r.top_agencies[0].name) {
                    agenciesHtml = '<p class="text-muted text-center mb-0">No data yet</p>';
                } else {
                    r.top_agencies.forEach(function (a, i) {
                        agenciesHtml += `<div class="rank-row">
                    <span><span class="rank-badge">${i + 1}</span>${esc(a.name)}</span>
                    <strong>XAF ${Number(a.revenue).toLocaleString()}</strong>
                </div>`;
                    });
                }

                $("#topAgencies").html(agenciesHtml);

                let routesHtml = "";

                if (r.top_routes.length === 0) {
                    routesHtml = '<p class="text-muted text-center mb-0">No data yet</p>';
                } else {
                    r.top_routes.forEach(function (rt, i) {
                        routesHtml += `<div class="rank-row">
                    <span><span class="rank-badge">${i + 1}</span>${esc(rt.from_city)} &rarr; ${esc(rt.to_city)}</span>
                    <strong>${rt.bookings} trips</strong>
                </div>`;
                    });
                }

                $("#topRoutes").html(routesHtml);

            });

        }

    </script>

<script src="errors.js?v=3"></script>
</body>

</html>