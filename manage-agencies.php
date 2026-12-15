<?php
require_once __DIR__ . "/session.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . "/db.php";

$adminName = $_SESSION["full_name"] ?? "Super Administrator";
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>B-Ticket | Manage Agencies</title>

    <link rel="icon" href="mylogo.png">

    <link href="vendor/css/bootstrap.min.css" rel="stylesheet">

    <link href="vendor/fontawesome/css/all.min.css" rel="stylesheet">

    <link href="styles.css" rel="stylesheet">


    <style>
        body {
            background: #f4f7fc;
            font-family: Segoe UI, sans-serif;
            overflow-x: hidden;
        }

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 270px;
            height: 100vh;
            background: #0d6efd;
            padding: 20px;
            overflow-y: auto;
        }

        .sidebar .brand {
            font-size: 23px;
            font-weight: bold;
            color: #fff;
            text-align: center;
            margin-bottom: 25px;
        }

        .sidebar a {
            display: block;
            padding: 13px;
            border-radius: 12px;
            text-decoration: none;
            color: #fff;
            margin-bottom: 8px;
            transition: .3s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: rgba(255, 255, 255, .15);
        }

        .main-content {
            margin-left: 270px;
            padding: 25px;
        }

        .topbar {
            background: #fff;
            padding: 18px;
            border-radius: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0, 0, 0, .08);
            margin-bottom: 25px;
        }

        .stat-card {
            background: #fff;
            padding: 20px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0, 0, 0, .08);
            height: 100%;
            transition: .3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .icon-box {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #fff;
            font-size: 24px;
            margin-right: 18px;
        }

        .bg-blue {
            background: #0d6efd;
        }

        .bg-green {
            background: #198754;
        }

        .bg-red {
            background: #dc3545;
        }

        .bg-orange {
            background: #fd7e14;
        }

        .table-box {
            background: #fff;
            padding: 20px;
            margin-top: 25px;
            border-radius: 18px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, .08);
        }

        .agency-logo {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }

        .badge-active {
            background: #198754;
        }

        .badge-suspended {
            background: #dc3545;
        }
    </style>

    <link rel="stylesheet" href="mobile-nav.css">
    <script src="mobile-nav.js" defer></script>
</head>

<body>

    <div class="wrapper">

        <div class="sidebar">
            <img src="mylogo.png" width="170" class="rounded">

            <div class="brand">

               
            </div>

            <a href="super-dashboard.php">

                <i class="fa fa-gauge"></i>

                Dashboard

            </a>

            <a href="manage-agencies.php" class="active">

                <i class="fa fa-building"></i>

                Manage Agencies

            </a>

            <a href="manage-admins.php">

                <i class="fa fa-user-tie"></i>

                Agency Admins

            </a>
             <a href="all-bookings.php">
                <i class="fa fa-people"></i>Bookings
            </a>
             <a href="all-buses.php">
                <i class="fa fa-user-tie"></i> Buses
            </a>


            <a href="reports.php">

                <i class="fa fa-chart-line"></i>

                Reports

            </a>

            <a href="logout.php">

                <i class="fa fa-right-from-bracket"></i>

                Logout

            </a>

        </div>

        <div class="main-content">

            <div class="topbar">

                <div>

                    <h3>

                        Manage Agencies

                    </h3>

                    <p class="text-muted mb-0">

                        Create and manage transport agencies

                    </p>

                </div>

                <div class="d-flex gap-2">

                    <input type="text" id="searchAgency" class="form-control" placeholder="Search Agency...">

                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAgencyModal">

                        <i class="fa fa-plus"></i>

                        New Agency

                    </button>

                </div>

            </div>

            <div class="row g-4">

                <div class="col-lg-3">

                    <div class="stat-card">

                        <div class="icon-box bg-blue">

                            <i class="fa fa-building"></i>

                        </div>

                        <div>

                            <h6>Total Agencies</h6>

                            <h2 id="totalAgencies">0</h2>

                        </div>

                    </div>

                </div>

                <div class="col-lg-3">

                    <div class="stat-card">

                        <div class="icon-box bg-green">

                            <i class="fa fa-circle-check"></i>

                        </div>

                        <div>

                            <h6>Active</h6>

                            <h2 id="activeAgencies">0</h2>

                        </div>

                    </div>

                </div>

                <div class="col-lg-3">

                    <div class="stat-card">

                        <div class="icon-box bg-red">

                            <i class="fa fa-ban"></i>

                        </div>

                        <div>

                            <h6>Suspended</h6>

                            <h2 id="suspendedAgencies">0</h2>

                        </div>

                    </div>

                </div>

                <div class="col-lg-3">

                    <div class="stat-card">

                        <div class="icon-box bg-orange">

                            <i class="fa fa-user-shield"></i>

                        </div>

                        <div>

                            <h6>Agency Admins</h6>

                            <h2 id="agencyAdmins">0</h2>

                        </div>

                    </div>

                </div>

            </div>

            <!-- ================= AGENCIES TABLE ================= -->

            <div class="table-box">

                <div class="d-flex justify-content-between align-items-center mb-4">

                    <h5>

                        <i class="fa fa-building text-primary"></i>

                        Registered Agencies

                    </h5>

                    <select id="sortAgency" class="form-select" style="width:200px;">

                        <option value="name">Sort by Name</option>

                        <option value="status">Sort by Status</option>

                        <option value="date">Newest First</option>

                    </select>

                </div>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>

                                <th>Logo</th>

                                <th>Agency</th>

                                <th>Code</th>

                                <th>Admin</th>

                                <th>Phone</th>

                                <th>Status</th>

                                <th>Created</th>

                                <th width="240">Actions</th>

                            </tr>

                        </thead>

                        <tbody id="agencyTable">

                            <tr>

                                <td colspan="8" class="text-center">

                                    Loading agencies...

                                </td>

                            </tr>

                        </tbody>

                    </table>

                </div>

                <nav class="mt-4">

                    <ul class="pagination justify-content-center" id="pagination">

                    </ul>

                </nav>

            </div>

            <!-- ================= ADD AGENCY MODAL ================= -->

            <div class="modal fade" id="addAgencyModal">

                <div class="modal-dialog modal-xl">

                    <div class="modal-content">

                        <div class="modal-header bg-primary text-white">

                            <h5>

                                Create New Agency

                            </h5>

                            <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>

                        </div>

                        <div class="modal-body">

                            <form id="agencyForm" enctype="multipart/form-data">

                                <div class="row">

                                    <div class="col-md-6 mb-3">

                                        <label>Agency Name</label>

                                        <input type="text" class="form-control" name="name" required>

                                    </div>

                                    <div class="col-md-6 mb-3">

                                        <label>Agency Code</label>

                                        <input type="text" class="form-control" name="code" placeholder="Auto Generated"
                                            readonly>

                                    </div>

                                    <div class="col-md-6 mb-3">

                                        <label>Email</label>

                                        <input type="email" class="form-control" name="email" required>

                                    </div>

                                    <div class="col-md-6 mb-3">

                                        <label>Phone</label>

                                        <input type="text" class="form-control" name="phone" required>

                                    </div>

                                    <div class="col-md-12 mb-3">

                                        <label>Address</label>

                                        <textarea class="form-control" rows="3" name="address"></textarea>

                                    </div>

                                    <div class="col-md-6 mb-3">

                                        <label>Agency Logo</label>

                                        <input type="file" class="form-control" name="logo" id="logoInput">

                                    </div>

                                    <div class="col-md-6 text-center">

                                        <img src="assets/images/default-agency.svg" id="logoPreview" width="120"
                                            class="rounded-circle border">

                                    </div>

                                </div>

                                <hr>

                                <h5 class="text-primary">

                                    Agency Administrator

                                </h5>

                                <div class="row">

                                    <div class="col-md-6 mb-3">

                                        <label>Full Name</label>

                                        <input type="text" class="form-control" name="admin_name" required>

                                    </div>

                                    <div class="col-md-6 mb-3">

                                        <label>Email</label>

                                        <input type="email" class="form-control" name="admin_email" required>

                                    </div>

                                    <div class="col-md-6 mb-3">

                                        <label>Password</label>

                                        <input type="password" class="form-control" name="admin_password" required>

                                    </div>

                                    <div class="col-md-6 mb-3">

                                        <label>Status</label>

                                        <select class="form-select" name="status">

                                            <option value="Active">Active</option>

                                            <option value="Suspended">Suspended</option>

                                        </select>

                                    </div>

                                </div>

                            </form>

                        </div>

                        <div class="modal-footer">

                            <button class="btn btn-secondary" data-bs-dismiss="modal">

                                Cancel

                            </button>

                            <button class="btn btn-primary" id="saveAgency">

                                Create Agency

                            </button>

                        </div>

                    </div>

                </div>

            </div>

            <!-- ================= EDIT MODAL ================= -->

            <div class="modal fade" id="editAgencyModal">

                <div class="modal-dialog">

                    <div class="modal-content">

                        <div class="modal-header bg-warning">

                            <h5>Edit Agency</h5>

                            <button class="btn-close" data-bs-dismiss="modal"></button>

                        </div>

                        <div class="modal-body">

                            <form id="editAgencyForm">

                                <input type="hidden" id="editId" name="id">

                                <div class="mb-3">

                                    <label>Agency Name</label>

                                    <input type="text" id="editName" name="name" class="form-control">

                                </div>

                                <div class="mb-3">

                                    <label>Email</label>

                                    <input type="email" id="editEmail" name="email" class="form-control">

                                </div>

                                <div class="mb-3">

                                    <label>Phone</label>

                                    <input type="text" id="editPhone" name="phone" class="form-control">

                                </div>

                                <div class="mb-3">

                                    <label>Address</label>

                                    <textarea id="editAddress" name="address" class="form-control"></textarea>

                                </div>

                            </form>

                        </div>

                        <div class="modal-footer">

                            <button class="btn btn-secondary" data-bs-dismiss="modal">

                                Cancel

                            </button>

                            <button class="btn btn-warning" id="updateAgency">

                                Save Changes

                            </button>

                        </div>

                    </div>

                </div>

            </div>

            <!-- ================= DELETE MODAL ================= -->

            <div class="modal fade" id="deleteAgencyModal">

                <div class="modal-dialog">

                    <div class="modal-content">

                        <div class="modal-header bg-danger text-white">

                            <h5>Delete Agency</h5>

                            <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>

                        </div>

                        <div class="modal-body text-center">

                            <i class="fa fa-trash fa-4x text-danger mb-3"></i>

                            <h4 id="deleteAgencyText">

                            </h4>

                            <p>

                                Deleting an agency will also remove its administrator.

                            </p>

                        </div>

                        <div class="modal-footer">

                            <button class="btn btn-secondary" data-bs-dismiss="modal">

                                Cancel

                            </button>

                            <button class="btn btn-danger" id="confirmDelete">

                                Delete

                            </button>

                        </div>

                    </div>

                </div>

            </div>


            <!-- closing wrapper/main-content -->
        </div>
    </div>

    <script src="jquery-3.7.1.min.js"></script>
<script src="esc.js"></script>
    <script src="vendor/js/bootstrap.bundle.min.js"></script>
    <script>

        const API = "api/";

        let agencies = [];
        let currentPage = 1;
        const perPage = 10;

        /* ================= PAGE LOAD ================= */

        $(function () {

            loadDashboard();

            $("#searchAgency").on("keyup", renderTable);

            $("#sortAgency").on("change", renderTable);

            $("#logoInput").change(previewLogo);

        });

        /* ================= LOAD ================= */

        // Arriving from the dashboard's "New Agency" button: open the form straight away.
        $(function () {
            if (new URLSearchParams(location.search).get("new") === "1") {
                new bootstrap.Modal(document.getElementById("addAgencyModal")).show();
                history.replaceState(null, "", "manage-agencies.php");
            }
        });

        function loadDashboard() {

            loadStats();

            loadAgencies();

        }

        function loadStats() {

            $.getJSON(API + "agency-stats.php", function (r) {

                $("#totalAgencies").text(r.total);

                $("#activeAgencies").text(r.active);

                $("#suspendedAgencies").text(r.suspended);

                $("#agencyAdmins").text(r.admins);

            });

        }

        function loadAgencies() {

            $.getJSON(API + "get-agencies.php", function (r) {

                agencies = r;

                renderTable();

            });

        }

        /* ================= TABLE ================= */

        function renderTable() {

            let keyword = $("#searchAgency").val().toLowerCase();

            let list = agencies.filter(a =>

                a.name.toLowerCase().includes(keyword) ||

                a.admin_email.toLowerCase().includes(keyword)

            );

            let sort = $("#sortAgency").val();

            if (sort === "name")

                list.sort((a, b) => a.name.localeCompare(b.name));

            if (sort === "status")

                list.sort((a, b) => a.status.localeCompare(b.status));

            if (sort === "date")

                list.reverse();

            let start = (currentPage - 1) * perPage;

            let end = start + perPage;

            let page = list.slice(start, end);

            let html = "";

            if (page.length === 0) {

                html = `

<tr>

<td colspan="8" class="text-center">

No agencies found

</td>

</tr>

`;

            }

            page.forEach(a => {

                html += `

<tr>

<td>

<img

src="${a.logo ? "uploads/" + encodeURIComponent(a.logo) : "assets/images/default-agency.svg"}"

class="agency-logo"

onerror="this.src='assets/images/default-agency.svg'">

</td>

<td>${esc(a.name)}</td>

<td>${esc(a.code)}</td>

<td>${esc(a.admin_email)}</td>

<td>${esc(a.phone)}</td>

<td>

<span class="badge ${a.status == "Active" ? "badge-active" : "badge-suspended"}">

${esc(a.status)}

</span>

</td>

<td>${a.created_at}</td>

<td>

<button

class="btn btn-warning btn-sm"

onclick="editAgency(${a.id})">

<i class="fa fa-pen"></i>

</button>

<button

class="btn btn-secondary btn-sm"

onclick="toggleAgency(${a.id})">

<i class="fa fa-ban"></i>

</button>

<button

class="btn btn-danger btn-sm"

onclick="deleteAgency(${a.id})">

<i class="fa fa-trash"></i>

</button>

</td>

</tr>

`;

            });

            $("#agencyTable").html(html);

            renderPagination(list.length);

        }

        /* ================= PAGINATION ================= */

        function renderPagination(total) {

            let pages = Math.ceil(total / perPage);

            let html = "";

            for (let i = 1; i <= pages; i++) {

                html += `

<li class="page-item ${i == currentPage ? 'active' : ''}">

<a class="page-link"

href="#"

onclick="gotoPage(${i})">

${i}

</a>

</li>

`;

            }

            $("#pagination").html(html);

        }

        function gotoPage(page) {

            currentPage = page;

            renderTable();

        }

        /* ================= IMAGE PREVIEW ================= */

        function previewLogo(e) {

            const reader = new FileReader();

            reader.onload = function () {

                $("#logoPreview").attr("src", reader.result);

            };

            reader.readAsDataURL(e.target.files[0]);

        }

        /* ================= CREATE ================= */

        $("#saveAgency").click(function () {

            let data = new FormData($("#agencyForm")[0]);

            $.ajax({

                url: API + "add-agency-with-admin.php",

                method: "POST",

                data: data,

                processData: false,

                contentType: false,

                success: function (r) {

                    showToast("Agency created successfully", "success");

                    bootstrap.Modal.getInstance(

                        document.getElementById("addAgencyModal")

                    ).hide();

                    $("#agencyForm")[0].reset();

                    loadDashboard();

                }

            });

        });

        /* ================= EDIT ================= */

        function editAgency(id) {

            let a = agencies.find(x => x.id == id);

            $("#editId").val(a.id);

            $("#editName").val(a.name);

            $("#editEmail").val(a.email);

            $("#editPhone").val(a.phone);

            $("#editAddress").val(a.address);

            new bootstrap.Modal(

                document.getElementById("editAgencyModal")

            ).show();

        }

        $("#updateAgency").click(function () {

            $.post(

                API + "edit-agency.php",

                $("#editAgencyForm").serialize(),

                function () {

                    showToast("Agency updated", "success");

                    bootstrap.Modal.getInstance(

                        document.getElementById("editAgencyModal")

                    ).hide();

                    loadDashboard();

                }

            );

        });

        /* ================= DELETE ================= */

        let deleteId = 0;

        function deleteAgency(id) {

            deleteId = id;

            let a = agencies.find(x => x.id == id);

            $("#deleteAgencyText").text("Delete " + a.name + " ?");

            new bootstrap.Modal(

                document.getElementById("deleteAgencyModal")

            ).show();

        }

        $("#confirmDelete").click(function () {

            $.post(API + "delete-agency.php",

                { id: deleteId },

                function () {

                    showToast("Agency deleted", "success");

                    bootstrap.Modal.getInstance(

                        document.getElementById("deleteAgencyModal")

                    ).hide();

                    loadDashboard();

                }

            );

        });

        /* ================= STATUS ================= */

        function toggleAgency(id) {

            $.post(API + "toggle-agency.php",

                { id: id },

                function () {

                    loadDashboard();

                    showToast("Status updated", "success");

                }

            );

        }

        /* ================= TOAST ================= */

        function showToast(msg, type) {

            alert(msg);

        }

        /* ================= DARK MODE ================= */

        if (localStorage.getItem("dark") == "true")

            $("body").addClass("dark-mode");

    </script>

<script src="errors.js?v=3"></script>
</body>

</html>