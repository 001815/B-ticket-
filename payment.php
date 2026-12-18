<?php
require_once __DIR__ . "/session.php";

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
    <title>B-TICKET | Secure Payment Demo</title>

    <link href="vendor/css/bootstrap.min.css" rel="stylesheet">
    <link href="vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">

    <style>
        body { background: #f5f7fb; }
        .payment-card {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 12px 35px rgba(0,0,0,.08);
            overflow: hidden;
        }
        .payment-header {
            background: linear-gradient(135deg,#0d6efd,#4f46e5);
            color: #fff;
            padding: 25px;
        }
        .payment-method {
            border: 2px solid #dee2e6;
            border-radius: 15px;
            padding: 15px;
            cursor: pointer;
            transition: .2s;
        }
        .payment-method:hover { border-color: #0d6efd; }
        .payment-method.active {
            border-color: #0d6efd;
            background: #eef5ff;
        }
        .summary {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
        }
        .payment-panel {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 15px;
            padding: 18px;
        }
        .demo-warning {
            background: #fff3cd;
            border: 1px solid #ffecb5;
            color: #664d03;
            border-radius: 10px;
            padding: 12px;
        }
        .method-logo {
            width: 48px;
            height: 32px;
            object-fit: contain;
            margin-right: 10px;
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
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="payment-card">
                <div class="payment-header">
                    <h3><i class="fa fa-credit-card"></i> Complete Your Payment</h3>
                    <p class="mb-0">B-Ticket checkout demonstration</p>
                </div>

                <div class="p-4">
                    <div class="demo-warning mb-4">
                        <strong><i class="fa fa-info-circle"></i> Supervisor demo:</strong>
                        Payments on this page are simulated. No real money is transferred.
                        Use fictional test details only.
                    </div>

                    <div class="row g-4">
                        <div class="col-md-7">
                            <h5 class="mb-3">Passenger Information</h5>

                            <form id="paymentForm">
                                <div class="mb-3">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" name="full_name" class="form-control"
                                           maxlength="120" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Phone Number</label>
                                    <input type="tel" name="phone" class="form-control"
                                           placeholder="6XXXXXXXX" maxlength="20" required>
                                </div>

                                <h5 class="mt-4 mb-3">Choose Payment Method</h5>

                                <div class="payment-method active mb-3"
                                     onclick="selectPayment('mtn', this)">
                                    <input type="radio" name="payment_method" value="mtn" checked>
                                    <img src="mtn.jpeg" class="method-logo" alt="MTN">
                                    <strong>MTN Mobile Money</strong>
                                </div>

                                <div class="payment-method mb-3"
                                     onclick="selectPayment('orange', this)">
                                    <input type="radio" name="payment_method" value="orange">
                                    <img src="orange.png" class="method-logo" alt="Orange">
                                    <strong>Orange Money</strong>
                                </div>

                                <div class="payment-method mb-3"
                                     onclick="selectPayment('card', this)">
                                    <input type="radio" name="payment_method" value="card">
                                    <i class="fa fa-credit-card text-primary mx-2"></i>
                                    <strong>Bank Card</strong>
                                </div>

                                <div id="paymentDetails" class="payment-panel mt-3"></div>

                                <div id="paymentMessage" class="mt-3"></div>

                                <button type="submit" id="payButton"
                                        class="btn btn-success btn-lg w-100 mt-3">
                                    <i class="fa fa-lock"></i> Pay Now
                                </button>
                            </form>
                        </div>

                        <div class="col-md-5">
                            <div class="summary">
                                <h5>Booking Summary</h5>
                                <hr>
                                <p><strong>Route:</strong> <span id="route">Loading...</span></p>
                                <p><strong>Departure:</strong> <span id="departure">Loading...</span></p>
                                <p><strong>Seats:</strong> <span id="seats">Loading...</span></p>
                                <hr>
                                <div class="mb-3">
                                    <label class="form-label small mb-1"><i class="fa fa-tags"></i> Promo code</label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" id="promoInput" class="form-control text-uppercase" maxlength="30" placeholder="Enter code" autocomplete="off">
                                        <button type="button" class="btn btn-outline-primary" id="promoApply">Apply</button>
                                    </div>
                                    <div id="promoMsg" class="small mt-1"></div>
                                </div>
                                <p class="mb-1 small text-muted" id="wasRow" style="display:none">Original price: <s id="wasAmount"></s></p>
                                <p class="mb-0">
                                    <strong>Total:</strong>
                                    <span class="text-primary fw-bold" id="amount">XAF 0</span>
                                </p>
                            </div>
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
const API_URL = "api/";
let paymentMethod = "mtn";
const tripId = new URLSearchParams(window.location.search).get("trip_id");
let selectedSeats = [];

try {
    selectedSeats = JSON.parse(localStorage.getItem("selectedSeats")) || [];
} catch (e) {
    selectedSeats = [];
}

let tripFare = 0;
let totalAmount = 0;
let appliedPromo = "";

$(document).ready(function () {
    loadSummary();
    renderPaymentForm("mtn");
});

function loadSummary() {
    if (!tripId || selectedSeats.length === 0) {
        $("#route").text("Booking information missing");
        $("#departure").text("-");
        $("#seats").text("-");
        $("#paymentMessage").html(
            '<div class="alert alert-danger">Please select a trip and seats again.</div>'
        );
        $("#payButton").prop("disabled", true);
        return;
    }

    $.ajax({
        url: API_URL + "get-trip-details.php",
        method: "GET",
        data: { trip_id: tripId },
        dataType: "json",
        success: function (trip) {
            if (!trip || !trip.fare) {
                $("#paymentMessage").html(
                    '<div class="alert alert-danger">Could not load trip details.</div>'
                );
                $("#payButton").prop("disabled", true);
                return;
            }

            tripFare = Number(trip.fare);
            totalAmount = tripFare * selectedSeats.length;

            $("#route").text(trip.from_city + " → " + trip.to_city);
            $("#departure").text(
                (trip.travel_date || "") + " " + (trip.departure_time || "")
            );
            $("#seats").text(selectedSeats.join(", "));
            $("#amount").text("XAF " + totalAmount.toLocaleString());
        },
        error: function () {
            $("#paymentMessage").html(
                '<div class="alert alert-danger">Unable to load trip summary.</div>'
            );
            $("#payButton").prop("disabled", true);
        }
    });
}

function applyPromo() {
    const code = ($("#promoInput").val() || "").trim();
    if (!code) { $("#promoMsg").attr("class", "small mt-1 text-danger").text("Enter a promo code."); return; }
    if (!tripFare) return;
    $("#promoApply").prop("disabled", true);
    $.ajax({
        url: API_URL + "promo-check.php", method: "POST", dataType: "json",
        data: { trip_id: tripId, seats: selectedSeats.length, code: code },
        success: function (res) {
            if (res && res.valid) {
                appliedPromo = res.code;
                totalAmount = Number(res.total);
                $("#amount").text("XAF " + totalAmount.toLocaleString());
                $("#wasAmount").text("XAF " + (tripFare * selectedSeats.length).toLocaleString());
                $("#wasRow").show();
                $("#promoMsg").attr("class", "small mt-1 text-success")
                    .text(res.label + " - you save XAF " + Number(res.saved).toLocaleString());
            } else {
                appliedPromo = "";
                totalAmount = tripFare * selectedSeats.length;
                $("#amount").text("XAF " + totalAmount.toLocaleString());
                $("#wasRow").hide();
                $("#promoMsg").attr("class", "small mt-1 text-danger").text((res && res.message) || "Invalid promo code.");
            }
        },
        error: function () { $("#promoMsg").attr("class", "small mt-1 text-danger").text("Could not check the code. Try again."); },
        complete: function () { $("#promoApply").prop("disabled", false); }
    });
}
$(document).on("click", "#promoApply", applyPromo);
$(document).on("keydown", "#promoInput", function (e) { if (e.key === "Enter") { e.preventDefault(); applyPromo(); } });

function selectPayment(method, element) {
    paymentMethod = method;

    $(".payment-method").removeClass("active");
    $(element).addClass("active");
    $(element).find("input[type=radio]").prop("checked", true);

    renderPaymentForm(method);
}

function renderPaymentForm(method) {
    const panel = $("#paymentDetails");

    if (method === "mtn") {
        panel.html(`
            <h6><i class="fa fa-mobile-alt text-warning"></i> MTN Mobile Money</h6>
            <p class="small text-muted">
                Demo checkout: enter a fictional payer number. A simulated
                confirmation will be displayed after you submit.
            </p>
            <div class="mb-3">
                <label class="form-label">MTN MoMo Number</label>
                <input type="tel" id="walletPhone" class="form-control"
                       placeholder="6XXXXXXXX" maxlength="20" required>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="demoApprove" required>
                <label class="form-check-label" for="demoApprove">
                    Approve this simulated demo payment
                </label>
            </div>
        `);
    } else if (method === "orange") {
        panel.html(`
            <h6><i class="fa fa-mobile-alt text-warning"></i> Orange Money</h6>
            <p class="small text-muted">
                Demo checkout: enter a fictional payer number. No real Orange
                Money transaction will be initiated.
            </p>
            <div class="mb-3">
                <label class="form-label">Orange Money Number</label>
                <input type="tel" id="walletPhone" class="form-control"
                       placeholder="6XXXXXXXX" maxlength="20" required>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="demoApprove" required>
                <label class="form-check-label" for="demoApprove">
                    Approve this simulated demo payment
                </label>
            </div>
        `);
    } else {
        panel.html(`
            <h6><i class="fa fa-credit-card text-primary"></i> Bank Card Checkout</h6>
            <p class="small text-muted">
                Demo only. Use fictional card details; this form does not
                process real cards.
            </p>
            <div class="mb-3">
                <label class="form-label">Cardholder Name</label>
                <input type="text" id="cardName" class="form-control"
                       maxlength="100" placeholder="Demo Cardholder" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Card Number (demo)</label>
                <input type="text" id="cardNumber" class="form-control"
                       inputmode="numeric" autocomplete="off"
                       maxlength="19" placeholder="4242 4242 4242 4242" required>
                <small class="text-muted">Use the demo number shown above only.</small>
            </div>
            <div class="row">
                <div class="col-6 mb-3">
                    <label class="form-label">Expiry (MM/YY)</label>
                    <input type="text" id="cardExpiry" class="form-control"
                           inputmode="numeric" maxlength="5"
                           placeholder="12/30" required>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label">CVV (demo)</label>
                    <input type="password" id="cardCvv" class="form-control"
                           inputmode="numeric" maxlength="4"
                           autocomplete="off" placeholder="123" required>
                </div>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="demoApprove" required>
                <label class="form-check-label" for="demoApprove">
                    Approve this simulated demo payment
                </label>
            </div>
        `);
    }
}

function validateMethodForm() {
    const approval = document.getElementById("demoApprove");

    if (!approval || !approval.checked) {
        alert("Please approve the payment.");
        return false;
    }

    if (paymentMethod === "mtn" || paymentMethod === "orange") {
        const phone = ($("#walletPhone").val() || "").trim();
        if (!/^[0-9+\-\s]{8,20}$/.test(phone)) {
            alert("Enter a valid mobile money number.");
            return false;
        }
        return true;
    }

    const name = ($("#cardName").val() || "").trim();
    const number = ($("#cardNumber").val() || "").replace(/\s/g, "");
    const expiry = ($("#cardExpiry").val() || "").trim();
    const cvv = ($("#cardCvv").val() || "").trim();

    // Only allow this fictional demo card number.
    if (name.length < 2 || number !== "4242424242424242") {
        alert("For this demo, use the fictional test card number 4242 4242 4242 4242.");
        return false;
    }

    if (!/^(0[1-9]|1[0-2])\/\d{2}$/.test(expiry)) {
        alert("Enter expiry in MM/YY format, for example 12/30.");
        return false;
    }

    if (!/^\d{3,4}$/.test(cvv)) {
        alert("Enter a fictional 3- or 4-digit demo CVV.");
        return false;
    }

    return true;
}

$("#paymentForm").on("submit", function (event) {
    event.preventDefault();

    if (!this.checkValidity()) {
        this.reportValidity();
        return;
    }

    if (!validateMethodForm()) return;

    if (!tripId || selectedSeats.length === 0 || !tripFare) {
        alert("Booking summary is not ready. Please reload the page.");
        return;
    }

    $("#payButton").prop("disabled", true)
        .html('<i class="fa fa-spinner fa-spin"></i> Processing  payment...');

    $("#paymentMessage").html(
        '<div class="alert alert-info">Processing simulated payment...</div>'
    );

    // Do not send card number, expiry, or CVV to the PHP server.
    const payerPhone = paymentMethod === "card"
        ? ($("input[name='phone']").val() || "").trim()
        : ($("#walletPhone").val() || "").trim();

    $.ajax({
        url: API_URL + "process-payment.php",
        method: "POST",
        dataType: "json",
        data: {
            trip_id: tripId,
            seats: JSON.stringify(selectedSeats),
            full_name: $("input[name='full_name']").val().trim(),
            phone: payerPhone,
            payment_method: paymentMethod,
            promo_code: appliedPromo,
            demo_payment: "1"
        },
        success: function (res) {
            if (res && res.success) {
                $("#paymentMessage").html(
                    '<div class="alert alert-success">' +
                    '<strong>Demo payment successful!</strong><br>' +
                    'Your ticket is being prepared.</div>'
                );

                localStorage.removeItem("selectedSeats");

                setTimeout(function () {
                    window.location.href =
                        "confirmation.php?booking=" +
                        encodeURIComponent(res.booking_id);
                }, 900);
            } else {
                $("#paymentMessage").html(
                    '<div class="alert alert-danger">' +
                    (res.message || "Demo payment failed.") + '</div>'
                );
                $("#payButton").prop("disabled", false)
                    .html('<i class="fa fa-lock"></i> Pay Now');
            }
        },
        error: function (xhr) {
            let message = "Could not process the demo booking. Please try again.";
            if (xhr.responseJSON && xhr.responseJSON.message) {
                message = xhr.responseJSON.message;
            } else {
                message += " (code " + xhr.status + ")";
            }

            $("#paymentMessage").html(
                '<div class="alert alert-danger">' + message + '</div>'
            );
            $("#payButton").prop("disabled", false)
                .html('<i class="fa fa-lock"></i> Pay Now');
        }
    });
});
</script>
<script src="errors.js?v=3"></script>
<script src="pwa.js"></script>
</body>
</html>
