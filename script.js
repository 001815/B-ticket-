/* ===================================================
   B-TICKET SHARED SCRIPT
   assets/script.js
=================================================== */

const API_URL = "api/";
const APP_NAME = "B-TICKET";

/* ==========================
   AJAX HELPERS
========================== */

function apiGet(url, data = {}, success, error = null) {
    $.ajax({
        url: API_URL + url,
        method: "GET",
        data: data,
        dataType: "json",
        success: success,
        error: function(xhr) {
            console.error(xhr);

            if (error) {
                error(xhr);
            } else {
                showError("Unable to connect to server.");
            }
        }
    });
}

function apiPost(url, data = {}, success, error = null) {
    $.ajax({
        url: API_URL + url,
        method: "POST",
        data: data,
        dataType: "json",
        success: success,
        error: function(xhr) {
            console.error(xhr);

            if (error) {
                error(xhr);
            } else {
                showError("Server error.");
            }
        }
    });
}

/* ==========================
   LOADING
========================== */

function showLoading(id) {
    $("#" + id).html(`
        <div class="text-center py-4">
            <div class="spinner-border text-primary"></div>
            <p class="mt-2">Loading...</p>
        </div>
    `);
}

function hideLoading(id) {
    $("#" + id).hide();
}

/* ==========================
   ALERTS
========================== */

function showSuccess(msg) {
    alert(msg);
}

function showError(msg) {
    alert(msg);
}

function showConfirm(message) {
    return confirm(message);
}

/* ==========================
   FORM UTILITIES
========================== */

function clearForm(formID) {
    $("#" + formID)[0].reset();
}

function serializeForm(formID) {
    return $("#" + formID).serialize();
}

/* ==========================
   FORMATTERS
========================== */

function formatMoney(amount) {
    return "XAF " + Number(amount).toLocaleString();
}

function formatDate(date) {
    return new Date(date).toLocaleDateString();
}

function formatDateTime(date) {
    return new Date(date).toLocaleString();
}

/* ==========================
   SEARCH TABLE
========================== */

function searchTable(inputID, tableID) {

    $("#" + inputID).on("keyup", function() {

        let value = $(this).val().toLowerCase();

        $("#" + tableID + " tr").filter(function() {

            $(this).toggle(

                $(this).text().toLowerCase().indexOf(value) > -1

            );

        });

    });

}

/* ==========================
   ACTIVITY LOG
========================== */

function addActivity(text, user = "user") {

    $.post(API_URL + "add-activity.php", {

        text: text,

        user_type: user

    });

}

/* ==========================
   PROFILE PHOTO PREVIEW
========================== */

function previewImage(input, imageID) {

    let reader = new FileReader();

    reader.onload = function(e) {

        $("#" + imageID).attr("src", e.target.result);

    }

    reader.readAsDataURL(input.files[0]);

}

/* ==========================
   SESSION CHECK
========================== */

function checkLogin() {

    apiGet("check-session.php", {}, function(res) {

        if (!res.logged_in) {

            location.href = "login.html";

        }

    });

}

/* ==========================
   LOGOUT
========================== */

function logout() {

    if (!confirm("Logout from your account?"))

        return;

    apiPost("logout.php", {}, function() {

        location.href = "login.html";

    });

}

/* ==========================
   PRINT
========================== */

function printPage() {

    window.print();

}

/* ==========================
   SCROLL
========================== */

function scrollTopPage() {

    window.scrollTo({

        top: 0,

        behavior: "smooth"

    });

}

/* ==========================
   RANDOM TICKET NUMBER
========================== */

function generateTicketNo() {

    return "BT" +

        Date.now() +

        Math.floor(Math.random() * 999);

}

/* ==========================
   PHONE VALIDATION
========================== */

function validPhone(phone) {

    return /^[6][0-9]{8}$/.test(phone);

}

/* ==========================
   EMAIL VALIDATION
========================== */

function validEmail(email) {

    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);

}

/* ==========================
   PASSWORD STRENGTH
========================== */

function strongPassword(pass) {

    return pass.length >= 6;

}

/* ==========================
   DOCUMENT READY
========================== */

$(function(){

    console.log(APP_NAME + " Loaded");

});