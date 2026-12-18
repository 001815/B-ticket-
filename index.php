<?php
require_once __DIR__ . "/session.php";
require_once __DIR__ . "/db.php";

// Homepage statistics
$agencyCount = (int) $conn->query("SELECT COUNT(*) AS c FROM agencies WHERE status='Active'")->fetch()["c"];

$routeCount = (int) $conn->query("
    SELECT COUNT(DISTINCT CONCAT(from_city,'-',to_city)) AS c FROM trips
")->fetch()["c"];

$passengerCount = (int) $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='passenger'")->fetch()["c"];

$todayTripsCount = (int) $conn->query("
    SELECT COUNT(*) AS c FROM trips WHERE travel_date = CURDATE() AND status='Active'
")->fetch()["c"];

// Aliases matching the names already used further down in this page's markup
$totalAgencies = $agencyCount;
$totalRoutes = $routeCount;
$totalPassengers = $passengerCount;
$totalTripsToday = $todayTripsCount;

// Cities for the search dropdowns
$cities = $conn->query("
    SELECT from_city AS city FROM trips WHERE from_city IS NOT NULL AND from_city != ''
    UNION
    SELECT to_city AS city FROM trips WHERE to_city IS NOT NULL AND to_city != ''
    ORDER BY city ASC
")->fetchAll();

// Active agencies for the showcase section
$agencies = $conn->query("
    SELECT
        agencies.id, agencies.name, agencies.logo,
        (SELECT COUNT(*) FROM buses WHERE buses.agency_id = agencies.id) AS bus_count,
        (SELECT COUNT(DISTINCT CONCAT(from_city,'-',to_city)) FROM trips WHERE trips.agency_id = agencies.id) AS route_count
    FROM agencies
    WHERE status = 'Active'
    ORDER BY name ASC
")->fetchAll();

// Passenger reviews for the homepage
$reviews = $conn->query("
    SELECT
        reviews.rating, reviews.comment, reviews.created_at,
        users.full_name AS passenger,
        agencies.name AS agency
    FROM reviews
    JOIN users ON reviews.user_id = users.id
    JOIN agencies ON reviews.agency_id = agencies.id
    WHERE reviews.comment IS NOT NULL AND reviews.comment != ''
    ORDER BY reviews.id DESC
    LIMIT 6
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>B-Ticket | Online Bus Reservation System</title>

<meta name="description" content="Book bus tickets online in Cameroon with trusted transport agencies.">

<link rel="icon" href="mylogo.png">

<link href="vendor/css/bootstrap.min.css" rel="stylesheet">
<link href="vendor/fontawesome/css/all.min.css" rel="stylesheet">
<link href="style.css" rel="stylesheet">

<style>

html{
scroll-behavior:smooth;
}

body{
background:#f7f9fc;
overflow-x:hidden;
}

/* ================= Loader ================= */

#loader{
position:fixed;
top:0;
left:0;
width:100%;
height:100%;
background:#fff;
z-index:999999;
display:flex;
justify-content:center;
align-items:center;
}

.loader-circle{
width:70px;
height:70px;
border-radius:50%;
border:7px solid #e3e3e3;
border-top:7px solid #0d47a1;
animation:spin 1s linear infinite;
}

@keyframes spin{

100%{
transform:rotate(360deg);
}

}

/* ================= Navbar ================= */

.navbar{

background:#fff;

box-shadow:0 5px 20px rgba(0,0,0,.08);

transition:.3s;

}

.navbar .navbar-brand{color:#0d6efd !important}
.navbar .navbar-toggler{border:1px solid #9db8e8;padding:6px 10px;margin-left:auto}
.navbar .navbar-toggler:focus{box-shadow:0 0 0 3px rgba(13,110,253,.25)}
.acct-avatar{position:relative;width:34px;height:34px;border-radius:50%;background:#0d6efd;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-weight:700;overflow:hidden;flex:0 0 34px}
.acct-avatar img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.navbar-brand img{

width:55px;

height:55px;

border-radius:12px;

}

.nav-link{

font-weight:600;

}

.btn-primary{

background:#0d47a1;

border:none;

}

.btn-primary:hover{

background:#093170;

}

/* ================= Announcement ================= */

.announcement{

margin-top:82px;

background:#ffc107;

padding:10px;

font-weight:600;

white-space:nowrap;

overflow:hidden;

}

.announcement span{

display:inline-block;

padding-left:100%;

animation:marquee 18s linear infinite;

}

@keyframes marquee{

0%{

transform:translateX(0);

}

100%{

transform:translateX(-100%);

}

}

/* ================= Hero ================= */

.hero{

background:linear-gradient(135deg,#87CEEB,#0d47a1);

min-height:90vh;

display:flex;

align-items:center;

color:#fff;

padding:80px 0;

}

.search-card{

background:#fff;

border-radius:20px;

padding:35px;

box-shadow:0 20px 45px rgba(0,0,0,.2);

}

/* ================= Stats ================= */

.stats{

padding:70px 0;

background:#fff;

}

.stat-card{

padding:30px;

border-radius:18px;

transition:.3s;

background:#fff;

box-shadow:0 5px 20px rgba(0,0,0,.08);

text-align:center;

}

.stat-card:hover{

transform:translateY(-6px);

}

.stat-card i{

font-size:45px;

color:#0d47a1;

margin-bottom:15px;

}

/* ================= Features ================= */

.features{

padding:80px 0;

}

.feature{

background:#fff;

padding:35px;

border-radius:20px;

height:100%;

transition:.3s;

box-shadow:0 5px 20px rgba(0,0,0,.08);

}

.feature:hover{

transform:translateY(-8px);

}

.feature i{

font-size:50px;

color:#0d47a1;

margin-bottom:20px;

}


/* ---- Agencies: one horizontal row you can swipe / scroll sideways ---- */
.agency-strip-wrap{position:relative}
.agency-strip{display:flex;gap:18px;overflow-x:auto;scroll-snap-type:x mandatory;scroll-behavior:smooth;-webkit-overflow-scrolling:touch;padding:6px 4px 18px;scrollbar-width:thin}
.agency-strip::-webkit-scrollbar{height:8px}
.agency-strip::-webkit-scrollbar-thumb{background:#c5d3ea;border-radius:8px}
.agency-slide{flex:0 0 min(78vw,270px);scroll-snap-align:start}
.agency-slide .card{border:0;border-radius:18px;transition:transform .2s,box-shadow .2s}
.agency-slide .card:hover{transform:translateY(-4px);box-shadow:0 10px 24px rgba(13,110,253,.18)!important}
.agency-arrow{position:absolute;top:calc(50% - 22px);z-index:3;width:44px;height:44px;border:0;border-radius:50%;background:#fff;color:#0d47a1;box-shadow:0 4px 14px rgba(0,0,0,.2);display:none}
.agency-arrow.left{left:-14px}.agency-arrow.right{right:-14px}
@media (min-width:768px){.agency-arrow{display:block}.agency-slide{flex-basis:270px}}
</style>

<link rel="manifest" href="manifest.json">
<meta name="theme-color" content="#0a2c66">
<link rel="icon" type="image/png" href="assets/icons/icon-192.png">
<link rel="apple-touch-icon" href="assets/icons/icon-192.png">
</head>

<body>

<!-- Loader -->

<div id="loader">

<div class="loader-circle"></div>

</div>

<!-- Navbar -->

<nav class="navbar navbar-expand-lg navbar-light fixed-top">

<div class="container">

<a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-primary" href="index.php">

<img src="mylogo.png">

<span>B-TICKET</span>

</a>

<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Open menu">

<span class="navbar-toggler-icon"></span>

</button>

<div class="collapse navbar-collapse" id="nav">

<ul class="navbar-nav ms-auto align-items-lg-center">

<li class="nav-item">

<a class="nav-link" href="#features">Features</a>

</li>

<li class="nav-item">

<a class="nav-link" href="#agencies">Agencies</a>

</li>

<li class="nav-item">

<a class="nav-link" href="#reviews">Reviews</a>

</li>

<?php if (isset($_SESSION["user_id"])): ?>
<?php
$navRole = $_SESSION["role"] ?? "";
$navName = trim((string) ($_SESSION["full_name"] ?? "")) ?: "My account";
$navFirst = explode(" ", $navName)[0];
$navPhoto = "";
if ($navRole === "passenger") {
    try {
        $ps = $conn->prepare("SELECT photo FROM users WHERE id = ?");
        $ps->execute([(int) $_SESSION["user_id"]]);
        $pv = $ps->fetchColumn();
        if ($pv) { $navPhoto = "uploads/" . $pv; }
    } catch (Throwable $e) { $navPhoto = ""; }
}
?>
<?php if ($navRole === "passenger"): ?>

<li class="nav-item dropdown ms-lg-3">
<a class="nav-link dropdown-toggle d-flex align-items-center gap-2 fw-semibold" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
<span class="acct-avatar">
<?php if ($navPhoto): ?>
<img src="<?php echo htmlspecialchars($navPhoto); ?>" alt="" onerror="this.remove()">
<?php endif; ?>
<?php echo htmlspecialchars(mb_strtoupper(mb_substr($navName, 0, 1))); ?>
</span>
<span>Hi, <?php echo htmlspecialchars($navFirst); ?></span>
</a>
<ul class="dropdown-menu dropdown-menu-end shadow border-0">
<li><a class="dropdown-item" href="profile.php"><i class="fa fa-user me-2 text-primary"></i>My Profile</a></li>
<li><a class="dropdown-item" href="my-tickets.php"><i class="fa fa-ticket me-2 text-primary"></i>My Tickets</a></li>
<li><hr class="dropdown-divider"></li>
<li><a class="dropdown-item text-danger" href="logout.php"><i class="fa fa-right-from-bracket me-2"></i>Logout</a></li>
</ul>
</li>

<?php else: ?>

<li class="nav-item ms-lg-3">
<a href="<?php echo $navRole === "admin" ? "super-dashboard.php" : "agency-admin-dashboard.php"; ?>" class="btn btn-primary px-4">Dashboard</a>
</li>

<li class="nav-item ms-lg-2">
<a href="logout.php" class="btn btn-outline-primary px-4">Logout</a>
</li>

<?php endif; ?>

<?php else: ?>

<li class="nav-item ms-lg-3">

<a href="login.php" class="btn btn-primary px-4">

Login

</a>

</li>

<li class="nav-item ms-lg-2">

<a href="register.php" class="btn btn-outline-primary px-4">

Register

</a>

</li>

<?php endif; ?>

</ul>

</div>

</div>

</nav>

<div class="announcement">

<span>

🚌 Welcome to B-TICKET • Secure Online Bus Reservation Platform • Search Available Trips • Book Seats • Multiple Payment Methods • Trusted Bus Agencies Across Cameroon

</span>

</div>

<section class="hero">

<div class="container">

<div class="row align-items-center">

<div class="col-lg-6 mb-5 mb-lg-0">

<h1 class="display-4 fw-bold">
Travel Across Cameroon
With Confidence
</h1>

<p class="lead mt-4 mb-4">
Search, compare and book bus tickets from trusted transport agencies
all over Cameroon. Safe, fast and reliable.
</p>

<div class="d-flex flex-wrap gap-3">

<div>
<i class="fas fa-shield-alt fa-lg me-2"></i>
Secure Booking
</div>

<div>
<i class="fas fa-credit-card fa-lg me-2"></i>
Multiple Payments
</div>

<div>
<i class="fas fa-ticket-alt fa-lg me-2"></i>
Instant E-Ticket
</div>

</div>

</div>

<div class="col-lg-6">

<div class="search-card">

<h3 class="text-center text-dark mb-4">
Search Available Trips
</h3>

<form id="searchForm" method="GET" action="trips.php">

<div class="row g-3">

<div class="col-md-6">

<label class="form-label text-dark">
Departure
</label>

<select
class="form-select"
name="from"
id="from"
required>

<option value="">
Select Departure
</option>

<?php foreach ($cities as $c): ?>
<option value="<?php echo htmlspecialchars($c["city"] ?? ""); ?>"><?php echo htmlspecialchars($c["city"] ?? ""); ?></option>
<?php endforeach; ?>

</select>

</div>

<div class="col-md-6">

<label class="form-label text-dark">
Destination
</label>

<select
class="form-select"
name="to"
id="to"
required>

<option value="">
Select Destination
</option>

<?php foreach ($cities as $c): ?>
<option value="<?php echo htmlspecialchars($c["city"] ?? ""); ?>"><?php echo htmlspecialchars($c["city"] ?? ""); ?></option>
<?php endforeach; ?>

</select>

</div>

<div class="col-md-6">

<label class="form-label text-dark">

Departure Date

</label>

<input
type="date"
class="form-control"
id="travelDate"
name="travel_date"
required>

</div>

<div class="col-md-6">

<label class="form-label text-dark">

Passengers

</label>

<select
class="form-select"
name="passengers">

<option value="1">1 Passenger</option>

<option value="2">2 Passengers</option>

<option value="3">3 Passengers</option>

<option value="4">4 Passengers</option>

<option value="5">5+ Passengers</option>

</select>

</div>

<div class="col-12">

<button
class="btn btn-primary w-100 py-3 fw-bold">

<i class="fas fa-search me-2"></i>

Search Available Trips

</button>

</div>

</div>

</form>

</div>

</div>

</div>

</div>

</section>

<!-- ================= STATISTICS ================= -->

<section class="stats">

<div class="container">

<div class="row g-4">

<div class="col-md-3">

<div class="stat-card">

<i class="fas fa-building"></i>

<h2 id="agencyCount">

<?php echo $totalAgencies; ?>

</h2>

<p class="text-muted">

Registered Agencies

</p>

</div>

</div>

<div class="col-md-3">

<div class="stat-card">

<i class="fas fa-route"></i>

<h2 id="routeCount">

<?php echo $totalRoutes; ?>

</h2>

<p class="text-muted">

Available Routes

</p>

</div>

</div>

<div class="col-md-3">

<div class="stat-card">

<i class="fas fa-users"></i>

<h2 id="passengerCount">

<?php echo $totalPassengers; ?>

</h2>

<p class="text-muted">

Registered Passengers

</p>

</div>

</div>

<div class="col-md-3">

<div class="stat-card">

<i class="fas fa-bus"></i>

<h2 id="todayTrips">

<?php echo $totalTripsToday; ?>

</h2>

<p class="text-muted">

Trips Today

</p>

</div>

</div>

</div>

</div>

</section>

<!-- ================= FEATURES ================= -->

<section
class="features bg-light"
id="features">

<div class="container">

<div class="text-center mb-5">

<h2 class="fw-bold">

Why Choose B-TICKET?

</h2>

<p class="text-muted">

Everything you need for a comfortable trip.

</p>

</div>

<div class="row g-4">

<div class="col-lg-4">

<div class="feature">

<i class="fas fa-bolt"></i>

<h4>

Fast Booking

</h4>

<p>

Book your trip within minutes without visiting any agency.

</p>

</div>

</div>

<div class="col-lg-4">

<div class="feature">

<i class="fas fa-lock"></i>

<h4>

Secure Payments

</h4>

<p>

Pay safely using supported payment methods.

</p>

</div>

</div>

<div class="col-lg-4">

<div class="feature">

<i class="fas fa-headset"></i>

<h4>

24/7 Support

</h4>

<p>

Need help? Our support team is always available.

</p>

</div>

</div>

<div class="col-lg-4">

<div class="feature">

<i class="fas fa-map-marker-alt"></i>

<h4>

Nationwide Coverage

</h4>

<p>

Travel between major cities across Cameroon.

</p>

</div>

</div>

<div class="col-lg-4">

<div class="feature">

<i class="fas fa-chair"></i>

<h4>

Choose Your Seat

</h4>

<p>

Select your preferred seat before payment.

</p>

</div>

</div>

<div class="col-lg-4">

<div class="feature">

<i class="fas fa-qrcode"></i>

<h4>

Digital Ticket

</h4>

<p>

Receive your ticket instantly after payment.

</p>

</div>

</div>

</div>

</div>

</section>
<!-- ================= REGISTERED AGENCIES ================= -->

<section class="py-5 bg-white" id="agencies">

<div class="container">

<div class="text-center mb-5">

<h2 class="fw-bold">
Our Transport Agencies
</h2>

<p class="text-muted">
Choose from trusted transport companies across Cameroon.
</p>

</div>

<?php if (count($agencies) === 0): ?>

<div class="row g-4" id="agencyContainer">

<div class="col-12">

<div class="alert alert-light border text-center">

<i class="fas fa-building fa-3x text-secondary mb-3"></i>

<h5>
No Agencies Available Yet
</h5>

<p class="text-muted mb-0">

Transport agencies created by the Super Admin will appear here.

</p>

</div>

</div>

</div>

<?php else: ?>

<div class="agency-strip-wrap">

<button type="button" class="agency-arrow left" id="agencyPrev" aria-label="Previous agencies"><i class="fas fa-chevron-left"></i></button>

<div class="agency-strip" id="agencyContainer" tabindex="0" aria-label="Transport agencies, scroll sideways">

<?php foreach ($agencies as $a): ?>

<div class="agency-slide">

<div class="card h-100 shadow-sm text-center p-4">

<img src="<?php echo $a["logo"] ? "uploads/" . htmlspecialchars($a["logo"]) : "assets/images/default-agency.svg"; ?>"
     alt="<?php echo htmlspecialchars($a["name"]); ?>"
     class="mx-auto mb-3 rounded"
     style="width:90px;height:90px;object-fit:cover;">

<h5 class="fw-bold"><?php echo htmlspecialchars($a["name"]); ?></h5>

<p class="text-muted mb-0">
<?php echo (int) $a["bus_count"]; ?> buses &bull; <?php echo (int) $a["route_count"]; ?> routes
</p>

</div>

</div>

<?php endforeach; ?>

</div>

<button type="button" class="agency-arrow right" id="agencyNext" aria-label="Next agencies"><i class="fas fa-chevron-right"></i></button>

</div>

<div class="text-center text-muted small mt-2 d-md-none"><i class="fas fa-arrows-left-right"></i> Swipe to see more agencies</div>

<?php endif; ?>

</div>

</section>

<!-- ================= WHY BOOK WITH US ================= -->

<section class="py-5 bg-light">

<div class="container">

<div class="row align-items-center">

<div class="col-lg-6">

<img
src="images/travel.svg"
class="img-fluid"
alt="Travel">

</div>

<div class="col-lg-6">

<h2 class="fw-bold mb-4">

Why Thousands Will Choose B-TICKET

</h2>

<div class="mb-4">

<h5>

<i class="fas fa-check-circle text-success me-2"></i>

Verified Agencies

</h5>

<p class="text-muted">

Every transport agency is verified before joining the platform.

</p>

</div>

<div class="mb-4">

<h5>

<i class="fas fa-check-circle text-success me-2"></i>

Easy Cancellation

</h5>

<p class="text-muted">

Passengers can cancel bookings according to agency policies.

</p>

</div>

<div class="mb-4">

<h5>

<i class="fas fa-check-circle text-success me-2"></i>

Instant Confirmation

</h5>

<p class="text-muted">

Receive your booking confirmation immediately after payment.

</p>

</div>

<div>

<h5>

<i class="fas fa-check-circle text-success me-2"></i>

Digital QR Ticket

</h5>

<p class="text-muted">

Every successful booking generates a secure QR-code ticket.

</p>

</div>

</div>

</div>

</div>

</section>

<!-- ================= REVIEWS ================= -->

<section class="py-5" id="reviews">

<div class="container">

<div class="text-center mb-5">

<h2 class="fw-bold">

Passenger Reviews

</h2>

<p class="text-muted">

Real reviews from verified passengers.

</p>

</div>

<div class="row">

<?php if (count($reviews) === 0): ?>

<div class="col-12">

<div class="border rounded-4 p-5 text-center bg-white shadow-sm">

<i class="far fa-comment-dots fa-4x text-secondary mb-3"></i>

<h4>

No Reviews Yet

</h4>

<p class="text-muted mb-0">

Passenger reviews will appear here once bookings have been completed.

</p>

</div>

</div>

<?php else: ?>

<?php foreach ($reviews as $r): ?>

<div class="col-md-4 mb-4">

<div class="border rounded-4 p-4 h-100 bg-white shadow-sm">

<div class="mb-2">
<?php for ($i = 1; $i <= 5; $i++): ?>
<i class="fa fa-star <?php echo $i <= $r["rating"] ? "text-warning" : "text-secondary"; ?>"></i>
<?php endfor; ?>
</div>

<p class="text-muted">
"<?php echo htmlspecialchars($r["comment"]); ?>"
</p>

<div class="fw-bold"><?php echo htmlspecialchars($r["passenger"]); ?></div>
<small class="text-muted"><?php echo htmlspecialchars($r["agency"]); ?></small>

</div>

</div>

<?php endforeach; ?>

<?php endif; ?>

</div>

</div>

</section>

<!-- ================= NEWSLETTER ================= -->

<section class="py-5 bg-primary text-white">

<div class="container text-center">

<h2>

Stay Updated

</h2>

<p>

Receive updates about new routes, agencies and special offers.

</p>

<form
class="row justify-content-center g-3"
id="newsletterForm">

<div class="col-md-6">

<input
type="email"
class="form-control form-control-lg"
placeholder="Enter your email"
required>

</div>

<div class="col-md-2">

<button
class="btn btn-warning btn-lg w-100">

Subscribe

</button>

</div>

</form>

</div>

</section>
<!-- ================= FOOTER ================= -->

<footer class="bg-dark text-white pt-5 pb-3">

<div class="container">

<div class="row">

<div class="col-lg-4 mb-4">

<h4 class="fw-bold">

B-TICKET

</h4>

<p>

A modern online bus reservation platform connecting passengers with trusted transport agencies across Cameroon.

</p>

<div class="mt-4">

<a href="#" class="text-white me-3">

<i class="fab fa-facebook fa-lg"></i>

</a>

<a href="#" class="text-white me-3">

<i class="fab fa-instagram fa-lg"></i>

</a>

<a href="#" class="text-white me-3">

<i class="fab fa-x-twitter fa-lg"></i>

</a>

<a href="#" class="text-white">

<i class="fab fa-linkedin fa-lg"></i>

</a>

</div>

</div>

<div class="col-lg-2 mb-4">

<h5>

Company

</h5>

<ul class="list-unstyled">

<li><a href="about.php" class="text-white text-decoration-none">About Us</a></li>

<li><a href="#" class="text-white text-decoration-none">Careers</a></li>

<li><a href="#" class="text-white text-decoration-none">Partners</a></li>

<li><a href="#" class="text-white text-decoration-none">Contact</a></li>

</ul>

</div>

<div class="col-lg-3 mb-4">

<h5>

Quick Links

</h5>

<ul class="list-unstyled">

<li><a href="login.php" class="text-white text-decoration-none">Login</a></li>

<li><a href="register.php" class="text-white text-decoration-none">Register</a></li>

<li><a href="privacy.php" class="text-white text-decoration-none">Privacy Policy</a></li>

<li><a href="terms.php" class="text-white text-decoration-none">Terms & Conditions</a></li>

</ul>

</div>

<div class="col-lg-3 mb-4">

<h5>

Contact

</h5>

<p>

<i class="fas fa-envelope me-2"></i>

tambobevaden@gmail.com

</p>

<p>

<i class="fas fa-phone me-2"></i>

+237 650 147 030

</p>

<p>

<i class="fas fa-map-marker-alt me-2"></i>

Cameroon

</p>

</div>

</div>

<hr>

<div class="text-center">

© <?php echo date("Y"); ?> B-TICKET.
All Rights Reserved.

</div>

</div>

</footer>

<a
href="https://wa.me/237653008776"
class="btn btn-success rounded-circle shadow-lg"
style="position:fixed;bottom:14px;right:12px;width:48px;height:48px;display:flex;align-items:center;justify-content:center;z-index:1000;opacity:.92;" aria-label="Chat on WhatsApp">

<i class="fab fa-whatsapp fa-xl"></i>

</a>

<button
id="topBtn"
class="btn btn-primary rounded-circle shadow"
style="position:fixed;bottom:72px;right:14px;width:44px;height:44px;display:none;z-index:999;">

<i class="fas fa-arrow-up"></i>

</button>

<script src="jquery-3.7.1.min.js"></script>

<script src="vendor/js/bootstrap.bundle.min.js"></script>

<script src="script.js"></script>

<script>

$(document).ready(function(){

// Minimum date
$("#travelDate").attr(
"min",
new Date().toISOString().split("T")[0]
);

// Hide loader
setTimeout(function(){

$("#loader").fadeOut();

},700);

});


$(window).scroll(function(){

if($(this).scrollTop()>300){

$("#topBtn").fadeIn();

}else{

$("#topBtn").fadeOut();

}

});

$("#topBtn").click(function(){

$("html,body").animate({

scrollTop:0

},600);

});

// Search validation

$("#searchForm").submit(function(e){

let from=$("#from").val();

let to=$("#to").val();

if(from==to && from!=""){

e.preventDefault();

alert("Departure and destination cannot be the same.");

}

});

// Newsletter

$("#newsletterForm").submit(function(e){

e.preventDefault();

alert("Newsletter integration will be activated after backend setup.");

});

</script>

<script>
(function () {
    var strip = document.getElementById("agencyContainer"),
        prev = document.getElementById("agencyPrev"), next = document.getElementById("agencyNext");
    if (!strip || !prev || !next || !strip.classList.contains("agency-strip")) return;
    function step() { return Math.max(240, strip.clientWidth * 0.8); }
    prev.addEventListener("click", function () { strip.scrollBy({ left: -step(), behavior: "smooth" }); });
    next.addEventListener("click", function () { strip.scrollBy({ left: step(), behavior: "smooth" }); });
    function edges() {
        prev.style.opacity = strip.scrollLeft < 8 ? ".35" : "1";
        next.style.opacity = strip.scrollLeft + strip.clientWidth >= strip.scrollWidth - 8 ? ".35" : "1";
    }
    strip.addEventListener("scroll", edges, { passive: true }); window.addEventListener("resize", edges); edges();
})();
</script>
<script>
(function(){
  try{
    var q=new URLSearchParams(location.search), f=q.get('from'), t=q.get('to'), d=q.get('date');
    if(!f&&!t) return;
    var from=document.getElementById('from'), to=document.getElementById('to'), date=document.getElementById('travelDate');
    function pick(sel,v){ if(!sel||!v) return; for(var i=0;i<sel.options.length;i++){ if(sel.options[i].value===v){ sel.value=v; sel.dispatchEvent(new Event('change')); return; } } }
    pick(from,f); pick(to,t);
    if(date&&d&&/^\d{4}-\d{2}-\d{2}$/.test(d)) date.value=d;
    var form=document.getElementById('searchForm');
    if(form){ form.scrollIntoView({behavior:'smooth',block:'center'}); if(date) setTimeout(function(){ try{date.focus();}catch(e){} },600); }
  }catch(e){}
})();
</script>
<script src="pwa.js"></script>
</body>

</html>