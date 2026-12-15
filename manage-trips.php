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
    <title>Manage Trips</title>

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

        .badge-active{
            background:#198754;
        }

        .badge-full{
            background:#dc3545;
        }

        .badge-cancelled{
            background:#6c757d;
        }

        .table-actions .btn{
            margin-right:5px;
            font-size:12px;
        }

        .loading{
            text-align:center;
            padding:20px;
            color:#888;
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

        <a href="agency-admin-dashboard.php">
            <i class="fa fa-gauge"></i>
            Dashboard
        </a>

        <a href="manage-trips.php" class="active">
            <i class="fa fa-route"></i>
            Manage Trips
        </a>

        <a href="manage-buses.php">
            <i class="fa fa-bus"></i>
            Manage Buses
        </a>

        <a href="manage-bookings.php">
            <i class="fa fa-ticket"></i>
            Bookings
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
        <i class="fa fa-route text-primary"></i>
        Manage Trips
    </h4>

    <div class="d-flex align-items-center">

        <input type="text"
               id="searchTrip"
               class="form-control form-control-sm me-2"
               placeholder="Search route...">

        <button class="btn btn-primary"
                data-bs-toggle="modal"
                data-bs-target="#addTripModal"
                onclick="loadBusesForSelect()">
            <i class="fa fa-plus"></i>
            Add Trip
        </button>

    </div>

</div>

<div class="recent-section mt-4">

    <div class="table-wrapper">

        <div id="loading" class="loading">
            Loading trips...
        </div>

        <table class="table table-hover"
               id="tripsTableWrap"
               style="display:none;">

            <thead>
                <tr>
                    <th>From</th>
                    <th>To</th>
                    <th>Bus</th>
                    <th>Date</th>
                    <th>Departure Time</th>
                    <th>Fare (XAF)</th>
                    <th>Seats</th>
                    <th>Status</th>
                    <th width="220">Actions</th>
                </tr>
            </thead>

            <tbody id="tripsTable"></tbody>

        </table>

    </div>

</div>
<!-- ADD TRIP MODAL -->
<div class="modal fade" id="addTripModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fa fa-plus-circle text-primary"></i>
                    Add New Trip
                </h5>
                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"></button>
            </div>

            <form id="addTripForm">

                <div class="modal-body">

                    <input type="text"
                           name="from_city"
                           class="form-control mb-3"
                           placeholder="Departure City"
                           required>

                    <input type="text"
                           name="to_city"
                           class="form-control mb-3"
                           placeholder="Destination City"
                           required>

                    <select name="bus_id"
                            id="busSelect"
                            class="form-control mb-3"
                            required>
                        <option value="">Select Bus</option>
                    </select>

                    <input type="date"
                           name="travel_date"
                           class="form-control mb-3"
                           required>

                    <input type="time"
                           name="departure_time"
                           class="form-control mb-3"
                           required>

                    <input type="number"
                           name="fare"
                           class="form-control mb-3"
                           placeholder="Fare (XAF)"
                           min="0"
                           required>

                    <textarea
                        name="remarks"
                        class="form-control"
                        rows="3"
                        placeholder="Remarks (Optional)"></textarea>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        Close
                    </button>

                    <button type="submit"
                            class="btn btn-primary">
                        <i class="fa fa-save"></i>
                        Save Trip
                    </button>

                </div>

            </form>

        </div>
    </div>
</div>
<!-- EDIT TRIP MODAL -->
<div class="modal fade" id="editTripModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fa fa-pen text-warning"></i>
                    Edit Trip
                </h5>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"></button>
            </div>

            <form id="editTripForm">

                <input type="hidden"
                       name="id"
                       id="editTripId">

                <div class="modal-body">

                    <input type="text"
                           name="from_city"
                           id="editFrom"
                           class="form-control mb-3"
                           placeholder="Departure City"
                           required>

                    <input type="text"
                           name="to_city"
                           id="editTo"
                           class="form-control mb-3"
                           placeholder="Destination City"
                           required>

                    <select name="bus_id"
                            id="editBusSelect"
                            class="form-control mb-3"
                            required>
                    </select>

                    <input type="date"
                           name="travel_date"
                           id="editDate"
                           class="form-control mb-3"
                           required>

                    <input type="time"
                           name="departure_time"
                           id="editTime"
                           class="form-control mb-3"
                           required>

                    <input type="number"
                           name="fare"
                           id="editFare"
                           class="form-control mb-3"
                           placeholder="Fare (XAF)"
                           required>

                    <textarea name="remarks"
                              id="editRemarks"
                              class="form-control"
                              rows="3"
                              placeholder="Remarks (Optional)"></textarea>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        Close
                    </button>

                    <button type="submit"
                            class="btn btn-warning">
                        <i class="fa fa-save"></i>
                        Update Trip
                    </button>

                </div>

            </form>

        </div>
    </div>
</div>

<!-- ONLINE JQUERY + BOOTSTRAP -->

<!-- closing wrapper/main-content -->
</div>
</div>

<script src="jquery-3.7.1.min.js"></script>
<script src="esc.js"></script>
<script src="vendor/js/bootstrap.bundle.min.js"></script>


<script>
if (typeof API_URL === "undefined") { var API_URL = "api/"; }
let trips = [];
let buses = [];

$(document).ready(function () {

    loadTripsFromServer();

    // Search
    $("#searchTrip").on("keyup", function () {
        let value = $(this).val().toLowerCase();

        $("#tripsTable tr").filter(function () {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });

});

// LOAD TRIPS
function loadTripsFromServer(){

    $.ajax({

        url: API_URL + "get-trips.php",
        method: "GET",
        dataType: "json",

        success:function(data){

            trips = data;

            renderTrips();

            $("#loading").hide();
            $("#tripsTableWrap").show();

        },

        error:function(){

            $("#loading").text("Failed to load trips.");

        }

    });

}


// RENDER TABLE

function renderTrips(){

    $("#tripsTable").html("");

    if(trips.length === 0){

        $("#tripsTable").html(`
            <tr>
                <td colspan="9" class="text-center">
                    No trips found
                </td>
            </tr>
        `);

        return;
    }

    trips.forEach(function(t){

        let badge = "";

        if(t.status=="Active"){

            badge="badge-active";

        }else if(t.status=="Full"){

            badge="badge-full";

        }else{

            badge="badge-cancelled";

        }

        $("#tripsTable").append(`

        <tr>

            <td>${esc(t.from_city)}</td>

            <td>${esc(t.to_city)}</td>

            <td>${esc(t.bus_plate)}</td>

            <td>${t.travel_date}</td>

            <td>${t.departure_time}</td>

            <td>XAF ${Number(t.fare).toLocaleString()}</td>

            <td>${t.booked}/${t.total_seats}</td>

            <td>
                <span class="badge ${badge}">
                    ${esc(t.status)}
                </span>
            </td>

            <td class="table-actions">

                <button class="btn btn-warning btn-sm"
                        onclick="openEditTrip(${t.id})">

                    <i class="fa fa-pen"></i>

                </button>

                <button class="btn btn-secondary btn-sm"
                        onclick="toggleTripStatus(${t.id})">

                    <i class="fa fa-ban"></i>

                </button>

                <button class="btn btn-danger btn-sm"
                        onclick="deleteTrip(${t.id})">

                    <i class="fa fa-trash"></i>

                </button>

            </td>

        </tr>

        `);

    });

}
// LOAD BUSES FOR SELECT
function loadBusesForSelect(){

    $.ajax({

        url: API_URL + "get-buses.php?active=1",
        method: "GET",
        dataType: "json",

        success:function(data){

            buses = data;

            $("#busSelect").html('<option value="">Select Bus</option>');
            $("#editBusSelect").html('<option value="">Select Bus</option>');

            buses.forEach(function(bus){

                let option = `
                    <option value="${bus.id}">
                        ${esc(bus.plate_number)}
                        (${esc(bus.bus_type)}) -
                        ${bus.total_seats} Seats
                    </option>
                `;

                $("#busSelect").append(option);
                $("#editBusSelect").append(option);

            });

        }

    });

}


// OPEN EDIT MODAL

function openEditTrip(id){

    let trip = trips.find(x => x.id == id);

    loadBusesForSelect();

    $("#editTripId").val(trip.id);
    $("#editFrom").val(trip.from_city);
    $("#editTo").val(trip.to_city);
    $("#editDate").val(trip.travel_date);
    $("#editTime").val(trip.departure_time);
    $("#editFare").val(trip.fare);
    $("#editRemarks").val(trip.remarks);

    setTimeout(function(){

        $("#editBusSelect").val(trip.bus_id);

    },200);

    $("#editTripModal").modal("show");

}


// ADD TRIP

$("#addTripForm").submit(function(e){

    e.preventDefault();

    $.ajax({

        url: API_URL + "add-trip.php",
        method: "POST",
        data: $(this).serialize(),

        success:function(res){

            alert(res.message);

            $("#addTripModal").modal("hide");

            $("#addTripForm")[0].reset();

            loadTripsFromServer();

            addActivity(
                'Added trip from ' +
                $('input[name="from_city"]').val() +
                ' to ' +
                $('input[name="to_city"]').val()
            );

        },

        error:function(){

            alert("Unable to add trip.");

        }

    });

});


// UPDATE TRIP

$("#editTripForm").submit(function(e){

    e.preventDefault();

    $.ajax({

        url: API_URL + "edit-trip.php",
        method: "POST",
        data: $(this).serialize(),

        success:function(res){

            alert(res.message);

            $("#editTripModal").modal("hide");

            loadTripsFromServer();

            addActivity("Trip updated successfully.");

        }

    });

});
// CHANGE TRIP STATUS
function toggleTripStatus(id){

    let trip = trips.find(x => x.id == id);

    let newStatus =
        trip.status === "Active"
        ? "Cancelled"
        : "Active";

    $.ajax({

        url: API_URL + "toggle-trip-status.php",
        method: "POST",

        data:{
            id:id,
            status:newStatus
        },

        success:function(res){

            alert(res.message);

            loadTripsFromServer();

            addActivity(
                'Trip "' +
                trip.from_city +
                ' - ' +
                trip.to_city +
                '" changed to ' +
                newStatus
            );

        }

    });

}


// DELETE TRIP

function deleteTrip(id){

    let trip = trips.find(x => x.id == id);

    if(confirm("Delete this trip?")){

        $.ajax({

            url: API_URL + "delete-trip.php",
            method:"POST",

            data:{
                id:id
            },

            success:function(res){

                alert(res.message);

                loadTripsFromServer();

                addActivity(
                    'Trip "' +
                    trip.from_city +
                    ' - ' +
                    trip.to_city +
                    '" deleted'
                );

            }

        });

    }

}


// ACTIVITY LOG

function addActivity(text){

    $.ajax({

        url: API_URL + "add-activity.php",

        method:"POST",

        data:{
            text:text,
            user_type:"agency"
        }

    });

}


// LOGOUT

function logout(){

    if(confirm("Are you sure you want to logout?")){

        window.location.href="logout.php";

    }

}

</script>

<script src="errors.js?v=3"></script>
</body>
</html>