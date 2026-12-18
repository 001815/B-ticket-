<?php
require_once __DIR__ . "/session.php";
require_once __DIR__ . "/db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "agency") {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Buses | B-Ticket</title>

<link href="vendor/css/bootstrap.min.css" rel="stylesheet">
<link href="vendor/fontawesome/css/all.min.css" rel="stylesheet">
<link href="styles.css" rel="stylesheet">

<style>

body{
    background:#f5f7fb;
}

.table-wrapper{
    background:#fff;
    border-radius:15px;
    padding:20px;
    box-shadow:0 5px 18px rgba(0,0,0,.08);
}

.stat-card{
    background:#fff;
    border-radius:15px;
    padding:20px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    box-shadow:0 4px 15px rgba(0,0,0,.08);
    transition:.3s;
}

.stat-card:hover{
    transform:translateY(-5px);
}

.stat-icon{
    width:60px;
    height:60px;
    border-radius:50%;
    display:flex;
    justify-content:center;
    align-items:center;
    color:#fff;
    font-size:25px;
}

.bg-blue{
    background:#0d6efd;
}

.bg-green{
    background:#198754;
}

.bg-yellow{
    background:#ffc107;
    color:#000;
}

.bg-red{
    background:#dc3545;
}

.badge-active{
    background:#198754;
}

.badge-maintenance{
    background:#ffc107;
    color:#000;
}

.badge-trip{
    background:#0d6efd;
}

.badge-inactive{
    background:#6c757d;
}

.bus-photo{
    width:65px;
    height:45px;
    object-fit:cover;
    border-radius:8px;
}

.table-actions .btn{
    margin-right:4px;
}

.loading{
    text-align:center;
    padding:40px;
    color:#777;
}

.form-label{
    font-weight:600;
}

.modal-header{
    background:#0d6efd;
    color:#fff;
}

.modal-header .btn-close{
    filter:invert(1);
}

</style>

    <link rel="stylesheet" href="mobile-nav.css">
    <script src="mobile-nav.js" defer></script>
</head>

<body>

<div class="wrapper">

<div class="sidebar">

<img src="mylogo.png"
width="190"
class="rounded mx-auto d-block mb-3">

<a href="agency-admin-dashboard.php">

<i class="fa fa-gauge"></i>

Dashboard

</a>

<a href="manage-buses.php" class="active">

<i class="fa fa-bus"></i>

Manage Buses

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

<a href="manage-bookings.php">

<i class="fa fa-ticket"></i>

Bookings

</a>

<a href="agency-settings.php">

<i class="fa fa-gear"></i>

Settings

</a>

<a href="#" onclick="logout()">

<i class="fa fa-right-from-bracket"></i>

Logout

</a>

</div>

<div class="main-content">

<div class="topbar d-flex justify-content-between align-items-center">

<div>

<h3 class="fw-bold">

<i class="fa fa-bus text-primary"></i>

Manage Buses

</h3>

<p class="text-muted mb-0">

Add and manage buses for your agency.

</p>

</div>

<button
class="btn btn-primary"
data-bs-toggle="modal"
data-bs-target="#addBusModal">

<i class="fa fa-plus"></i>

Add New Bus

</button>

</div>
<!-- Statistics Cards -->

<div class="row mt-4 g-3">

    <div class="col-lg-3 col-md-6">
        <div class="stat-card">
            <div>
                <small class="text-muted">Total Buses</small>
                <h2 id="totalBuses">0</h2>
            </div>

            <div class="stat-icon bg-blue">
                <i class="fa fa-bus"></i>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="stat-card">
            <div>
                <small class="text-muted">Active</small>
                <h2 id="activeBuses">0</h2>
            </div>

            <div class="stat-icon bg-green">
                <i class="fa fa-check"></i>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="stat-card">
            <div>
                <small class="text-muted">Maintenance</small>
                <h2 id="maintenanceBuses">0</h2>
            </div>

            <div class="stat-icon bg-yellow">
                <i class="fa fa-screwdriver-wrench"></i>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="stat-card">
            <div>
                <small class="text-muted">Inactive</small>
                <h2 id="inactiveBuses">0</h2>
            </div>

            <div class="stat-icon bg-red">
                <i class="fa fa-ban"></i>
            </div>
        </div>
    </div>

</div>


<!-- Table -->

<div class="table-wrapper mt-4">

<div class="d-flex justify-content-between align-items-center mb-3">

<h5 class="mb-0">

<i class="fa fa-list"></i>

Agency Bus Fleet

</h5>

<div class="d-flex gap-2">

<input
type="text"
id="searchBus"
class="form-control"
placeholder="Search plate number...">

<select
id="statusFilter"
class="form-select">

<option value="">All Status</option>
<option value="Active">Active</option>
<option value="Maintenance">Maintenance</option>
<option value="Inactive">Inactive</option>

</select>

<select
id="typeFilter"
class="form-select">

<option value="">All Types</option>
<option value="VIP">VIP</option>
<option value="Standard">Standard</option>
<option value="Luxury">Luxury</option>
<option value="Midi Bus">Midi Bus</option>
<option value="Coaster">Coaster</option>
<option value="Minibus">Minibus</option>

</select>

</div>

</div>


<div id="loading" class="loading">

<i class="fa fa-spinner fa-spin"></i>

Loading buses...

</div>


<table
class="table table-hover align-middle"
id="busesTableWrap"
style="display:none;">

<thead class="table-light">

<tr>

<th>Photo</th>

<th>Plate Number</th>

<th>Brand</th>

<th>Seats</th>

<th>Status</th>

<th>Trips</th>

<th width="220">Actions</th>

</tr>

</thead>

<tbody id="busesTable">

</tbody>

</table>

</div>

</div>

</div>


<!-- ADD BUS MODAL -->

<div
class="modal fade"
id="addBusModal"
tabindex="-1">

<div class="modal-dialog modal-lg">

<div class="modal-content">

<div class="modal-header">

<h5 class="modal-title">

<i class="fa fa-plus-circle"></i>

Register New Bus

</h5>

<button
class="btn-close"
data-bs-dismiss="modal"></button>

</div>

<form id="addBusForm" enctype="multipart/form-data">

<div class="modal-body">

<div class="row">

<div class="col-md-6 mb-3">

<label class="form-label">

Plate Number

</label>

<input
type="text"
name="plate_number"
class="form-control"
required>

</div>

<div class="col-md-6 mb-3">

<label class="form-label">

Bus Type

</label>

<select
name="bus_type"
class="form-select"
required>

<option value="">Select Type</option>

<option value="Standard">

Standard

</option>

<option value="VIP">

VIP

</option>

<option value="Luxury">

Luxury

</option>

<option value="Midi Bus">

Midi Bus

</option>

<option value="Coaster">

Coaster

</option>

<option value="Minibus">

Minibus

</option>

</select>

</div>
<div class="col-md-6 mb-3">

    <label class="form-label">
        Total Seats
    </label>

    <input
        type="number"
        name="total_seats"
        class="form-control"
        value="70"
        min="10"
        max="100"
        required>

</div>

<div class="col-md-6 mb-3">

    <label class="form-label">
        Bus Photo
    </label>

    <input
        type="file"
        name="photo"
        class="form-control"
        accept="image/*">

</div>

<div class="col-md-6 mb-3">

    <label class="form-label">
        Current Status
    </label>

    <select
        name="status"
        class="form-select">

        <option value="Active">Active</option>
        <option value="Maintenance">Maintenance</option>
        <option value="Inactive">Inactive</option>

    </select>

</div>

<div class="col-md-6 mb-3">

    <label class="form-label">
        Maintenance Date
    </label>

    <input
        type="date"
        name="maintenance_date"
        class="form-control">

</div>

<div class="col-12">

<label class="form-label">

Description

</label>

<textarea
name="description"
class="form-control"
rows="3"
placeholder="Optional remarks about this bus..."></textarea>

</div>

</div>

</div>

<div class="modal-footer">

<button
type="button"
class="btn btn-secondary"
data-bs-dismiss="modal">

Close

</button>

<button
type="submit"
class="btn btn-primary">

<i class="fa fa-save"></i>

Save Bus

</button>

</div>

</form>

</div>

</div>

</div>

<!-- ================= EDIT BUS ================= -->

<div
class="modal fade"
id="editBusModal"
tabindex="-1">

<div class="modal-dialog modal-lg">

<div class="modal-content">

<div class="modal-header">

<h5 class="modal-title">

<i class="fa fa-pen"></i>

Edit Bus

</h5>

<button
class="btn-close"
data-bs-dismiss="modal"></button>

</div>

<form id="editBusForm" enctype="multipart/form-data">

<input
type="hidden"
name="id"
id="editBusId">

<div class="modal-body">

<div class="row">

<div class="col-md-6 mb-3">

<label class="form-label">

Plate Number

</label>

<input
type="text"
id="editPlate"
name="plate_number"
class="form-control"
required>

</div>

<div class="col-md-6 mb-3">

<label class="form-label">

Bus Type

</label>

<select
id="editType"
name="bus_type"
class="form-select"
required>

<option value="Standard">Standard</option>
<option value="VIP">VIP</option>
<option value="Luxury">Luxury</option>
<option value="Midi Bus">Midi Bus</option>
<option value="Coaster">Coaster</option>
<option value="Minibus">Minibus</option>

</select>

</div>

<div class="col-md-6 mb-3">

<label class="form-label">

Seats

</label>

<input
type="number"
id="editSeats"
name="total_seats"
class="form-control"
required>

</div>

<div class="col-md-6 mb-3">

<label class="form-label">

Status

</label>

<select
id="editStatus"
name="status"
class="form-select">

<option value="Active">Active</option>
<option value="Maintenance">Maintenance</option>
<option value="Inactive">Inactive</option>

</select>

</div>

<div class="col-md-6 mb-3">

<label class="form-label">

Replace Photo

</label>

<input
type="file"
name="photo"
class="form-control"
accept="image/*">

</div>

<div class="col-md-6 mb-3">

<label class="form-label">

Maintenance Date

</label>

<input
type="date"
id="editMaintenanceDate"
name="maintenance_date"
class="form-control">

</div>

<div class="col-12">

<label class="form-label">

Description

</label>

<textarea
id="editDescription"
name="description"
class="form-control"
rows="3"></textarea>

</div>

</div>

</div>

<div class="modal-footer">

<button
type="button"
class="btn btn-secondary"
data-bs-dismiss="modal">

Cancel

</button>

<button
type="submit"
class="btn btn-warning">

<i class="fa fa-save"></i>

Update Bus

</button>

</div>

</form>

</div>

</div>

</div>
<script src="jquery-3.7.1.min.js"></script>
<script src="esc.js"></script>
<script src="vendor/js/bootstrap.bundle.min.js"></script>

<script>

if (typeof API_URL === "undefined") { var API_URL = "api/"; }

let buses = [];

$(document).ready(function(){

    loadBuses();

    // Search
    $("#searchBus").on("keyup", function(){
        filterTable();
    });

    // Filter by status
    $("#statusFilter").on("change", function(){
        filterTable();
    });

    // Filter by type
    $("#typeFilter").on("change", function(){
        filterTable();
    });

    // Add Bus
    $("#addBusForm").submit(function(e){

        e.preventDefault();

        let formData = new FormData(this);

        $.ajax({

            url:API_URL+"add-bus.php",

            method:"POST",

            data:formData,

            processData:false,

            contentType:false,

            success:function(res){

                alert(res.message || "Bus added successfully.");

                $("#addBusModal").modal("hide");

                $("#addBusForm")[0].reset();

                loadBuses();

            }

        });

    });

    // Edit Bus
    $("#editBusForm").submit(function(e){

        e.preventDefault();

        let formData = new FormData(this);

        $.ajax({

            url:API_URL+"edit-bus.php",

            method:"POST",

            data:formData,

            processData:false,

            contentType:false,

            success:function(res){

                alert(res.message || "Bus updated successfully.");

                $("#editBusModal").modal("hide");

                loadBuses();

            }

        });

    });

});


/* ===========================
      LOAD BUSES
=========================== */

function loadBuses(){

    $.ajax({

        url:API_URL+"get-buses.php",

        method:"GET",

        dataType:"json",

        success:function(data){

            buses=data;

            renderTable(buses);

            updateStatistics();

            $("#loading").hide();

            $("#busesTableWrap").show();

        },

        error:function(){

            $("#loading").html("Failed to load buses.");

        }

    });

}


/* ===========================
      STATISTICS
=========================== */

function updateStatistics(){

    $("#totalBuses").text(buses.length);

    $("#activeBuses").text(

        buses.filter(x=>x.status=="Active").length

    );

    $("#maintenanceBuses").text(

        buses.filter(x=>x.status=="Maintenance").length

    );

    $("#inactiveBuses").text(

        buses.filter(x=>x.status=="Inactive").length

    );

}


/* ===========================
      SEARCH + FILTER
=========================== */

function filterTable(){

    let keyword=$("#searchBus").val().toLowerCase();

    let status=$("#statusFilter").val();

    let type=$("#typeFilter").val();

    let filtered=buses.filter(bus=>{

        let matchSearch=

            bus.plate_number.toLowerCase().includes(keyword);

        let matchStatus=

            status=="" || bus.status==status;

        let matchType=

            type=="" || bus.bus_type==type;

        return matchSearch && matchStatus && matchType;

    });

    renderTable(filtered);

}


/* ===========================
      TABLE
=========================== */

function renderTable(data){

    let html="";

    if(data.length==0){

        html=`

        <tr>

        <td colspan="7" class="text-center py-5">

        <i class="fa fa-bus fa-3x text-secondary mb-3"></i>

        <br>

        No buses found.

        </td>

        </tr>

        `;

    }

    data.forEach(function(bus){

        let badge="badge-active";

        if(bus.status=="Maintenance"){

            badge="badge-maintenance";

        }

        if(bus.status=="Inactive"){

            badge="badge-inactive";

        }

        let image=bus.photo
        ? "uploads/"+encodeURIComponent(bus.photo)
        : "assets/images/default-bus.svg";

        html+=`        <tr>

            <td>
                <img src="${esc(image)}" class="bus-photo">
            </td>

            <td>
                <strong>${esc(bus.plate_number)}</strong>
            </td>

            <td>
                <span class="badge bg-primary">
                    ${esc(bus.bus_type)}
                </span>
            </td>

            <td>
                ${bus.total_seats}
            </td>

            <td>
                <span class="badge ${badge}">
                    ${esc(bus.status)}
                </span>
            </td>

            <td>
                <span class="badge badge-trip">
                    ${bus.total_trips || 0}
                </span>
            </td>

            <td class="table-actions">

                <button
                    class="btn btn-sm btn-warning"
                    onclick="editBus(${bus.id})">

                    <i class="fa fa-pen"></i>

                </button>

                <button
                    class="btn btn-sm btn-info"
                    onclick="changeStatus(${bus.id})">

                    <i class="fa fa-repeat"></i>

                </button>

                <button
                    class="btn btn-sm btn-danger"
                    onclick="deleteBus(${bus.id})">

                    <i class="fa fa-trash"></i>

                </button>

            </td>

        </tr>

        `;
    });

    $("#busesTable").html(html);

}


/* ===========================
        EDIT BUS
=========================== */

function editBus(id){

    let bus=buses.find(x=>x.id==id);

    if(!bus) return;

    $("#editBusId").val(bus.id);
    $("#editPlate").val(bus.plate_number);
    $("#editType").val(bus.bus_type);
    $("#editSeats").val(bus.total_seats);
    $("#editStatus").val(bus.status);
    $("#editMaintenanceDate").val(bus.maintenance_date);
    $("#editDescription").val(bus.description);

    $("#editBusModal").modal("show");

}


/* ===========================
      CHANGE STATUS
=========================== */

function changeStatus(id){

    let bus=buses.find(x=>x.id==id);

    let status=prompt(

"Enter Status:\n\nActive\nMaintenance\nInactive",

bus.status

);

    if(status==null) return;

    $.ajax({

        url:API_URL+"toggle-bus-status.php",

        method:"POST",

        data:{
            id:id,
            status:status
        },

        success:function(res){

            alert(res.message || "Status updated.");

            loadBuses();

        }

    });

}


/* ===========================
        DELETE
=========================== */

function deleteBus(id){

    let bus=buses.find(x=>x.id==id);

    if(!confirm(

        "Delete bus "+bus.plate_number+" ?"

    )) return;

    $.ajax({

        url:API_URL+"delete-bus.php",

        method:"POST",

        data:{
            id:id
        },

        success:function(res){

            alert(res.message || "Bus deleted.");

            loadBuses();

        }

    });

}


/* ===========================
      ACTIVITY LOG
=========================== */

function addActivity(text){

    $.ajax({

        url:API_URL+"add-activity.php",

        method:"POST",

        data:{
            text:text,
            user_type:"agency"
        }

    });

}


/* ===========================
        LOGOUT
=========================== */

function logout(){

    if(confirm("Logout from your account?")){

        window.location.href="logout.php";

    }

}

</script>

<script src="errors.js?v=3"></script>
</body>

</html>