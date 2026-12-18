<?php
require_once __DIR__ . "/session.php";
require_once __DIR__ . "/db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "agency") {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Manage Bookings</title>

    <link href="vendor/css/bootstrap.min.css" rel="stylesheet">
    <link href="vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link href="styles.css" rel="stylesheet">

    <style>

    .table-wrapper{
        background:#fff;
        border-radius:15px;
        padding:20px;
        box-shadow:0 4px 15px rgba(0,0,0,.08);
    }

    .stat-card{
        background:#fff;
        border-radius:15px;
        padding:20px;
        box-shadow:0 4px 15px rgba(0,0,0,.08);
        transition:.3s;
    }

    .stat-card:hover{
        transform:translateY(-5px);
    }

    .badge-confirmed{
        background:#198754;
    }

    .badge-pending{
        background:#ffc107;
        color:#000;
    }

    .badge-cancelled{
        background:#dc3545;
    }

    .loading{
        text-align:center;
        padding:20px;
        color:#888;
    }

    .table-actions .btn{
        margin-right:5px;
        font-size:12px;
    }

    </style>

    <link rel="stylesheet" href="mobile-nav.css">
    <script src="mobile-nav.js" defer></script>
</head>

<body>

<div class="wrapper">

<div class="sidebar">

<img src="mylogo.png"
     width="200"
     height="160"
     class="mb-3 rounded mx-3">

<div class="brand">
<i class="fa-solid fa-bus"></i>
AGENCY ADMIN
</div>

<a href="agency-admin-dashboard.php">
<i class="fa fa-gauge"></i>
Dashboard
</a>

<a href="manage-trips.php">
<i class="fa fa-route"></i>
Manage Trips
</a>

<a href="boarding.php">
    <i class="fa fa-clipboard-check"></i> Boarding
</a>

<a href="promotions.php">
    <i class="fa fa-tags"></i> Promos &amp; Waitlist
</a>

<a href="manage-buses.php">
<i class="fa fa-bus"></i>
Manage Buses
</a>

<a href="manage-bookings.php" class="active">
<i class="fa fa-ticket"></i>
Manage Bookings
</a>

<a href="agency-settings.php">
<i class="fa fa-gear"></i>
Settings
</a>

<a onclick="logout()">
<i class="fa fa-right-from-bracket"></i>
Logout
</a>

</div>

<div class="main-content">
<div class="topbar d-flex justify-content-between align-items-center">

    <h4>
        <i class="fa fa-ticket text-primary"></i>
        Manage Bookings
    </h4>

    <div class="d-flex">

        <input type="text"
               id="searchBooking"
               class="form-control form-control-sm me-2"
               placeholder="Search passenger, ticket or phone...">

        <select id="filterStatus"
                class="form-select form-select-sm me-2">

            <option value="">All Status</option>
            <option value="Confirmed">Confirmed</option>
            <option value="Pending">Pending</option>
            <option value="Cancelled">Cancelled</option>

        </select>

        <button class="btn btn-success btn-sm"
                onclick="exportBookings()">
            <i class="fa fa-file-excel"></i>
            Export
        </button>

    </div>

</div>


<!-- BOOKING STATISTICS -->

<div class="stats-grid mt-4">

    <div class="stat-card">

        <div class="d-flex justify-content-between">

            <div>

                <h6>Total Bookings</h6>

                <h2 id="totalBookings">0</h2>

            </div>

            <div class="stat-icon bg-primary">

                <i class="fa fa-ticket"></i>

            </div>

        </div>

    </div>


    <div class="stat-card">

        <div class="d-flex justify-content-between">

            <div>

                <h6>Confirmed</h6>

                <h2 id="confirmedBookings">0</h2>

            </div>

            <div class="stat-icon bg-success">

                <i class="fa fa-circle-check"></i>

            </div>

        </div>

    </div>


    <div class="stat-card">

        <div class="d-flex justify-content-between">

            <div>

                <h6>Pending</h6>

                <h2 id="pendingBookings">0</h2>

            </div>

            <div class="stat-icon bg-warning">

                <i class="fa fa-clock"></i>

            </div>

        </div>

    </div>


    <div class="stat-card">

        <div class="d-flex justify-content-between">

            <div>

                <h6>Revenue</h6>

                <h2 id="bookingRevenue">XAF 0</h2>

            </div>

            <div class="stat-icon bg-danger">

                <i class="fa fa-coins"></i>

            </div>

        </div>

    </div>

</div>

<!-- BOOKINGS TABLE -->

<div class="table-wrapper mt-4">

    <div class="table-responsive">

        <table class="table table-hover align-middle">

            <thead class="table-light">

                <tr>
                    <th>#</th>
                    <th>Ticket No</th>
                    <th>Passenger</th>
                    <th>Route</th>
                    <th>Seat</th>
                    <th>Travel Date</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>

            </thead>

            <tbody id="bookingsTable">

                <tr>
                    <td colspan="9" class="loading">Loading bookings...</td>
                </tr>

            </tbody>

        </table>

    </div>

</div>

</div>

</div>

<!-- VIEW TICKET MODAL -->

<div class="modal fade" id="viewTicketModal">

    <div class="modal-dialog">

        <div class="modal-content">

            <div class="modal-header bg-primary text-white">
                <h5>Booking Details</h5>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body" id="ticketDetails"></div>

            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button class="btn btn-primary" onclick="printTicket()">
                    <i class="fa fa-print"></i> Print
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

let bookings = [];
let currentTicket = null;

$(function(){
    loadBookingsFromServer();

    $("#searchBooking").on("keyup", filterBookings);
    $("#filterStatus").on("change", filterBookings);
});

function loadBookingsFromServer(){

    $.getJSON(API_URL + "get-bookings.php", function(data){

        bookings = data;
        updateBookingStats();
        filterBookings();

    }).fail(function(){

        $("#bookingsTable").html(`
            <tr>
                <td colspan="9" class="text-center text-danger">
                    Failed to load bookings.
                </td>
            </tr>
        `);

    });

}

function updateBookingStats(){

    let total = bookings.length;
    let confirmed = bookings.filter(b => b.status === "Confirmed").length;
    let pending = bookings.filter(b => b.status === "Pending").length;
    let revenue = bookings
        .filter(b => b.status !== "Cancelled")
        .reduce((sum, b) => sum + Number(b.amount), 0);

    $("#totalBookings").text(total);
    $("#confirmedBookings").text(confirmed);
    $("#pendingBookings").text(pending);
    $("#bookingRevenue").text("XAF " + revenue.toLocaleString());

}

function filterBookings(){

    let keyword = $("#searchBooking").val().toLowerCase();
    let status = $("#filterStatus").val();

    let filtered = bookings.filter(b => {

        let matchesKeyword =
            b.passenger_name.toLowerCase().includes(keyword) ||
            b.ticket_no.toLowerCase().includes(keyword) ||
            (b.phone || "").toLowerCase().includes(keyword);

        let matchesStatus = status === "" || b.status === status;

        return matchesKeyword && matchesStatus;

    });

    renderBookings(filtered);

}

function exportBookings(){

    let rows = [["Ticket No","Passenger","Phone","Route","Seat","Travel Date","Amount","Status"]];

    bookings.forEach(b => {
        rows.push([
            b.ticket_no, b.passenger_name, b.phone,
            `${esc(b.from_city)} to ${esc(b.to_city)}`, b.seat_number,
            b.travel_date, b.amount, b.status
        ]);
    });

    let csv = rows.map(r => r.map(v => `"${v}"`).join(",")).join("\n");
    let blob = new Blob([csv], { type: "text/csv" });
    let link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.download = "bookings.csv";
    link.click();

}

function renderBookings(list) {

    $("#bookingsTable").html("");

    if (list.length === 0) {

        $("#bookingsTable").html(`
            <tr>
                <td colspan="9" class="text-center text-muted">
                    No bookings found
                </td>
            </tr>
        `);
        return;
    }

    list.forEach((b, index) => {

        let badgeClass = "badge-confirmed";

        if (b.status === "Pending")
            badgeClass = "badge-pending";

        if (b.status === "Cancelled")
            badgeClass = "badge-cancelled";

        $("#bookingsTable").append(`
            <tr>
                <td>${index + 1}</td>
                <td>${esc(b.ticket_no)}</td>
                <td>${esc(b.passenger_name)}</td>
                <td>${esc(b.from_city)} → ${esc(b.to_city)}</td>
                <td>${esc(b.seat_number)}</td>
                <td>${b.travel_date}</td>
                <td>XAF ${Number(b.amount).toLocaleString()}</td>
                <td>
                    <span class="badge ${badgeClass}">
                        ${esc(b.status)}
                    </span>
                </td>
                <td class="table-actions">

                    <button class="btn btn-sm btn-info"
                        onclick="viewBooking(${b.id})">
                        <i class="fa fa-eye"></i>
                    </button>

                    ${b.status !== "Cancelled" ? `
                    <button class="btn btn-sm btn-danger"
                        onclick="cancelBooking(${b.id})">
                        <i class="fa fa-ban"></i>
                    </button>` : ""}

                </td>
            </tr>
        `);

    });
}

function viewBooking(id){

    let booking = bookings.find(x => x.id == id);

    if(!booking) return;

    currentTicket = booking;

    $("#ticketDetails").html(`
        <table class="table table-bordered">
            <tr>
                <th>Ticket No</th>
                <td>${esc(booking.ticket_no)}</td>
            </tr>

            <tr>
                <th>Passenger</th>
                <td>${esc(booking.passenger_name)}</td>
            </tr>

            <tr>
                <th>Phone</th>
                <td>${esc(booking.phone)}</td>
            </tr>

            <tr>
                <th>Route</th>
                <td>${esc(booking.from_city)} → ${esc(booking.to_city)}</td>
            </tr>

            <tr>
                <th>Travel Date</th>
                <td>${booking.travel_date}</td>
            </tr>

            <tr>
                <th>Seat</th>
                <td>${esc(booking.seat_number)}</td>
            </tr>

            <tr>
                <th>Amount</th>
                <td>XAF ${Number(booking.amount).toLocaleString()}</td>
            </tr>

            <tr>
                <th>Status</th>
                <td>${esc(booking.status)}</td>
            </tr>
        </table>
    `);

    $("#viewTicketModal").modal("show");
}
function printTicket() {

    let content = document.getElementById("ticketDetails").innerHTML;

    let win = window.open("", "", "width=800,height=700");

    win.document.write(`
        <html>
        <head>
            <title>B-Ticket</title>
            <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
        </head>
        <body class="p-4">
            <h3 class="text-center mb-4">B-Ticket Booking Receipt</h3>
            ${content}
        </body>
        </html>
    `);

    win.document.close();
    win.print();
}

function cancelBooking(id){

    let booking = bookings.find(x => x.id == id);

    if(!confirm("Cancel this booking?"))
        return;

    $.ajax({

        url: API_URL + "cancel-booking.php",

        method: "POST",

        data: {
            id: id
        },

        dataType: "json",

        success:function(res){

            alert(res.message);

            loadBookingsFromServer();

            addActivity(
                `Cancelled booking ${esc(booking.ticket_no)}`
            );

        },

        error:function(){

            alert("Unable to cancel booking.");

        }

    });

}

function addActivity(activity){

    $.ajax({

        url: API_URL + "add-activity.php",

        method: "POST",

        data:{
            text:activity,
            user_type:"agency"
        }

    });

}

function logout(){

    if(confirm("Logout now?")){

        window.location.href="logout.php";

    }

}
</script>

<script src="errors.js?v=3"></script>
</body>
</html>