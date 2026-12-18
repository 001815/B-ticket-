<?php
require_once __DIR__ . "/session.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | B-TICKET</title>

    <link href="vendor/css/bootstrap.min.css" rel="stylesheet">
    <link href="vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link href="styles.css" rel="stylesheet">

    <style>
        .profile-card {
            background: #fff;
            border-radius: 18px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, .08);
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #0d6efd;
        }

        .section-card {
            background: #fff;
            border-radius: 18px;
            padding: 20px;
            margin-top: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, .08);
        }

        .stat-box {
            text-align: center;
            padding: 18px;
            border-radius: 15px;
            background: #f8f9fa;
        }

        .stat-box h3 {
            color: #0d6efd;
            margin: 0;
        }

        .ticket-item {
            border-left: 4px solid #0d6efd;
            padding: 12px 15px;
            background: #fafafa;
            margin-bottom: 10px;
            border-radius: 8px;
        }
        .main-content{overflow-x:hidden}
    </style>

    <link rel="stylesheet" href="mobile-nav.css">
    <script src="mobile-nav.js" defer></script>
<link rel="manifest" href="manifest.json">
<meta name="theme-color" content="#0a2c66">
<link rel="icon" type="image/png" href="assets/icons/icon-192.png">
<link rel="apple-touch-icon" href="assets/icons/icon-192.png">
</head>

<body>

    <div class="wrapper">

        <!-- Sidebar -->

        <div class="sidebar">

            <img src="mylogo.png" width="180" class="mb-3 rounded">

            <div class="brand">
                <i class="fa-solid fa-bus"></i>
                B-TICKET
            </div>

            <a href="index.php">
                <i class="fa fa-home"></i>
                Home
            </a>

            <a href="index.php">
                <i class="fa fa-route"></i>
                Search Trips
            </a>

            <a href="my-tickets.php">
                <i class="fa fa-ticket"></i>
                My Bookings
            </a>

            <a href="profile.php" class="active">
                <i class="fa fa-user"></i>
                My Profile
            </a>

            <a href="#" onclick="logout()">
                <i class="fa fa-right-from-bracket"></i>
                Logout
            </a>

        </div>

        <!-- Main -->

        <div class="main-content">

            <div class="topbar d-flex justify-content-between align-items-center">

                <h4>
                    <i class="fa fa-user-circle text-primary"></i>
                    My Profile
                </h4>

            </div>

            <!-- Profile Card -->

            <div class="profile-card">

                <div class="row">

                    <div class="col-md-3 text-center">

                        <img src="assets/images/default-user.svg" id="profilePhoto" class="profile-avatar">

                        <br><br>

                        <input type="file" id="photo" accept="image/*" class="form-control">

                    </div>

                    <div class="col-md-9">

                        <form id="profileForm">

                            <div class="row">

                                <div class="col-md-6 mb-3">

                                    <label>Full Name</label>

                                    <input type="text" id="fullname" class="form-control" required>

                                </div>

                                <div class="col-md-6 mb-3">

                                    <label>Phone Number</label>

                                    <input type="tel" id="phone" class="form-control" required>

                                </div>

                                <div class="col-md-6 mb-3">

                                    <label>Email</label>

                                    <input type="email" id="email" class="form-control">

                                </div>

                                <div class="col-md-6 mb-3">

                                    <label>Gender</label>

                                    <select id="gender" class="form-select">

                                        <option>Male</option>

                                        <option>Female</option>

                                    </select>

                                </div>

                                <div class="col-12 mb-3">

                                    <label>Address</label>

                                    <textarea id="address" rows="3" class="form-control"></textarea>

                                </div>

                            </div>

                            <button class="btn btn-primary">

                                <i class="fa fa-save"></i>

                                Save Changes

                            </button>

                        </form>

                    </div>

                </div>

            </div>

            <!-- Statistics -->

            <div class="row mt-3">

                <div class="col-md-4">

                    <div class="stat-box">

                        <h3 id="totalBookings">0</h3>

                        Total Bookings

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="stat-box">

                        <h3 id="completedTrips">0</h3>

                        Completed Trips

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="stat-box">

                        <h3 id="cancelledTrips">0</h3>

                        Cancelled

                    </div>

                </div>

            </div>

            <!-- RECENT BOOKINGS -->

            <div class="section-card">

                <div class="d-flex justify-content-between align-items-center mb-3">

                    <h5>

                        <i class="fa fa-ticket text-primary"></i>

                        Recent Bookings

                    </h5>

                    <a href="my-tickets.php" class="btn btn-sm btn-outline-primary">

                        View All

                    </a>

                </div>

                <div id="recentBookings">

                    <div class="text-center text-muted">

                        Loading bookings...

                    </div>

                </div>

            </div>

            <!-- CHANGE PASSWORD -->

            <div class="section-card">

                <h5 class="mb-3">

                    <i class="fa fa-lock text-primary"></i>

                    Change Password

                </h5>

                <form id="passwordForm">

                    <div class="row">

                        <div class="col-md-4 mb-3">

                            <input type="password" id="currentPassword" class="form-control"
                                placeholder="Current Password" required>

                        </div>

                        <div class="col-md-4 mb-3">

                            <input type="password" id="newPassword" class="form-control" placeholder="New Password"
                                required>

                        </div>

                        <div class="col-md-4 mb-3">

                            <input type="password" id="confirmPassword" class="form-control"
                                placeholder="Confirm Password" required>

                        </div>

                    </div>

                    <button class="btn btn-success">

                        <i class="fa fa-key"></i>

                        Update Password

                    </button>

                </form>

            </div>

        </div>

    </div>

    <!-- REVIEW MODAL -->

    <div class="modal fade" id="reviewModal" tabindex="-1">

        <div class="modal-dialog">

            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">Rate Your Trip</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <p class="text-muted mb-3" id="reviewTripLabel"></p>

                    <label class="form-label d-block">Your Rating</label>

                    <div id="starRating" class="mb-3" style="font-size:28px;cursor:pointer;">
                        <i class="fa fa-star text-secondary" data-value="1"></i>
                        <i class="fa fa-star text-secondary" data-value="2"></i>
                        <i class="fa fa-star text-secondary" data-value="3"></i>
                        <i class="fa fa-star text-secondary" data-value="4"></i>
                        <i class="fa fa-star text-secondary" data-value="5"></i>
                    </div>

                    <label class="form-label">Comment (optional)</label>
                    <textarea id="reviewComment" class="form-control" rows="3" maxlength="500"
                        placeholder="How was your trip?"></textarea>

                </div>

                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary" onclick="submitReview()">Submit Review</button>
                </div>

            </div>

        </div>

    </div>

    <script src="jquery-3.7.1.min.js"></script>
<script src="esc.js"></script>

    <script src="vendor/js/bootstrap.bundle.min.js"></script>

    <script>

        if (typeof API_URL === "undefined") { var API_URL = "api/"; }

        $(document).ready(function () {

            loadProfile();

            loadStatistics();

            loadRecentBookings();

        });
        function loadProfile() {

            $.ajax({

                url: API_URL + "get-profile.php",

                method: "GET",

                dataType: "json",

                success: function (user) {

                    $("#fullname").val(user.fullname);

                    $("#phone").val(user.phone);

                    $("#email").val(user.email);

                    $("#gender").val(user.gender);

                    $("#address").val(user.address);

                    if (user.photo) {

                        $("#profilePhoto").attr("src", user.photo);

                    }

                }

            });

        }

        function loadStatistics() {

            $.ajax({

                url: API_URL + "get-profile-stats.php",

                method: "GET",

                dataType: "json",

                success: function (data) {

                    $("#totalBookings").text(data.total_bookings);

                    $("#completedTrips").text(data.completed);

                    $("#cancelledTrips").text(data.cancelled);

                }

            });

        }

        function loadRecentBookings() {

            $.ajax({

                url: API_URL + "get-my-bookings.php?limit=5",

                method: "GET",

                dataType: "json",

                success: function (bookings) {

                    if (bookings.length === 0) {

                        $("#recentBookings").html(

                            '<div class="text-center text-muted">No bookings found.</div>'

                        );

                        return;

                    }

                    let html = '';
                    let todayStr = new Date().toISOString().split("T")[0];

                    bookings.forEach(function (b) {

                        html += `

                <div class="ticket-item">

                    <div class="d-flex justify-content-between">

                        <div>

                            <strong>${esc(b.from_city)} → ${esc(b.to_city)}</strong><br>

                            <small>${b.departure_time}</small>

                        </div>

                        <div class="text-end">

                            <span class="badge bg-primary">${esc(b.seat)}</span><br>

                            <small>${esc(b.status)}</small>

                        </div>

                    </div>

                    ${b.can_review ? `
                    <div class="text-end mt-2">
                        <button class="btn btn-sm btn-outline-warning" onclick="openReviewModal(${b.id}, '${esc(b.from_city)} → ${esc(b.to_city)}')">
                            <i class="fa fa-star"></i> Rate this trip
                        </button>
                    </div>
                    ` : (b.reviewed ? `
                    <div class="text-end mt-2">
                        <small class="text-muted"><i class="fa fa-check-circle text-success"></i> Reviewed</small>
                    </div>
                    ` : "")}

                    ${b.status !== "Cancelled" ? `
                    <div class="text-end mt-2">
                        <a class="btn btn-sm btn-outline-primary" href="confirmation.php?booking=${b.id}">
                            <i class="fa fa-qrcode"></i> View ticket
                        </a>
                    </div>
                    ` : ""}

                    ${(b.status === "Confirmed" && b.travel_date >= todayStr) ? `
                    <div class="text-end mt-2">
                        <button class="btn btn-sm btn-outline-danger" onclick="cancelMyBooking(${b.id})">
                            <i class="fa fa-times-circle"></i> Cancel Booking
                        </button>
                    </div>
                    ` : ""}

                </div>

                `;

                    });

                    $("#recentBookings").html(html);

                }

            });

        }

        function cancelMyBooking(bookingId) {

            if (!confirm("Cancel this booking? This cannot be undone, and there is no refund.")) {
                return;
            }

            $.ajax({

                url: API_URL + "cancel-my-booking.php",

                method: "POST",

                dataType: "json",

                data: { booking_id: bookingId },

                success: function (res) {

                    alert(res.message);

                    if (res.success) {
                        loadRecentBookings();
                    }

                },

                error: function () {
                    alert("Could not cancel your booking. Please try again.");
                }

            });

        }

        // ================= REVIEWS =================

        let selectedRating = 0;
        let reviewBookingId = null;

        function openReviewModal(bookingId, tripLabel) {

            reviewBookingId = bookingId;
            selectedRating = 0;

            $("#reviewTripLabel").text(tripLabel);
            $("#reviewComment").val("");
            $("#starRating i").removeClass("text-warning").addClass("text-secondary");

            let modal = new bootstrap.Modal(document.getElementById("reviewModal"));
            modal.show();

        }

        $(document).on("click", "#starRating i", function () {

            selectedRating = $(this).data("value");

            $("#starRating i").each(function () {
                if ($(this).data("value") <= selectedRating) {
                    $(this).removeClass("text-secondary").addClass("text-warning");
                } else {
                    $(this).removeClass("text-warning").addClass("text-secondary");
                }
            });

        });

        function submitReview() {

            if (!selectedRating) {
                alert("Please select a star rating.");
                return;
            }

            $.ajax({

                url: API_URL + "submit-review.php",
                method: "POST",
                dataType: "json",
                data: {
                    booking_id: reviewBookingId,
                    rating: selectedRating,
                    comment: $("#reviewComment").val()
                },

                success: function (res) {

                    alert(res.message);

                    if (res.success) {
                        bootstrap.Modal.getInstance(document.getElementById("reviewModal")).hide();
                        loadRecentBookings();
                    }

                },

                error: function () {
                    alert("Could not submit your review. Please try again.");
                }

            });

        }

        // Profile photo preview
        $("#photo").change(function () {

            let reader = new FileReader();

            reader.onload = function (e) {

                $("#profilePhoto").attr("src", e.target.result);

            }

            reader.readAsDataURL(this.files[0]);

        });

        // Update profile
        $("#profileForm").submit(function (e) {

            e.preventDefault();

            let formData = new FormData();

            formData.append("fullname", $("#fullname").val());

            formData.append("phone", $("#phone").val());

            formData.append("email", $("#email").val());

            formData.append("gender", $("#gender").val());

            formData.append("address", $("#address").val());

            if ($("#photo")[0].files.length > 0) {

                formData.append("photo", $("#photo")[0].files[0]);

            }

            $.ajax({

                url: API_URL + "update-profile.php",

                method: "POST",

                data: formData,

                processData: false,

                contentType: false,

                success: function (res) {

                    alert(res.message);

                    loadProfile();

                }

            });

        });

        // Change password
        $("#passwordForm").submit(function (e) {

            e.preventDefault();

            if ($("#newPassword").val() !== $("#confirmPassword").val()) {

                alert("Passwords do not match.");

                return;

            }

            $.ajax({

                url: API_URL + "change-password.php",

                method: "POST",

                data: {

                    current_password: $("#currentPassword").val(),

                    new_password: $("#newPassword").val()

                },

                success: function (res) {

                    alert(res.message);

                    $("#passwordForm")[0].reset();

                }

            });

        });

        function logout() {

            $.ajax({

                url: API_URL + "logout.php",

                method: "POST",

                complete: function () {

                    window.location.href = "login.php";

                }

            });

        }

    </script>

<script src="errors.js?v=3"></script>
<script src="pwa.js"></script>
</body>

</html>