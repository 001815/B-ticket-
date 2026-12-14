<?php
require_once __DIR__ . "/db.php";

$ref = strtoupper(trim($_GET["ref"] ?? ""));

// Only accept a real ticket reference (TG-XXXXXX or TG-XXXXXX-S<n>).
// Anything else (including % or _ wildcards or short prefixes) matches nothing,
// so this public page can't be used to enumerate other people's bookings.
$validRef = (bool) preg_match('/^TG-[A-Z0-9]{6}(-S[0-9]{1,3})?$/', $ref);

/** Show "Jean D." instead of the full passenger name on this public page. */
function mask_name(string $name): string {
    $parts = preg_split('/\s+/', trim($name));
    $first = $parts[0] ?? "";
    $last  = count($parts) > 1 ? mb_substr(end($parts), 0, 1) . "." : "";
    return trim($first . " " . $last);
}

$bookings = [];
$found = false;

if ($validRef) {
    $stmt = $conn->prepare("
        SELECT
            bookings.reference, bookings.seat_no, bookings.passenger_name, bookings.status, bookings.amount,
            trips.from_city, trips.to_city, trips.travel_date, trips.departure_time,
            agencies.name AS agency_name
        FROM bookings
        JOIN trips ON bookings.trip_id = trips.id
        JOIN agencies ON bookings.agency_id = agencies.id
        WHERE bookings.reference = ? OR bookings.reference LIKE ?
        ORDER BY bookings.seat_no ASC
    ");
    $stmt->execute([$ref, $ref . "-%"]);
    $bookings = $stmt->fetchAll();
    $found = count($bookings) > 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Ticket Verification | B-Ticket</title>

<link href="vendor/css/bootstrap.min.css" rel="stylesheet">
<link href="vendor/fontawesome/css/all.min.css" rel="stylesheet">

<style>

body{
    background:#f4f7fb;
    font-family:Segoe UI,sans-serif;
    display:flex;
    align-items:center;
    justify-content:center;
    min-height:100vh;
    margin:0;
    padding:20px;
}

.verify-card{
    background:#fff;
    border-radius:18px;
    box-shadow:0 8px 25px rgba(0,0,0,.1);
    padding:35px;
    max-width:480px;
    width:100%;
}

.status-banner{
    text-align:center;
    padding:20px;
    border-radius:14px;
    margin-bottom:25px;
}

.status-valid{ background:#d1e7dd; color:#0f5132; }
.status-cancelled{ background:#f8d7da; color:#842029; }
.status-pending{ background:#fff3cd; color:#664d03; }
.status-invalid{ background:#e2e3e5; color:#41464b; }

.seat-row{
    display:flex;
    justify-content:space-between;
    padding:10px 0;
    border-bottom:1px solid #eee;
}

.seat-row:last-child{ border-bottom:none; }

</style>

</head>
<body>

<div class="verify-card">

<div class="text-center mb-4">
    <i class="fa fa-bus fa-2x text-primary"></i>
    <h5 class="mt-2 mb-0">B-TICKET Verification</h5>
</div>

<?php if (!$ref): ?>

    <div class="status-banner status-invalid">
        <i class="fa fa-question-circle fa-2x mb-2"></i>
        <h5>No Ticket Reference Provided</h5>
        <p class="mb-0 small">Scan a valid B-Ticket QR code to verify a booking.</p>
    </div>

<?php elseif (!$found): ?>

    <div class="status-banner status-invalid">
        <i class="fa fa-times-circle fa-2x mb-2"></i>
        <h5>Ticket Not Found</h5>
        <p class="mb-0 small">No booking matches reference <strong><?php echo htmlspecialchars($ref); ?></strong>.</p>
    </div>

<?php else:
    $status = $bookings[0]["status"];
    $bannerClass = $status === "Confirmed" ? "status-valid" : ($status === "Cancelled" ? "status-cancelled" : "status-pending");
    $icon = $status === "Confirmed" ? "fa-check-circle" : ($status === "Cancelled" ? "fa-times-circle" : "fa-clock");
?>

    <div class="status-banner <?php echo $bannerClass; ?>">
        <i class="fa <?php echo $icon; ?> fa-2x mb-2"></i>
        <h5><?php echo $status === "Confirmed" ? "Valid Ticket" : $status; ?></h5>
        <p class="mb-0 small"><?php echo htmlspecialchars($bookings[0]["reference"]); ?></p>
    </div>

    <div class="mb-3">
        <strong>Passenger:</strong> <?php echo htmlspecialchars(mask_name($bookings[0]["passenger_name"])); ?><br>
        <strong>Agency:</strong> <?php echo htmlspecialchars($bookings[0]["agency_name"]); ?><br>
        <strong>Route:</strong> <?php echo htmlspecialchars($bookings[0]["from_city"]); ?> &rarr; <?php echo htmlspecialchars($bookings[0]["to_city"]); ?><br>
        <strong>Travel Date:</strong> <?php echo htmlspecialchars($bookings[0]["travel_date"]); ?> at <?php echo htmlspecialchars($bookings[0]["departure_time"]); ?>
    </div>

    <div class="mb-2"><strong>Seat(s):</strong></div>

    <?php foreach ($bookings as $b): ?>
    <div class="seat-row">
        <span>Seat <?php echo htmlspecialchars($b["seat_no"]); ?></span>
        <span class="badge bg-<?php echo $b["status"] === "Confirmed" ? "success" : ($b["status"] === "Cancelled" ? "danger" : "warning"); ?>">
            <?php echo htmlspecialchars($b["status"]); ?>
        </span>
    </div>
    <?php endforeach; ?>

<?php endif; ?>

</div>

</body>
</html>
