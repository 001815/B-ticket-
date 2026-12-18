<?php
require_once __DIR__ . "/bootstrap.php";

$userId = require_login();

if (($_SESSION["role"] ?? "") !== "passenger") {
    json_response([
        "success" => false,
        "message" => "Only passengers can make bookings."
    ], 403);
}

// This endpoint is intentionally restricted to the supervisor demo.
// It does not communicate with MTN, Orange, or a card processor.
if (($_POST["demo_payment"] ?? "") !== "1") {
    json_response([
        "success" => false,
        "message" => "Demo payment flag is missing."
    ], 400);
}

$tripId = (int) ($_POST["trip_id"] ?? 0);
$seats = json_decode($_POST["seats"] ?? "[]", true);
$fullName = clean_text($_POST["full_name"] ?? "", 120);
$phone = preg_replace('/[\s-]+/', "", clean_text($_POST["phone"] ?? "", 30));
$paymentMethod = strtolower(trim($_POST["payment_method"] ?? ""));

$allowedMethods = ["mtn", "orange", "card"];

if (
    $tripId <= 0 ||
    !is_array($seats) ||
    count($seats) === 0 ||
    count($seats) > 10 ||
    $fullName === "" ||
    $phone === "" ||
    !in_array($paymentMethod, $allowedMethods, true)
) {
    json_response([
        "success" => false,
        "message" => "Missing or invalid booking information."
    ], 400);
}

// Normalize and validate seat identifiers.
$normalizedSeats = [];

foreach ($seats as $seat) {
    if (!is_string($seat) && !is_numeric($seat)) {
        json_response([
            "success" => false,
            "message" => "Invalid seat selection."
        ], 400);
    }

    $seat = trim((string) $seat);

    if ($seat === "" || strlen($seat) > 20) {
        json_response([
            "success" => false,
            "message" => "Invalid seat selection."
        ], 400);
    }

    $normalizedSeats[] = $seat;
}

$normalizedSeats = array_values(array_unique($normalizedSeats));

if (count($normalizedSeats) !== count($seats)) {
    json_response([
        "success" => false,
        "message" => "Duplicate seats were selected."
    ], 400);
}

if (!preg_match('/^\+?[0-9]{8,15}$/', $phone)) {
    json_response([
        "success" => false,
        "message" => "Please enter a valid phone number."
    ], 400);
}

try {
    // Confirm that the trip is active and obtain its fare and agency.
    $tripStmt = $conn->prepare("
        SELECT trips.*, buses.total_seats
        FROM trips
        JOIN buses ON trips.bus_id = buses.id
        JOIN agencies ON trips.agency_id = agencies.id
        WHERE trips.id = ?
          AND trips.status = 'Active'
          AND buses.status = 'Active'
          AND agencies.status = 'Active'
          AND TIMESTAMP(trips.travel_date, trips.departure_time) > NOW()
        LIMIT 1
    ");
    $tripStmt->execute([$tripId]);
    $trip = $tripStmt->fetch(PDO::FETCH_ASSOC);

    if (!$trip) {
        json_response([
            "success" => false,
            "message" => "This trip is no longer available."
        ], 404);
    }

    // Seats must be real seats of this bus: S1 .. S<total_seats>
    $totalSeats = (int) $trip["total_seats"];
    foreach ($normalizedSeats as $seatNo) {
        if (!preg_match('/^S([1-9][0-9]{0,2})$/', $seatNo, $m) || (int) $m[1] > $totalSeats) {
            json_response([
                "success" => false,
                "message" => "Invalid seat selection."
            ], 400);
        }
    }

    $fare = (float) $trip["fare"];

    if ($fare <= 0) {
        json_response([
            "success" => false,
            "message" => "This trip has an invalid fare."
        ], 400);
    }

    $reference = generate_reference($conn);

    $conn->beginTransaction();

    // Optional promo code (checked inside the transaction so max_uses can't be exceeded).
    $promo = null;
    if (trim((string) ($_POST["promo_code"] ?? "")) !== "") {
        // Only loaded when a code is used, so normal bookings never depend on this file.
        require_once __DIR__ . "/promo-common.php";
        $promoCode = promo_clean_code($_POST["promo_code"]);
        if (!promo_tables_ready($conn)) {
            $conn->rollBack();
            json_response(["success" => false, "message" => "Promo codes are not available yet."], 400);
        }
        [$promo, $promoErr] = promo_lookup($conn, $promoCode, $trip, true);
        if (!$promo) {
            $conn->rollBack();
            json_response(["success" => false, "message" => $promoErr], 400);
        }
        $fare = promo_seat_price($fare, $promo);
    }
    $totalAmount = $fare * count($normalizedSeats);

    // Recheck selected seats while creating the booking.
    $placeholders = implode(",", array_fill(0, count($normalizedSeats), "?"));

    $checkStmt = $conn->prepare("
        SELECT seat_no
        FROM bookings
        WHERE trip_id = ?
          AND status != 'Cancelled'
          AND seat_no IN ($placeholders)
        FOR UPDATE
    ");

    $checkStmt->execute(array_merge([$tripId], $normalizedSeats));
    $occupiedSeats = $checkStmt->fetchAll(PDO::FETCH_COLUMN);

    if (count($occupiedSeats) > 0) {
        $conn->rollBack();

        json_response([
            "success" => false,
            "message" => "One or more selected seats are no longer available. Please select different seats."
        ], 409);
    }

    // Create confirmed bookings for the simulated supervisor demo payment.
    // This is NOT proof of a real-world payment.
    $bookingIds = [];

    $bookingStmt = $conn->prepare("
        INSERT INTO bookings
            (reference, user_id, agency_id, trip_id, seat_no,
             passenger_name, passenger_phone, amount, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Confirmed')
    ");

    foreach ($normalizedSeats as $seatNo) {
        $bookingStmt->execute([
            $reference . "-" . $seatNo,
            $userId,
            $trip["agency_id"],
            $tripId,
            $seatNo,
            $fullName,
            $phone,
            $fare
        ]);

        $bookingIds[] = (int) $conn->lastInsertId();
    }

    // One payment row covers the total for this demo transaction.
    // DEMO- prefix makes it clear this was simulated.
    $primaryBookingId = $bookingIds[0];
    $demoTransactionRef = "DEMO-" . $reference;

    $paymentStmt = $conn->prepare("
        INSERT INTO payments
            (booking_id, amount, method, status, transaction_ref, paid_at)
        VALUES (?, ?, ?, 'Paid', ?, NOW())
    ");

    $paymentStmt->execute([
        $primaryBookingId,
        $totalAmount,
        $paymentMethod,
        $demoTransactionRef
    ]);

    if ($promo) {
        $conn->prepare("UPDATE promo_codes SET used_count = used_count + 1 WHERE id = ?")->execute([$promo["id"]]);
    }

    if (function_exists("log_activity")) {
        log_activity(
            $conn,
            $trip["agency_id"],
            $userId,
            "DEMO payment completed for booking $reference (" .
            count($normalizedSeats) . " seat(s)); method: $paymentMethod." .
            ($promo ? " Promo " . $promo["code"] . " used." : "")
        );
    }

    $conn->commit();

    $response = [
        "success" => true,
        "message" => "Demo payment successful. Your booking is confirmed.",
        "booking_id" => $primaryBookingId,
        "reference" => $reference,
        "payment_reference" => $demoTransactionRef,
        "payment_method" => $paymentMethod,
        "demo" => true
    ];

    // Answer the customer first, then email the confirmation (if SMTP is set up).
    json_response_then($response, function () use ($conn, $userId, $trip, $reference, $normalizedSeats, $totalAmount, $primaryBookingId, $fullName) {
        $u = $conn->prepare("SELECT email FROM users WHERE id = ?");
        $u->execute([$userId]);
        $email = (string) $u->fetchColumn();
        if ($email === "") return;

        $a = $conn->prepare("SELECT name FROM agencies WHERE id = ?");
        $a->execute([$trip["agency_id"]]);

        $host = $_SERVER["HTTP_HOST"] ?? "";
        if (!preg_match('/^[A-Za-z0-9.\-]+(:\d+)?$/', $host)) return;
        $https = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off")
              || (($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https");
        $base = dirname(dirname($_SERVER["SCRIPT_NAME"]));
        $base = ($base === "/" || $base === "\\" || $base === ".") ? "" : $base;

        send_booking_confirmation_email([
            "to_email"       => $email,
            "to_name"        => $fullName,
            "reference"      => $reference,
            "agency"         => (string) $a->fetchColumn(),
            "from_city"      => $trip["from_city"],
            "to_city"        => $trip["to_city"],
            "travel_date"    => $trip["travel_date"],
            "departure_time" => substr((string) $trip["departure_time"], 0, 5),
            "seats"          => implode(", ", $normalizedSeats),
            "amount"         => $totalAmount,
            "ticket_url"     => ($https ? "https://" : "http://") . $host . $base . "/confirmation.php?booking=" . (int) $primaryBookingId,
        ]);
    });

} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log("[B-Ticket demo payment] " . $e->getMessage());

    if ($e->getCode() == "23000") {
        json_response([
            "success" => false,
            "message" => "One or more selected seats are no longer available."
        ], 409);
    }

    json_response([
        "success" => false,
        "message" => "The demo booking could not be processed. Please try again."
    ], 500);

} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log("[B-Ticket demo payment] " . $e->getMessage());

    json_response([
        "success" => false,
        "message" => "An unexpected error occurred while processing the demo booking."
    ], 500);
}
