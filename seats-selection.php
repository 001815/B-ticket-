<?php
require_once __DIR__ . "/session.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "passenger") {
    $return = urlencode("seats-selection.php" . (isset($_GET["trip_id"]) ? "?trip_id=" . urlencode($_GET["trip_id"]) : ""));
    header("Location: login.php?redirect=$return");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Select Seats | B-TICKET</title>

    <link href="vendor/css/bootstrap.min.css" rel="stylesheet">
    <link href="vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">

    <style>
        body {
            background: #f4f7fb;
        }

        .booking-card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, .08);
            padding: 25px;
        }

        .seat-map {
            display: grid;
            grid-template-columns: repeat(4, 60px);
            gap: 12px;
            justify-content: center;
        }

        .seat {
            width: 55px;
            height: 55px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-weight: bold;
            transition: .3s;
            border: 2px solid #ddd;
        }

        .seat:hover {
            transform: scale(1.08);
        }

        .available {
            background: #fff;
            color: #198754;
            border-color: #198754;
        }

        .selected {
            background: #0d6efd;
            color: #fff;
            border-color: #0d6efd;
        }

        .booked {
            background: #dc3545;
            color: #fff;
            cursor: not-allowed;
            border-color: #dc3545;
        }

        .driver {
            width: 280px;
            margin: auto;
            background: #343a40;
            color: #fff;
            text-align: center;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 30px;
        }

        .legend {
            display: flex;
            justify-content: center;
            gap: 25px;
            margin: 20px 0;
        }

        .legend div {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .legend span {
            width: 20px;
            height: 20px;
            border-radius: 5px;
            display: inline-block;
        }

        .summary {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
        }
    </style>

<link rel="manifest" href="manifest.json">
<meta name="theme-color" content="#0a2c66">
<link rel="icon" type="image/png" href="assets/icons/icon-192.png">
<link rel="apple-touch-icon" href="assets/icons/icon-192.png">
</head>

<body>
<?php include __DIR__ . "/account-bar.php"; ?>

    <div class="container py-5">

        <div class="row">

            <div class="col-lg-8">

                <div class="booking-card">

                    <h3 class="mb-4">

                        <i class="fa fa-chair text-primary"></i>

                        Select Your Seats

                    </h3>

                    <div class="legend">

                        <div>

                            <span style="background:#fff;border:2px solid #198754;"></span>

                            Available

                        </div>

                        <div>

                            <span style="background:#0d6efd;"></span>

                            Selected

                        </div>

                        <div>

                            <span style="background:#dc3545;"></span>

                            Booked

                        </div>

                    </div>

                    <div id="seatMap" class="seat-map">

                    </div>

                </div>

            </div>

            <div class="col-lg-4">

                <div class="summary">

                    <h5 class="mb-3">

                        Booking Summary

                    </h5>

                    <p>

                        <b>Route:</b>

                        <span id="tripRoute">Loading...</span>

                    </p>

                    <p>

                        <b>Departure:</b>

                        <span id="tripDate">Loading...</span>

                    </p>

                    <p>

                        <b>Selected Seats:</b>

                        <span id="selectedSeats">None</span>

                    </p>

                    <p>

                        <b>Total Price:</b>

                        <strong id="totalPrice">

                            XAF 0

                        </strong>

                    </p>

                    <hr>

                    <button class="btn btn-primary w-100" onclick="completePayment()">

                        <i class="fa fa-credit-card"></i>

                        Proceed to Payment

                    </button>

                </div>

            </div>

        </div>

    </div>

    <script src="jquery-3.7.1.min.js"></script>
    <script src="esc.js"></script>
    <script src="vendor/js/bootstrap.bundle.min.js"></script>
    <script>

        if (typeof API_URL === "undefined") { var API_URL = "api/"; }

        let selectedSeats = [];
        let seatPrice = 0;
        let tripId = new URLSearchParams(window.location.search).get("trip_id");

        // LOAD PAGE
        $(document).ready(function () {

            if (!tripId) {
                showLoadError("No trip was selected. Please go back and choose a trip.");
                return;
            }

            loadTrip();

            loadSeats();

        });

        // Show a clear message instead of leaving the page on "Loading..."
        function showLoadError(message) {
            $("#tripRoute, #tripDate").text("-");
            $("#seatMap").html(
                '<div class="alert alert-warning text-center" style="grid-column:1/-1;flex:1 1 100%;width:100%">' + esc(message) +
                '<div class="mt-2"><a class="btn btn-sm btn-primary" href="index.php">Search trips</a></div></div>'
            );
        }

        function handleLoadError(xhr) {
            if (xhr.status === 401) {
                window.location.href = "login.php?redirect=" +
                    encodeURIComponent("seats-selection.php?trip_id=" + tripId);
                return;
            }
            let msg = "We could not load this trip.";
            if (xhr.status === 404) msg = "This trip is no longer available. Please choose another trip.";
            else if (xhr.status >= 500) msg = "The server had a problem loading this trip. Please try again in a moment.";
            else if (xhr.status === 0) msg = "No connection. Please check your internet and try again.";
            showLoadError(msg);
        }

        // LOAD TRIP DETAILS
        function loadTrip() {

            $.ajax({

                url: API_URL + "get-trip-details.php",

                method: "GET",

                data: { trip_id: tripId },

                dataType: "json",

                success: function (trip) {

                    $("#tripRoute").text(
                        trip.from_city + " → " + trip.to_city
                    );

                    $("#tripDate").text(
                        trip.departure_time
                    );

                    seatPrice = parseInt(trip.fare);

                },

                error: handleLoadError

            });

        }

        // LOAD SEATS
        function loadSeats() {

            $.ajax({

                url: API_URL + "get-trip-seats.php",

                method: "GET",

                data: { trip_id: tripId },

                dataType: "json",

                success: function (seats) {

                    $("#seatMap").html("");

                    seats.forEach(function (seat) {

                        let cls = seat.booked == 1
                            ? "booked"
                            : "available";

                        $("#seatMap").append(

                            `<div
                        class="seat ${cls}"
                        data-seat="${seat.number}"
                        onclick="toggleSeat(this)"
                    >
                        ${seat.number}
                    </div>`

                        );

                    });

                },

                error: handleLoadError

            });

        }
        function toggleSeat(element) {

            if ($(element).hasClass("booked")) {
                return;
            }

            let seat = $(element).data("seat");

            if ($(element).hasClass("selected")) {

                $(element).removeClass("selected");
                $(element).addClass("available");

                selectedSeats = selectedSeats.filter(s => s != seat);

            } else {

                $(element).removeClass("available");
                $(element).addClass("selected");

                selectedSeats.push(seat);

            }

            updateSummary();

        }

        // UPDATE BOOKING SUMMARY
        function updateSummary() {

            if (selectedSeats.length === 0) {

                $("#selectedSeats").text("None");
                $("#totalPrice").text("XAF 0");

                return;

            }

            $("#selectedSeats").text(selectedSeats.join(", "));

            let total = seatPrice * selectedSeats.length;

            $("#totalPrice").text(
                "XAF " + total.toLocaleString()
            );

        }

        // PROCEED TO PAYMENT
        function completePayment() {

            if (selectedSeats.length === 0) {

                alert("Please select at least one seat.");

                return;

            }

            localStorage.setItem(
                "selectedSeats",
                JSON.stringify(selectedSeats)
            );

            localStorage.setItem(
                "tripId",
                tripId
            );

            window.location.href =
                "payment.php?trip_id=" + tripId;

        }

    </script>

<script src="errors.js?v=3"></script>
<script src="pwa.js"></script>
</body>

</html>