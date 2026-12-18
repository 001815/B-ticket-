<?php
require_once __DIR__ . "/session.php";
require_once __DIR__ . "/db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "agency") {
    header("Location: login.php");
    exit();
}

$agencyId = (int) ($_SESSION["agency_id"] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Agency Dashboard | B-Ticket</title>

<link rel="icon" href="mylogo.png">

<link href="vendor/css/bootstrap.min.css" rel="stylesheet">
<link href="vendor/fontawesome/css/all.min.css" rel="stylesheet">
<link href="styles.css" rel="stylesheet">

<style>

body.dark-mode{
background:#121826;
color:#e5e9f0;
}

body.dark-mode .sidebar{
background:#0a2c66;
}

body.dark-mode .topbar,
body.dark-mode .stat-card,
body.dark-mode .card,
body.dark-mode .chart-box,
body.dark-mode .list-group-item,
body.dark-mode .modal-content{
background:#1c2333;
color:#e5e9f0;
box-shadow:0 5px 18px rgba(0,0,0,.35);
border-color:#2c3549;
}

body.dark-mode h2,
body.dark-mode h3,
body.dark-mode h4,
body.dark-mode h5,
body.dark-mode h6{
color:#f1f3f9;
}

body.dark-mode .table{
color:#e5e9f0;
}

body.dark-mode .table thead{
background:#232b3d;
color:#e5e9f0;
}

body.dark-mode .table td,
body.dark-mode .table th{
border-color:#2c3549;
}

body.dark-mode .table-hover tbody tr:hover{
background:#232b3d;
}

body.dark-mode .form-control,
body.dark-mode .form-select{
background:#232b3d;
color:#e5e9f0;
border-color:#3a4359;
}

body.dark-mode .text-muted{
color:#a2abc0 !important;
}

/* Shared agency identity styling: agency name is loaded dynamically per account. */
.agency-welcome{
    position:relative;
    display:flex;
    align-items:center;
    gap:16px;
    padding:18px 22px;
    margin-bottom:22px;
    background:linear-gradient(115deg,#fff 0%,#f7f9fc 72%,#fff4f2 100%);
    border:1px solid #e8edf5;
    border-left:5px solid var(--primary);
    border-radius:14px;
    box-shadow:0 4px 18px rgba(15,23,42,.06);
}
.agency-welcome-mark{
    width:54px;height:54px;flex:0 0 54px;
    display:grid;place-items:center;border-radius:13px;
    color:#fff;background:linear-gradient(135deg,var(--primary),#1d70c9);
    font-size:23px;
}
.agency-eyebrow{
    display:block;margin-bottom:4px;color:#64748b;
    font-size:11px;font-weight:800;letter-spacing:1.3px;text-transform:uppercase;
}
.agency-welcome h3{font-size:clamp(18px,2vw,25px);line-height:1.25;}
.agency-welcome .agency-subtitle{font-size:14px;color:#64748b;}
body.dark-mode .agency-welcome{
    background:linear-gradient(115deg,#1c2333,#202b3e);
    border-color:#2c3549;border-left-color:#4f9cf9;
}
body.dark-mode .agency-eyebrow,body.dark-mode .agency-welcome .agency-subtitle{color:#a2abc0;}
@media(max-width:767px){
    .agency-welcome{padding:14px;gap:12px;align-items:flex-start;}
    .agency-welcome-mark{width:44px;height:44px;flex-basis:44px;font-size:19px;}
}


</style>

    <link rel="stylesheet" href="mobile-nav.css">
    <script src="mobile-nav.js" defer></script>
</head>

<body>

<div class="wrapper">

    <!-- Sidebar -->
    <div class="sidebar">
        <img src="mylogo.png" width="180" class="mx-auto d-block mb-3 rounded">

        <div class="brand text-center">
            <i class="fa-solid fa-bus"></i>
            <strong>B-TICKET</strong>
            <br>
        </div>

        <a href="agency-admin-dashboard.php" class="active">
            <i class="fa fa-gauge"></i> Dashboard
        </a>

        <a href="manage-buses.php">
            <i class="fa fa-bus"></i> Manage Buses
        </a>

        
        <a href="manage-trips.php">
            <i class="fa fa-route"></i> Manage Trips
        </a>

        <a href="boarding.php">
            <i class="fa fa-clipboard-check"></i> Boarding
        </a>

        <a href="promotions.php">
            <i class="fa fa-tags"></i> Promos &amp; Waitlist
        </a>

        <a href="manage-bookings.php">
            <i class="fa fa-ticket"></i> Bookings
        </a>

        <a href="reports.php">
            <i class="fa fa-chart-column"></i> Reports
        </a>

        <a href="agency-settings.php">
            <i class="fa fa-gear"></i> Settings
        </a>

        <a href="#" onclick="logout()">
            <i class="fa fa-right-from-bracket"></i> Logout
        </a>
    </div>

    <!-- Main -->
    <div class="main-content">

        <!-- Shared Agency Admin header: identity and data are specific to the logged-in agency -->
        <div class="topbar d-flex justify-content-between align-items-center agency-welcome">

            <div class="d-flex align-items-center gap-3">
                <div class="agency-welcome-mark" aria-hidden="true">
                    <i class="fa-solid fa-bus"></i>
                </div>
                <div>
                    <span class="agency-eyebrow">Agency workspace</span>
                    <h3 class="fw-bold mb-1">
                        Welcome, <span id="adminName">Agency Admin</span>
                    </h3>
                    <div class="agency-subtitle">
                        <i class="fa-solid fa-building me-1"></i>
                        <span id="agencyName">Loading Agency...</span>
                    </div>
                </div>
            </div>

            <div class="text-end d-flex align-items-center gap-3">

                <button class="btn btn-outline-dark" id="darkModeBtn" title="Toggle dark mode">
                    <i class="fa fa-moon"></i>
                </button>

                <div>
                    <h6 id="todayDate" class="mb-0"></h6>
                    <h4 id="liveClock" class="text-primary fw-bold mb-0"></h4>
                </div>

            </div>

        </div>

        <!-- Quick Actions -->

        <div class="row mb-4">

            <div class="col-md-3 mb-2">

                <button class="btn btn-primary w-100"
                    onclick="window.location='manage-buses.php'">

                    <i class="fa fa-bus"></i>

                    Add Bus

                </button>

            </div>

    

            <div class="col-md-3 mb-2">

                <button class="btn btn-warning w-100"
                    onclick="window.location='manage-trips.php'">

                    <i class="fa fa-route"></i>

                    Create Trip

                </button>

            </div>

            <div class="col-md-3 mb-2">

                <button class="btn btn-danger w-100"
                    onclick="window.location='manage-bookings.php'">

                    <i class="fa fa-ticket"></i>

                    View Bookings

                </button>

            </div>

        </div>

        <!-- Search -->

        <div class="card shadow-sm mb-4">

            <div class="card-body">

                <div class="input-group">

                    <span class="input-group-text">

                        <i class="fa fa-search"></i>

                    </span>

                    <input
                        type="text"
                        id="tripSearch"
                        class="form-control"
                        placeholder="Search buses, trips, passengers...">

                </div>

            </div>

        </div>

        <!-- ================= DASHBOARD STATISTICS ================= -->

<div class="row g-4 mb-4">

    <div class="col-lg-3 col-md-6">
        <div class="stat-card shadow-sm">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <small class="text-muted">Active Buses</small>
                    <h2 id="activeBuses" class="fw-bold mt-2">0</h2>
                    <small class="text-success">
                        <i class="fa fa-arrow-up"></i> Ready for service
                    </small>
                </div>
                <div class="stat-icon bg-primary">
                    <i class="fa fa-bus"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="stat-card shadow-sm">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <small class="text-muted">Today's Trips</small>
                    <h2 id="activeTrips" class="fw-bold mt-2">0</h2>
                    <small class="text-primary">
                        <i class="fa fa-route"></i> Scheduled
                    </small>
                </div>
                <div class="stat-icon bg-success">
                    <i class="fa fa-route"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="stat-card shadow-sm">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <small class="text-muted">Bookings</small>
                    <h2 id="monthBookings" class="fw-bold mt-2">0</h2>
                    <small class="text-warning">
                        This Month
                    </small>
                </div>
                <div class="stat-icon bg-warning">
                    <i class="fa fa-ticket"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="stat-card shadow-sm">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <small class="text-muted">Revenue</small>
                    <h2 id="agencyRevenue" class="fw-bold mt-2">
                        XAF 0
                    </h2>
                    <small class="text-danger">
                        Current Month
                    </small>
                </div>
                <div class="stat-icon bg-danger">
                    <i class="fa fa-coins"></i>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- ================= SECOND ROW ================= -->

<div class="row g-4 mb-4">

    <div class="col-lg-4">

        <div class="card shadow-sm h-100">

            <div class="card-header bg-white">

                <strong>
                    Bus Occupancy
                </strong>

            </div>

            <div class="card-body text-center">

                <div class="display-5 fw-bold text-primary"
                    id="occupancyRate">

                    0%

                </div>

                <div class="progress mt-3" style="height:12px;">

                    <div class="progress-bar"
                        id="occupancyBar"
                        style="width:0%">
                    </div>

                </div>

                <small class="text-muted">

                    Seats booked today

                </small>

            </div>

        </div>

    </div>

    <div class="col-lg-4">

        <div class="card shadow-sm h-100">

            <div class="card-header bg-white">

                <strong>

                    Today's Departures

                </strong>

            </div>

            <div class="card-body">

                <ul class="list-group list-group-flush"
                    id="todayTrips">

                    <li class="list-group-item text-center text-muted">

                        No departures today

                    </li>

                </ul>

            </div>

        </div>

    </div>

    <div class="col-lg-4">

        <div class="card shadow-sm h-100">

            <div class="card-header bg-white">

                <strong>

                    Notifications

                </strong>

            </div>

            <div class="card-body">

                <ul class="list-group list-group-flush"
                    id="notifications">

                    <li class="list-group-item">

                        System ready.

                    </li>

                </ul>

            </div>

        </div>

    </div>

</div>

<!-- ================= CHART ================= -->

<div class="card shadow-sm mb-4">

    <div class="card-header bg-white">

        <strong>

            Monthly Revenue

        </strong>

    </div>

    <div class="card-body">

        <canvas id="revenueChart"
            height="100">

        </canvas>

    </div>

</div>
<!-- ================= UPCOMING TRIPS ================= -->

<div class="card shadow-sm mb-4">

    <div class="card-header bg-white d-flex justify-content-between align-items-center">

        <h5 class="mb-0">
            <i class="fa fa-route text-primary"></i>
            Upcoming Trips
        </h5>

        <a href="manage-trips.php" class="btn btn-sm btn-primary">
            View All
        </a>

    </div>

    <div class="card-body">

        <div id="tripsLoading" class="text-center p-4">

            <div class="spinner-border text-primary"></div>

            <p class="mt-2">Loading trips...</p>

        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle"
                   id="tripsTableWrap"
                   style="display:none">

                <thead class="table-light">

                <tr>

                    <th>Route</th>

                    <th>Date</th>

                    <th>Departure</th>

                    <th>Bus</th>

                    <th>Seats</th>

                    <th>Status</th>

                    <th>Action</th>

                </tr>

                </thead>

                <tbody id="tripsTable">

                </tbody>

            </table>

        </div>

    </div>

</div>

<!-- ================= RECENT BOOKINGS ================= -->

<div class="card shadow-sm mb-4">

    <div class="card-header bg-white d-flex justify-content-between align-items-center">

        <h5 class="mb-0">

            <i class="fa fa-ticket text-success"></i>

            Recent Bookings

        </h5>

        <a href="manage-bookings.php"
           class="btn btn-sm btn-success">

            View All

        </a>

    </div>

    <div class="card-body">

        <div id="bookingsLoading" class="text-center p-4">

            <div class="spinner-border text-success"></div>

            <p class="mt-2">Loading bookings...</p>

        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle"
                   id="bookingsTableWrap"
                   style="display:none">

                <thead class="table-light">

                <tr>

                    <th>Passenger</th>

                    <th>Route</th>

                    <th>Seat</th>

                    <th>Amount</th>

                    <th>Status</th>

                    <th>Action</th>

                </tr>

                </thead>

                <tbody id="bookingsTable">

                </tbody>

            </table>

        </div>

    </div>

</div>

<!-- ================= RECENT ACTIVITY ================= -->

<div class="card shadow-sm">

    <div class="card-header bg-white">

        <h5 class="mb-0">

            <i class="fa fa-clock-rotate-left text-warning"></i>

            Recent Activity

        </h5>

    </div>

    <div class="card-body">

        <ul class="list-group list-group-flush"

            id="activityList">

            <li class="list-group-item text-center text-muted">

                No recent activity.

            </li>

        </ul>

    </div>

</div>

<!-- close .main-content -->
</div>

<!-- close .wrapper -->
</div>

<!-- Chart.js -->

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script src="jquery-3.7.1.min.js"></script>
<script src="esc.js"></script>

<script src="vendor/js/bootstrap.bundle.min.js"></script>

<script>

if (typeof API_URL === "undefined") { var API_URL = "api/"; }

let trips=[];

let bookings=[];

/* ================= PAGE LOAD ================= */

$(function(){

loadAgencyStats();

loadTrips();

loadBookings();

startClock();

loadChart();

setInterval(loadAgencyStats,30000);

if(localStorage.getItem("darkMode")==="true"){
    $("body").addClass("dark-mode");
}

$("#darkModeBtn").click(function(){
    $("body").toggleClass("dark-mode");
    localStorage.setItem("darkMode", $("body").hasClass("dark-mode"));
});

});

/* ================= LIVE CLOCK ================= */

function startClock(){

setInterval(function(){

const now=new Date();

$("#todayDate").text(now.toDateString());

$("#liveClock").text(now.toLocaleTimeString());

},1000);

}

/* ================= REVENUE CHART ================= */

function loadChart(){

new Chart(document.getElementById("revenueChart"),{

type:"line",

data:{

labels:["Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"],

datasets:[{

label:"Revenue",

data:[0,0,0,0,0,0,0,0,0,0,0,0],

fill:true,

tension:.4

}]

}

});

}

/* ================= AGENCY STATS ================= */

function loadAgencyStats(){

$.getJSON(API_URL+"get-agency-stats.php",function(r){

$("#adminName").text(r.admin_name);
$("#agencyName").text(r.agency_name);

$("#activeBuses").text(r.active_buses);
$("#activeTrips").text(r.active_trips_today);
$("#monthBookings").text(r.month_bookings);
$("#agencyRevenue").text("XAF "+Number(r.revenue).toLocaleString());

$("#occupancyRate").text(r.occupancy_rate+"%");
$("#occupancyBar").css("width",r.occupancy_rate+"%");

if(r.today_trips.length===0){

$("#todayTrips").html('<li class="list-group-item text-center text-muted">No departures today</li>');

}else{

let html="";

r.today_trips.forEach(function(t){

html+=`<li class="list-group-item d-flex justify-content-between align-items-center">
<span>${esc(t.from_city)} &rarr; ${esc(t.to_city)}</span>
<span class="badge bg-primary">${t.departure_time}</span>
</li>`;

});

$("#todayTrips").html(html);

}

if(r.activity.length===0){

$("#activityList").html('<li class="list-group-item text-center text-muted">No recent activity.</li>');

}else{

let html="";

r.activity.forEach(function(a){

html+=`<li class="list-group-item">${esc(a.message)}</li>`;

});

$("#activityList").html(html);

}

});

}

/* ================= TRIPS ================= */

function loadTrips(){

$("#tripsLoading").show();
$("#tripsTableWrap").hide();

$.getJSON(API_URL+"get-trips.php",function(r){

trips=r;

let html="";

trips.slice(0,5).forEach(function(t){

let badge=t.status==="Active"?"success":(t.status==="Cancelled"?"danger":"secondary");

html+=`<tr>
<td>${esc(t.from_city)} &rarr; ${esc(t.to_city)}</td>
<td>${t.travel_date}</td>
<td>${t.departure_time}</td>
<td>${esc(t.bus_plate)}</td>
<td>${t.booked}/${t.total_seats}</td>
<td><span class="badge bg-${badge}">${esc(t.status)}</span></td>
<td><a href="manage-trips.php" class="btn btn-sm btn-outline-primary"><i class="fa fa-eye"></i></a></td>
</tr>`;

});

if(trips.length===0){

html='<tr><td colspan="7" class="text-center text-muted">No trips yet</td></tr>';

}

$("#tripsTable").html(html);

$("#tripsLoading").hide();
$("#tripsTableWrap").show();

});

}

/* ================= BOOKINGS ================= */

function loadBookings(){

$("#bookingsLoading").show();
$("#bookingsTableWrap").hide();

$.getJSON(API_URL+"get-bookings.php",function(r){

bookings=r;

let html="";

bookings.slice(0,5).forEach(function(b){

let badge=b.status==="Confirmed"?"success":(b.status==="Cancelled"?"danger":"warning");

html+=`<tr>
<td>${esc(b.passenger_name)}</td>
<td>${esc(b.from_city)} &rarr; ${esc(b.to_city)}</td>
<td>${esc(b.seat_number)}</td>
<td>XAF ${Number(b.amount).toLocaleString()}</td>
<td><span class="badge bg-${badge}">${esc(b.status)}</span></td>
<td><a href="manage-bookings.php" class="btn btn-sm btn-outline-success"><i class="fa fa-eye"></i></a></td>
</tr>`;

});

if(bookings.length===0){

html='<tr><td colspan="6" class="text-center text-muted">No bookings yet</td></tr>';

}

$("#bookingsTable").html(html);

$("#bookingsLoading").hide();
$("#bookingsTableWrap").show();

});

}

/* ================= LOGOUT ================= */

function logout(){

if(confirm("Logout now?")){

window.location.href="logout.php";

}

}

/* End of dashboard. */

</script>

<script src="errors.js?v=3"></script>
</body>

</html>