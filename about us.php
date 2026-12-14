<?php
require_once "db.php";

$agencyCount = (int) $conn->query("SELECT COUNT(*) AS c FROM agencies WHERE status='Active'")->fetch()["c"];
$passengerCount = (int) $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='passenger'")->fetch()["c"];
$tripCount = (int) $conn->query("SELECT COUNT(*) AS c FROM bookings WHERE status != 'Cancelled'")->fetch()["c"];
$routeCount = (int) $conn->query("SELECT COUNT(DISTINCT CONCAT(from_city,'-',to_city)) AS c FROM trips")->fetch()["c"];
?>
<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>About Us | B-Ticket</title>
<meta name="description" content="B-Ticket connects passengers with trusted bus agencies across Cameroon — learn our story.">

<link href="vendor/css/bootstrap.min.css" rel="stylesheet">
<link href="vendor/fontawesome/css/all.min.css" rel="stylesheet">

<style>

body{
    font-family:Segoe UI,sans-serif;
    color:#333;
}

.about-hero{
    background:linear-gradient(135deg,#0a2c66 0%,#0d6efd 100%);
    color:#fff;
    padding:90px 0 130px;
    position:relative;
    overflow:hidden;
}

.about-hero::after{
    content:"";
    position:absolute;
    right:-60px;
    bottom:-60px;
    width:280px;
    height:280px;
    background:rgba(255,193,7,.12);
    border-radius:50%;
}

.about-hero h1{
    font-weight:800;
    font-size:42px;
}

.about-hero .lead{
    max-width:600px;
    opacity:.9;
}

.stats-strip{
    background:#fff;
    border-radius:20px;
    box-shadow:0 10px 35px rgba(0,0,0,.12);
    margin-top:-70px;
    position:relative;
    z-index:2;
    padding:35px 20px;
}

.stats-strip h2{
    font-weight:800;
    color:#0a2c66;
    margin-bottom:0;
}

.stats-strip small{
    color:#888;
    text-transform:uppercase;
    letter-spacing:.5px;
    font-size:12px;
}

.story-section{
    padding:90px 0 60px;
}

.story-section h2{
    font-weight:800;
    color:#0a2c66;
}

.timeline{
    position:relative;
    padding-left:30px;
    border-left:3px solid #dbe6ff;
}

.timeline-item{
    position:relative;
    padding-bottom:35px;
}

.timeline-item::before{
    content:"";
    position:absolute;
    left:-38px;
    top:4px;
    width:16px;
    height:16px;
    background:#0d6efd;
    border-radius:50%;
    border:3px solid #fff;
    box-shadow:0 0 0 3px #0d6efd;
}

.timeline-item h5{
    font-weight:700;
    color:#0a2c66;
}

.value-card{
    background:#fff;
    border-radius:16px;
    padding:30px;
    height:100%;
    box-shadow:0 4px 15px rgba(0,0,0,.06);
    transition:transform .2s;
}

.value-card:hover{
    transform:translateY(-4px);
}

.value-icon{
    width:55px;
    height:55px;
    border-radius:14px;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:22px;
    color:#fff;
    margin-bottom:18px;
}

.bg-blue{ background:#0d6efd; }
.bg-navy{ background:#0a2c66; }
.bg-yellow{ background:#ffc107; color:#212529 !important; }

.cta-band{
    background:#0a2c66;
    color:#fff;
    border-radius:20px;
    padding:50px;
    margin:60px 0;
}

</style>

</head>
<body>

<!-- HERO -->

<div class="about-hero">
    <div class="container">

        <a href="index.php" class="text-white text-decoration-none small">
            <i class="fa fa-arrow-left"></i> Back to Home
        </a>

        <h1 class="mt-3">Getting Cameroon moving, one seat at a time.</h1>

        <p class="lead">
            B-Ticket exists because booking a bus seat shouldn't mean showing up at a
            station and hoping for the best. We bring trusted transport agencies,
            real-time seat availability, and secure payment together in one place —
            so travelers can book with confidence, and agencies can reach more
            passengers.
        </p>

    </div>
</div>

<div class="container">

    <div class="stats-strip row text-center g-4">

        <div class="col-6 col-md-3">
            <h2><?php echo $agencyCount; ?>+</h2>
            <small>Partner Agencies</small>
        </div>

        <div class="col-6 col-md-3">
            <h2><?php echo number_format($passengerCount); ?>+</h2>
            <small>Registered Passengers</small>
        </div>

        <div class="col-6 col-md-3">
            <h2><?php echo number_format($tripCount); ?>+</h2>
            <small>Tickets Booked</small>
        </div>

        <div class="col-6 col-md-3">
            <h2><?php echo $routeCount; ?>+</h2>
            <small>Routes Covered</small>
        </div>

    </div>

</div>

<!-- STORY -->

<div class="container story-section">

    <div class="row align-items-center">

        <div class="col-lg-6">

            <h2 class="mb-4">Why we built B-Ticket</h2>

            <p>
                Intercity travel in Cameroon has always run on trusted local agencies —
                the problem was never the transport, it was the friction around it.
                Long queues, sold-out seats nobody could see coming, and no easy way to
                compare a route across agencies before showing up.
            </p>

            <p>
                B-Ticket doesn't replace the agencies that already move thousands of
                passengers every day — it gives them a digital storefront, and gives
                travelers a single place to search, compare, and book across all of
                them. Every ticket is tied to a real seat on a real bus, confirmed
                the moment payment goes through.
            </p>

        </div>

        <div class="col-lg-6">

            <div class="timeline mt-4 mt-lg-0">

                <div class="timeline-item">
                    <h5>Search</h5>
                    <p class="text-muted mb-0">Pick your route and travel date — every active agency's trips show up side by side.</p>
                </div>

                <div class="timeline-item">
                    <h5>Book & Pay</h5>
                    <p class="text-muted mb-0">Choose your seat, pay by mobile money or card, and get an instant confirmation.</p>
                </div>

                <div class="timeline-item">
                    <h5>Travel</h5>
                    <p class="text-muted mb-0">Show your QR ticket at boarding — no printing, no paperwork, no guesswork.</p>
                </div>

            </div>

        </div>

    </div>

</div>

<!-- VALUES -->

<div class="container py-4">

    <h2 class="text-center mb-5" style="color:#0a2c66;font-weight:800;">What we stand for</h2>

    <div class="row g-4">

        <div class="col-md-4">
            <div class="value-card">
                <div class="value-icon bg-blue"><i class="fa fa-shield-halved"></i></div>
                <h5 class="fw-bold">Trust First</h5>
                <p class="text-muted mb-0">
                    We only list active, verified agencies — and every booking is backed
                    by a real ticket reference you can verify at any time.
                </p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="value-card">
                <div class="value-icon bg-navy"><i class="fa fa-bolt"></i></div>
                <h5 class="fw-bold">No Friction</h5>
                <p class="text-muted mb-0">
                    From search to seat selection to payment, booking a trip should take
                    minutes, not a trip to the station.
                </p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="value-card">
                <div class="value-icon bg-yellow"><i class="fa fa-handshake"></i></div>
                <h5 class="fw-bold">Agencies Grow With Us</h5>
                <p class="text-muted mb-0">
                    Every agency on B-Ticket gets its own dashboard to manage buses,
                    trips, and bookings — no extra staff required.
                </p>
            </div>
        </div>

    </div>

    <div class="cta-band text-center">
        <h3 class="fw-bold mb-2">Ready to book your next trip?</h3>
        <p class="mb-4 opacity-75">Compare routes across agencies and book in minutes.</p>
        <a href="index.php#search" class="btn btn-lg" style="background:#ffc107;color:#212529;font-weight:600;">
            Find a Trip <i class="fa fa-arrow-right ms-1"></i>
        </a>
    </div>

</div>
 <script src="lang.js"></script>
</body>
</html>