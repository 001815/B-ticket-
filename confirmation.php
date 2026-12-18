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

<title>B-TICKET | Booking Confirmation</title>

<link href="vendor/css/bootstrap.min.css" rel="stylesheet">
<link href="vendor/fontawesome/css/all.min.css" rel="stylesheet">
<link href="style.css" rel="stylesheet">

<style>

body{
    background:#f4f7fb;
}

.ticket-card{
    max-width:850px;
    margin:auto;
    background:#fff;
    border-radius:20px;
    overflow:hidden;
    box-shadow:0 10px 35px rgba(0,0,0,.12);
}

.ticket-header{
    background:linear-gradient(135deg,#0d6efd,#198754);
    color:#fff;
    padding:30px;
    text-align:center;
}

.ticket-header h2{
    margin-top:10px;
    font-weight:700;
}

.ticket-body{
    padding:30px;
}

.info-box{
    border:1px solid #e9ecef;
    border-radius:12px;
    padding:15px;
    margin-bottom:15px;
}

.info-title{
    color:#6c757d;
    font-size:13px;
}

.info-value{
    font-size:17px;
    font-weight:600;
    color:#212529;
}

.qr-box{
    text-align:center;
    padding:20px;
}

.qr-box img{
    width:170px;
    height:170px;
}

.action-buttons .btn{
    margin-bottom:10px;
    border-radius:10px;
}

.success-icon{
    width:90px;
    height:90px;
    border-radius:50%;
    background:#198754;
    color:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:40px;
    margin:-45px auto 20px;
    border:6px solid #fff;
}

@media print {

    body{
        background:#fff !important;
    }

    .action-buttons{
        display:none !important;
    }

    .ticket-card{
        box-shadow:none !important;
        border:1px solid #ccc;
    }

    .container{
        padding:0 !important;
    }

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

<div class="ticket-card">

<div class="ticket-header">

<i class="fa fa-bus fa-3x"></i>

<h2>B-TICKET</h2>

<p class="mb-0">
Electronic Boarding Ticket
</p>

</div>

<div class="ticket-body">

<div class="success-icon">
<i class="fa fa-check"></i>
</div>

<div class="text-center mb-4">

<h3 class="text-success">

Booking Confirmed

</h3>

<p class="text-muted">

Your payment was successful.
Present this ticket before boarding.

</p>

</div>

<div class="row">

<div class="col-md-6">

<div class="info-box">

<div class="info-title">
Agency
</div>

<div class="info-value" id="agencyName">
Loading...
</div>

</div>

<div class="info-box">

<div class="info-title">
Passenger
</div>

<div class="info-value" id="passengerName">
Loading...
</div>

</div>

<div class="info-box">

<div class="info-title">
Phone Number
</div>

<div class="info-value" id="phoneNumber">
Loading...
</div>

</div>

<div class="info-box">

<div class="info-title">
Ticket Number
</div>

<div class="info-value" id="ticketNumber">
Loading...
</div>

</div>

</div>

<div class="col-md-6">
<div class="info-box">

<div class="info-title">
Route
</div>

<div class="info-value" id="route">
Loading...
</div>

</div>

<div class="info-box">

<div class="info-title">
Departure Date & Time
</div>

<div class="info-value" id="departureTime">
Loading...
</div>

</div>

<div class="info-box">

<div class="info-title">
Seat(s)
</div>

<div class="info-value" id="seatNumbers">
Loading...
</div>

</div>

<div class="info-box">

<div class="info-title">
Payment Method
</div>

<div class="info-value" id="paymentMethod">
Loading...
</div>

</div>

<div class="info-box">

<div class="info-title">
Amount Paid
</div>

<div class="info-value text-success" id="amountPaid">
XAF 0
</div>

</div>

</div>

</div>

<hr class="my-4">

<div class="row">

<div class="col-lg-4">

<div class="qr-box">

<img
id="qrCode"
src=""
alt="QR Code">

<p class="small text-muted mt-3">

Scan this QR code during boarding.

</p>

</div>

</div>

<div class="col-lg-8">

<div class="info-box">

<div class="info-title">
Booking Status
</div>

<div class="info-value">

<span
id="bookingStatus"
class="badge bg-success">

Confirmed

</span>

</div>

</div>

<div class="info-box">

<div class="info-title">
Important Information
</div>

<ul class="mb-0">

<li>Please arrive at least <strong>30 minutes</strong> before departure.</li>

<li>Present this ticket together with a valid ID.</li>

<li>Your QR Code will be scanned before boarding.</li>

<li>Keep this ticket until the journey is completed.</li>

</ul>

</div>

<div class="row action-buttons mt-4">

<div class="col-md-4">

<button
class="btn btn-primary w-100"
onclick="window.print()">

<i class="fa fa-print"></i>

Print

</button>

</div>

<div class="col-md-4">

<button
class="btn btn-success w-100"
onclick="downloadTicket()">

<i class="fa fa-download"></i>

Download PDF

</button>

</div>

<div class="col-md-4">

<a
href="index.php"
class="btn btn-secondary w-100">

<i class="fa fa-home"></i>

Home

</a>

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

const bookingId =
new URLSearchParams(window.location.search).get("booking");

$(document).ready(function(){

    loadTicket();

});
function loadTicket(){

    if(!bookingId){

        alert("Invalid booking.");

        window.location.href="index.php";

        return;

    }

    $.ajax({

        url: API_URL + "get-ticket.php",

        method:"GET",

        data:{ booking_id: bookingId },

        dataType:"json",

        success:function(ticket){

            $("#agencyName").text(ticket.agency);

            $("#passengerName").text(ticket.passenger);

            $("#phoneNumber").text(ticket.phone);

            $("#ticketNumber").text(ticket.ticket_no);

            $("#route").text(
                ticket.from_city + " → " + ticket.to_city
            );

            $("#departureTime").text(
                ticket.departure_time
            );

            $("#seatNumbers").text(ticket.seats);

            const methodNames = { mtn: "MTN Mobile Money", orange: "Orange Money", card: "Bank Card" };
            $("#paymentMethod").text(methodNames[String(ticket.payment_method).toLowerCase()] || ticket.payment_method);

            $("#amountPaid").text(
                "XAF " +
                parseInt(ticket.amount)
                .toLocaleString()
            );

            $("#bookingStatus")
                .removeClass("bg-success bg-warning bg-danger")
                .addClass(
                    ticket.status=="Confirmed"
                    ? "bg-success"
                    : ticket.status=="Pending"
                    ? "bg-warning"
                    : "bg-danger"
                )
                .text(ticket.status);

            // Generate QR Code — encodes a link to the public verification page
            let verifyUrl =
                window.location.origin +
                window.location.pathname.replace("confirmation.php", "verify-ticket.php") +
                "?ref=" + encodeURIComponent(ticket.ticket_no);

            $("#qrCode").attr(
                "src",
                "https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=" +
                encodeURIComponent(verifyUrl)
            );

            // Optional: record activity
            $.post(
                API_URL + "add-activity.php",
                {
                    text:"Ticket viewed (" + ticket.ticket_no + ")",
                    user_type:"passenger"
                }
            );

        },

        error:function(){

            alert("Unable to load ticket.");

            window.location.href="index.php";

        }

    });

}

// DOWNLOAD PDF
function downloadTicket(){

    window.print();

}

</script>

<script src="errors.js?v=3"></script>
<script src="pwa.js"></script>
</body>

</html>