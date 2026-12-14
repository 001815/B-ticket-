<?php
require_once __DIR__ . "/session.php";
require_once __DIR__ . "/db.php";

$from = trim($_GET["from"] ?? "");
$to = trim($_GET["to"] ?? "");
$travelDate = trim($_GET["travel_date"] ?? "");
$passengers = (int) ($_GET["passengers"] ?? 1);

$trips = [];

if ($from && $to && $travelDate) {
    $stmt = $conn->prepare("
        SELECT
            trips.*,
            buses.plate_number, buses.bus_type, buses.total_seats,
            agencies.name AS agency_name, agencies.logo AS agency_logo,
            (SELECT COUNT(*) FROM bookings WHERE bookings.trip_id = trips.id AND bookings.status != 'Cancelled') AS booked
        FROM trips
        JOIN buses ON trips.bus_id = buses.id
        JOIN agencies ON trips.agency_id = agencies.id
        WHERE trips.from_city = ? AND trips.to_city = ? AND trips.travel_date = ? AND trips.status = 'Active'
          AND buses.status = 'Active' AND agencies.status = 'Active'
          AND TIMESTAMP(trips.travel_date, trips.departure_time) > NOW()
        ORDER BY trips.departure_time ASC
    ");
    $stmt->execute([$from, $to, $travelDate]);
    $trips = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Search Results | B-Ticket</title>

<link href="vendor/css/bootstrap.min.css" rel="stylesheet">
<link href="vendor/fontawesome/css/all.min.css" rel="stylesheet">
<link href="style.css" rel="stylesheet">

<style>

body{ background:#f4f7fb; }

.trip-card{
    background:#fff;
    border-radius:16px;
    box-shadow:0 4px 15px rgba(0,0,0,.08);
    padding:22px;
    margin-bottom:18px;
}

.trip-route{
    font-size:20px;
    font-weight:700;
    color:#0a2c66;
}

.trip-fare{
    font-size:22px;
    font-weight:700;
    color:#0d6efd;
}

.search-summary{
    background:#0a2c66;
    color:#fff;
    padding:25px 0;
}

</style>

</head>
<body>

<div class="search-summary">
    <div class="container d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h4 class="mb-0"><?php echo htmlspecialchars($from); ?> &rarr; <?php echo htmlspecialchars($to); ?></h4>
            <small><?php echo htmlspecialchars($travelDate); ?> &bull; <?php echo $passengers; ?> passenger(s)</small>
        </div>
        <a href="index.php" class="btn btn-outline-light">
            <i class="fa fa-arrow-left"></i> New Search
        </a>
    </div>
</div>

<div class="container py-5">

<?php if (!$from || !$to || !$travelDate): ?>

    <div class="alert alert-warning text-center">
        Please provide a departure city, destination, and travel date to search for trips.
    </div>

<?php elseif (count($trips) === 0): ?>

    <div class="alert alert-light border text-center p-5">
        <i class="fa fa-bus fa-3x text-secondary mb-3"></i>
        <h5>No trips found for this route on this date.</h5>
        <p class="text-muted mb-0">Try a different date or route.</p>
    </div>

<?php else: ?>

    <?php foreach ($trips as $t):
        $available = (int) $t["total_seats"] - (int) $t["booked"];
    ?>

    <div class="trip-card">
        <div class="row align-items-center">

            <div class="col-md-3">
                <img src="<?php echo $t["agency_logo"] ? "uploads/" . htmlspecialchars($t["agency_logo"]) : "assets/images/default-agency.svg"; ?>"
                     onerror="this.onerror=null;this.src='assets/images/default-agency.svg';"
                     alt="<?php echo htmlspecialchars($t["agency_name"]); ?>"
                     style="width:60px;height:60px;object-fit:cover;border-radius:10px;">
                <div class="fw-bold mt-2"><?php echo htmlspecialchars($t["agency_name"]); ?></div>
            </div>

            <div class="col-md-4">
                <div class="trip-route"><?php echo htmlspecialchars($from); ?> &rarr; <?php echo htmlspecialchars($to); ?></div>
                <small class="text-muted">
                    Departs <?php echo htmlspecialchars($t["departure_time"]); ?>
                    &bull; <?php echo htmlspecialchars($t["bus_type"]); ?>
                    (<?php echo htmlspecialchars($t["plate_number"]); ?>)
                </small>
            </div>

            <div class="col-md-2 text-center">
                <?php if ($available >= $passengers): ?>
                    <span class="badge bg-success"><?php echo $available; ?> seats left</span>
                <?php elseif ($available > 0): ?>
                    <span class="badge bg-warning text-dark"><?php echo $available; ?> seats left</span>
                <?php else: ?>
                    <span class="badge bg-danger">Fully booked</span>
                <?php endif; ?>
            </div>

            <div class="col-md-2 text-center">
                <div class="trip-fare">XAF <?php echo number_format($t["fare"]); ?></div>
                <small class="text-muted">per seat</small>
            </div>

            <div class="col-md-1 text-center">
                <?php if ($available > 0): ?>
                    <a href="seats-selection.php?trip_id=<?php echo (int) $t["id"]; ?>" class="btn btn-primary btn-sm w-100">
                        Book
                    </a>
                <?php else: ?>
                    <button class="btn btn-secondary btn-sm w-100" disabled>Book</button>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <?php endforeach; ?>

<?php endif; ?>

</div>
<script src="jquery-3.7.1.min.js"></script>
<script src="script.js"></script>
</body>
</html>
