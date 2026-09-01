<?php
session_start();

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "passenger") {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>B-TICKET | Secure Payment</title>

    <link href="vendor/css/bootstrap.min.css" rel="stylesheet">
    <link href="vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">

    <style>
        body {
            background: #f5f7fb;
        }

        .payment-card {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 12px 35px rgba(0, 0, 0, .08);
            overflow: hidden;
        }

        .payment-header {
            background: linear-gradient(135deg, #0d6efd, #4f46e5);
            color: #fff;
            padding: 25px;
        }

        .payment-method {
            border: 2px solid #dee2e6;
            border-radius: 15px;
            padding: 15px;
            cursor: pointer;
            transition: .3s;
        }

        .payment-method:hover {
            border-color: #0d6efd;
        }

        .payment-method.active {
            border-color: #0d6efd;
            background: #eef5ff;
        }

        .summary {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
        }

        .summary p {
            margin-bottom: 10px;
        }
    </style>

</head>

<body>

    <div class="container py-5">

        <div class="row justify-content-center">

            <div class="col-lg-10">

                <div class="payment-card">

                    <div class="payment-header">

                        <h3>

                            <i class="fa fa-credit-card"></i>

                            Complete Your Payment

                        </h3>

                        <p class="mb-0">

                            Secure payment for your booking

                        </p>

                    </div>

                    <div class="row p-4">

                        <div class="col-md-7">

                            <h5 class="mb-3">

                                Passenger Information

                            </h5>

                            <form id="paymentForm">

                                <div class="mb-3">

                                    <label class="form-label">

                                        Full Name

                                    </label>

                                    <input type="text" name="full_name" class="form-control" required>

                                </div>

                                <div class="mb-3">

                                    <label class="form-label">

                                        Phone Number

                                    </label>

                                    <input type="tel" name="phone" class="form-control" required>

                                </div>

                                <h5 class="mt-4 mb-3">

                                    Payment Method

                                </h5>

                                <div class="payment-method active mb-3" onclick="selectPayment('mtn',this)">

                                    <input type="radio" name="payment_method" value="mtn" checked>

                                 <img src="mtn.jpeg" width="70" class="rounded">

                                    MTN Mobile Money

                                </div>

                                <div class="payment-method mb-3" onclick="selectPayment('orange',this)">

                                    <input type="radio" name="payment_method" value="orange">

                                    <img src="orange.png" width="70" class="rounded">

                                    Orange Money

                                </div>

                                <div class="payment-method" onclick="selectPayment('card',this)">

                                    <input type="radio" name="payment_method" value="card">

                                    <i class="fa fa-credit-card text-primary ms-2"></i>

                                    Bank Card

                                </div>

                            </form>

                        </div>

                        <div class="col-md-5">

                            <div class="summary">

                                <h5>

                                    Booking Summary

                                </h5>

                                <hr>

                                <p>

                                    <strong>Route:</strong>

                                    <span id="route">Loading...</span>

                                </p>

                                <p>

                                    <strong>Departure:</strong>

                                    <span id="departure">Loading...</span>

                                </p>

                                <p>

                                    <strong>Seats:</strong>

                                    <span id="seats">Loading...</span>

                                </p>

                                <p>

                                    <strong>Total:</strong>

                                    <span class="text-primary fw-bold" id="amount">

                                        XAF 0

                                    </span>

                                </p>

                                <hr>

                                <button class="btn btn-success w-100" onclick="makePayment()">

                                    <i class="fa fa-lock"></i>

                                    Pay Now

                                </button>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <script src="jquery-3.7.1.min.js"></script>
    <script src="vendor/js/bootstrap.bundle.min.js"></script>

    <script>

        if (typeof API_URL === "undefined") { var API_URL = "api/"; }

        let paymentMethod = "mtn";

        let tripId = new URLSearchParams(window.location.search).get("trip_id");

        let selectedSeats = JSON.parse(localStorage.getItem("selectedSeats")) || [];

        // LOAD BOOKING SUMMARY
        $(document).ready(function () {

            loadSummary();

        });

        function loadSummary() {

            $.ajax({

                url: API_URL + "get-trip-details.php",

                method: "GET",

                data: {
                    trip_id: tripId
                },

                dataType: "json",

                success: function (trip) {

                    $("#route").text(
                        trip.from_city + " → " + trip.to_city
                    );

                    $("#departure").text(
                        trip.departure_time
                    );

                    $("#seats").text(
                        selectedSeats.join(", ")
                    );

                    let total =
                        parseInt(trip.fare) *
                        selectedSeats.length;

                    $("#amount").text(
                        "XAF " + total.toLocaleString()
                    );

                }

            });

        }

        // SELECT PAYMENT METHOD
        function selectPayment(method, element) {

            paymentMethod = method;

            $(".payment-method").removeClass("active");

            $(element).addClass("active");

            $(element)
                .find("input[type=radio]")
                .prop("checked", true);

        }

        // COMPLETE PAYMENT
        function makePayment() {

            let form = $("#paymentForm")[0];

            if (!form.checkValidity()) {

                form.reportValidity();

                return;

            }

            $.ajax({

                url: API_URL + "process-payment.php",

                method: "POST",

                dataType: "json",

                data: {

                    trip_id: tripId,

                    seats: JSON.stringify(selectedSeats),

                    full_name: $("input[name='full_name']").val(),

                    phone: $("input[name='phone']").val(),

                    payment_method: paymentMethod

                },

                success: function (res) {

                    alert(res.message);

                    if (res.success) {

                        localStorage.removeItem("selectedSeats");

                        window.location.href =
                            "confirmation.php?booking=" +
                            res.booking_id;

                    }

                },

                error: function () {

                    alert("Payment failed. Please try again.");

                }

            });

        }

    </script>

</body>

</html>