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
    <title>Agency Settings</title>

    <link href="vendor/css/bootstrap.min.css" rel="stylesheet">
    <link href="vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link href="styles.css" rel="stylesheet">

    <style>
        .settings-card {
            background: #fff;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, .08);
            margin-bottom: 20px;
        }

        .settings-nav .nav-link {
            border-radius: 10px;
            margin-bottom: 8px;
        }

        .settings-nav .nav-link.active {
            background: #0d6efd;
            color: #fff;
        }

        .logo-preview {
            width: 110px;
            height: 110px;
            border-radius: 15px;
            object-fit: cover;
            border: 2px dashed #ddd;
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }

        .switch input {
            opacity: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            inset: 0;
            background: #ccc;
            transition: .3s;
            border-radius: 24px;
        }

        .slider:before {
            position: absolute;
            content: "";
            width: 18px;
            height: 18px;
            left: 3px;
            bottom: 3px;
            background: #fff;
            border-radius: 50%;
            transition: .3s;
        }

        input:checked+.slider {
            background: #198754;
        }

        input:checked+.slider:before {
            transform: translateX(26px);
        }
    </style>
    <link rel="stylesheet" href="mobile-nav.css">
    <script src="mobile-nav.js" defer></script>
</head>

<body>

    <div class="wrapper">

        <div class="sidebar">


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

            <a href="manage-bookings.php">
                <i class="fa fa-ticket"></i>
                Bookings
            </a>

            <a href="agency-settings.php" class="active">
                <i class="fa fa-gear"></i>
                Settings
            </a>

            <a onclick="logout()">
                <i class="fa fa-right-from-bracket"></i>
                Logout
            </a>

        </div>

        <div class="main-content">

            <div class="topbar">
                <h4>
                    <i class="fa fa-gear text-primary"></i>
                    Agency Settings
                </h4>
            </div>

            <div class="row">

                <div class="col-md-3">

                    <div class="settings-card settings-nav">

                        <div class="nav flex-column nav-pills">

                            <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#profile">
                                <i class="fa fa-building me-2"></i>
                                Agency Profile
                            </button>

                            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#security">
                                <i class="fa fa-lock me-2"></i>
                                Security
                            </button>

                            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#payments">
                                <i class="fa fa-money-bill-wave me-2"></i>
                                Payments
                            </button>

                            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#notifications">
                                <i class="fa fa-bell me-2"></i>
                                Notifications
                            </button>

                        </div>

                    </div>

                </div>

                <div class="col-md-9">

                    <div class="tab-content">

                        <div class="tab-pane fade show active" id="profile">

                            <div class="settings-card">

                                <h5 class="mb-3">
                                    Agency Profile
                                </h5>

                                <form id="profileForm" enctype="multipart/form-data">

                                    <div class="d-flex align-items-center mb-3">

                                        <img id="logoPreview" class="logo-preview me-3"
                                            src="assets/images/default-agency.svg">

                                        <div>

                                            <label class="btn btn-outline-primary">

                                                Upload Logo

                                                <input type="file" name="logo" id="logoUpload" hidden accept="image/*">

                                            </label>

                                        </div>

                                    </div>

                                    <input type="text" class="form-control mb-3" name="name" id="agencyName"
                                        placeholder="Agency Name" required>

                                    <input type="email" class="form-control mb-3" name="email" id="agencyEmail"
                                        placeholder="Agency Email" required>

                                    <input type="text" class="form-control mb-3" name="phone" id="agencyPhone"
                                        placeholder="Phone" required>

                                    <textarea class="form-control mb-3" rows="3" name="address" id="agencyAddress"
                                        placeholder="Agency Address" required></textarea>

                                    <button class="btn btn-primary" type="submit">

                                        <i class="fa fa-save"></i>

                                        Save Changes

                                    </button>

                                </form>

                            </div>
                            <!-- SECURITY -->
                            <div class="tab-pane fade" id="security">

                                <div class="settings-card">

                                    <h5 class="mb-3">Change Password</h5>

                                    <form id="passwordForm">

                                        <input type="password" name="current_password" class="form-control mb-3"
                                            placeholder="Current Password" required>

                                        <input type="password" name="new_password" class="form-control mb-3"
                                            placeholder="New Password" required>

                                        <input type="password" name="confirm_password" class="form-control mb-3"
                                            placeholder="Confirm Password" required>

                                        <button class="btn btn-primary" type="submit">

                                            <i class="fa fa-key"></i>

                                            Update Password

                                        </button>

                                    </form>

                                    <hr>

                                    <h5 class="mb-3">
                                        Two Factor Authentication
                                    </h5>

                                    <label class="switch">

                                        <input type="checkbox" id="twoFactor">

                                        <span class="slider"></span>

                                    </label>

                                </div>

                            </div>

                            <!-- PAYMENTS -->

                            <div class="tab-pane fade" id="payments">

                                <div class="settings-card">

                                    <h5 class="mb-3">
                                        Payment Methods
                                    </h5>

                                    <div class="d-flex justify-content-between mb-3">

                                        <span>
                                            MTN Mobile Money
                                        </span>

                                        <label class="switch">

                                            <input type="checkbox" id="mtn">

                                            <span class="slider"></span>

                                        </label>

                                    </div>

                                    <div class="d-flex justify-content-between mb-3">

                                        <span>
                                            Orange Money
                                        </span>

                                        <label class="switch">

                                            <input type="checkbox" id="orange">

                                            <span class="slider"></span>

                                        </label>

                                    </div>

                                    <div class="d-flex justify-content-between mb-3">

                                        <span>
                                            Bank Card
                                        </span>

                                        <label class="switch">

                                            <input type="checkbox" id="card">

                                            <span class="slider"></span>

                                        </label>

                                    </div>

                                    <button class="btn btn-primary" id="savePayments">

                                        <i class="fa fa-save"></i>

                                        Save Payment Settings

                                    </button>

                                </div>

                            </div>

                            <!-- NOTIFICATIONS -->

                            <div class="tab-pane fade" id="notifications">

                                <div class="settings-card">

                                    <h5 class="mb-3">
                                        Notifications
                                    </h5>

                                    <div class="form-check mb-2">

                                        <input class="form-check-input" type="checkbox" id="emailBooking">

                                        <label class="form-check-label">

                                            Email for New Bookings

                                        </label>

                                    </div>

                                    <div class="form-check mb-2">

                                        <input class="form-check-input" type="checkbox" id="smsBooking">

                                        <label class="form-check-label">

                                            SMS for New Bookings

                                        </label>

                                    </div>

                                    <div class="form-check mb-3">

                                        <input class="form-check-input" type="checkbox" id="dailyReport">

                                        <label class="form-check-label">

                                            Daily Revenue Report

                                        </label>

                                    </div>

                                    <button class="btn btn-primary" id="saveNotifications">

                                        <i class="fa fa-save"></i>

                                        Save Notification Settings

                                    </button>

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
        if (typeof API_URL === "undefined") { var API_URL = "api/"; }
        let agency = {};

        $(document).ready(function () {

            loadAgencySettings();

            $("#logoUpload").change(previewLogo);

            $("#profileForm").submit(updateProfile);

            $("#passwordForm").submit(changePassword);

        });
        function loadAgencySettings() {

            $.ajax({

                url: API_URL + "get-agency-settings.php",

                method: "GET",

                dataType: "json",

                success: function (data) {

                    agency = data;

                    $("#agencyName").val(data.name);
                    $("#agencyEmail").val(data.email);
                    $("#agencyPhone").val(data.phone);
                    $("#agencyAddress").val(data.address);

                    if (data.logo) {
                        $("#logoPreview").attr(
                            "src",
                            "uploads/" + data.logo
                        );
                    }

                    $("#mtn").prop("checked", data.mtn == 1);
                    $("#orange").prop("checked", data.orange == 1);
                    $("#card").prop("checked", data.card == 1);

                    $("#emailBooking").prop("checked", data.email_booking == 1);
                    $("#smsBooking").prop("checked", data.sms_booking == 1);
                    $("#dailyReport").prop("checked", data.daily_report == 1);

                    $("#twoFactor").prop("checked", data.two_factor == 1);

                }

            });

        }

        function previewLogo() {

            let reader = new FileReader();

            reader.onload = function (e) {

                $("#logoPreview").attr("src", e.target.result);

            };

            reader.readAsDataURL(this.files[0]);

        }

        function updateProfile(e) {

            e.preventDefault();

            let formData = new FormData($("#profileForm")[0]);

            $.ajax({

                url: API_URL + "update-agency-profile.php",

                method: "POST",

                data: formData,

                processData: false,

                contentType: false,

                dataType: "json",

                success: function (res) {

                    alert(res.message);

                    loadAgencySettings();

                    addActivity("Agency profile updated");

                },

                error: function () {

                    alert("Unable to update profile.");

                }

            });

        }

        function changePassword(e) {

            e.preventDefault();

            $.ajax({

                url: API_URL + "change-password.php",

                method: "POST",

                data: $("#passwordForm").serialize(),

                dataType: "json",

                success: function (res) {

                    alert(res.message);

                    if (res.success) {

                        $("#passwordForm")[0].reset();

                    }

                }

            });

        }
        // SAVE PAYMENT SETTINGS
        $("#savePayments").click(function () {

            $.ajax({

                url: API_URL + "update-payment-settings.php",

                method: "POST",

                dataType: "json",

                data: {

                    mtn: $("#mtn").is(":checked") ? 1 : 0,
                    orange: $("#orange").is(":checked") ? 1 : 0,
                    card: $("#card").is(":checked") ? 1 : 0

                },

                success: function (res) {

                    alert(res.message);

                    addActivity("Payment settings updated");

                }

            });

        });


        // SAVE NOTIFICATION SETTINGS
        $("#saveNotifications").click(function () {

            $.ajax({

                url: API_URL + "update-notification-settings.php",

                method: "POST",

                dataType: "json",

                data: {

                    email_booking: $("#emailBooking").is(":checked") ? 1 : 0,
                    sms_booking: $("#smsBooking").is(":checked") ? 1 : 0,
                    daily_report: $("#dailyReport").is(":checked") ? 1 : 0

                },

                success: function (res) {

                    alert(res.message);

                    addActivity("Notification settings updated");

                }

            });

        });


        // TWO FACTOR AUTHENTICATION
        $("#twoFactor").change(function () {

            $.ajax({

                url: API_URL + "toggle-2fa.php",

                method: "POST",

                dataType: "json",

                data: {

                    enabled: $(this).is(":checked") ? 1 : 0

                },

                success: function (res) {

                    alert(res.message);

                    addActivity("Two-factor authentication updated");

                }

            });

        });


        // ACTIVITY LOG
        function addActivity(text) {

            $.ajax({

                url: API_URL + "add-activity.php",

                method: "POST",

                data: {
                    text: text,
                    user_type: "agency"
                }

            });

        }


        // LOGOUT
        function logout() {

            if (confirm("Logout now?")) {

                window.location.href = "logout.php";

            }

        }
    </script>

<script src="errors.js?v=3"></script>
</body>

</html>