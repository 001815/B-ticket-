<?php
require_once __DIR__ . "/session.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "passenger") {
    header("Location: login.php?redirect=my-tickets.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>My Tickets | B-TICKET</title>
<link href="vendor/css/bootstrap.min.css" rel="stylesheet">
<link href="vendor/fontawesome/css/all.min.css" rel="stylesheet">
<style>
body{background:#f4f7fb}
.page-head{background:linear-gradient(135deg,#0a2c66,#0d6efd);color:#fff;padding:26px 0 70px}
.wrap{max-width:820px;margin:-48px auto 40px}
.tabs-bar{background:#fff;border-radius:14px;box-shadow:0 4px 16px rgba(0,0,0,.1);padding:8px;display:flex;gap:6px;margin-bottom:18px}
.tabs-bar button{flex:1;border:0;background:transparent;border-radius:10px;padding:10px 6px;font-weight:600;color:#55657d}
.tabs-bar button.active{background:#0d6efd;color:#fff}
.tabs-bar .n{font-size:12px;opacity:.85;margin-left:4px}
.tk{background:#fff;border-radius:16px;box-shadow:0 3px 14px rgba(0,0,0,.08);padding:18px 20px;margin-bottom:14px;border-left:5px solid #0d6efd}
.tk.cancelled{border-left-color:#dc3545;opacity:.8}
.tk.past{border-left-color:#8a94a6}
.route{font-size:19px;font-weight:700;color:#0a2c66}
.meta{color:#5d6b82;font-size:14px}
.ref{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:13px;color:#495057;background:#eef2f8;border-radius:6px;padding:2px 8px}
.empty{background:#fff;border-radius:16px;padding:40px 20px;text-align:center;color:#6c757d}
.star{cursor:pointer;font-size:30px;color:#c5cbd6}
.star.on{color:#f5a623}
</style>
<link rel="manifest" href="manifest.json">
<meta name="theme-color" content="#0a2c66">
<link rel="icon" type="image/png" href="assets/icons/icon-192.png">
<link rel="apple-touch-icon" href="assets/icons/icon-192.png">
</head>
<body>
<?php include __DIR__ . "/account-bar.php"; ?>

<div class="page-head">
    <div class="container" style="max-width:820px">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h1 class="h3 m-0"><i class="fa fa-ticket"></i> My Tickets</h1>
            <div class="d-flex gap-2">
                <a href="index.php" class="btn btn-light btn-sm"><i class="fa fa-magnifying-glass"></i> Book a trip</a>
                <a href="profile.php" class="btn btn-outline-light btn-sm"><i class="fa fa-user"></i> Profile</a>
            </div>
        </div>
    </div>
</div>

<div class="container wrap">
    <div class="tabs-bar" id="tabs">
        <button class="active" data-tab="upcoming">Upcoming<span class="n" id="nUpcoming"></span></button>
        <button data-tab="past">Past<span class="n" id="nPast"></span></button>
        <button data-tab="cancelled">Cancelled<span class="n" id="nCancelled"></span></button>
    </div>
    <div id="list"><div class="empty"><div class="spinner-border text-primary"></div></div></div>
</div>

<!-- Review modal -->
<div class="modal fade" id="reviewModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Rate your trip</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2 text-muted" id="reviewLabel"></div>
                <div class="mb-3" id="stars"><i class="fa fa-star star" data-v="1"></i> <i class="fa fa-star star" data-v="2"></i> <i class="fa fa-star star" data-v="3"></i> <i class="fa fa-star star" data-v="4"></i> <i class="fa fa-star star" data-v="5"></i></div>
                <textarea id="reviewText" class="form-control" rows="3" maxlength="500" placeholder="Tell others about the trip (optional)"></textarea>
                <div class="text-danger small mt-2" id="reviewErr"></div>
            </div>
            <div class="modal-footer"><button class="btn btn-primary" id="reviewSend">Send review</button></div>
        </div>
    </div>
</div>

<script src="vendor/js/bootstrap.bundle.min.js"></script>
<script src="esc.js"></script>
<script>
(function () {
    var all = [], tab = "upcoming", reviewId = null, rating = 0;

    function kind(b) {
        if (b.status === "Cancelled") return "cancelled";
        var dep = new Date(String(b.departure_time).replace(" ", "T"));
        return (!isNaN(dep) && dep < new Date()) ? "past" : "upcoming";
    }
    function money(n) { return Number(n).toLocaleString("en-US") + " XAF"; }
    function niceDate(s) {
        var d = new Date(s.replace(" ", "T"));
        if (isNaN(d)) return s;
        return d.toLocaleDateString("en-GB", { weekday: "short", day: "numeric", month: "short", year: "numeric" }) + " at " +
               d.toLocaleTimeString("en-GB", { hour: "2-digit", minute: "2-digit" });
    }
    function badge(b) {
        var k = kind(b);
        if (k === "cancelled") return '<span class="badge bg-danger">Cancelled</span>';
        if (b.status === "Pending") return '<span class="badge bg-warning text-dark">Pending</span>';
        return k === "past" ? '<span class="badge bg-secondary">Completed</span>' : '<span class="badge bg-success">Confirmed</span>';
    }
    function render() {
        var counts = { upcoming: 0, past: 0, cancelled: 0 };
        all.forEach(function (b) { counts[kind(b)]++; });
        document.getElementById("nUpcoming").textContent = counts.upcoming ? "(" + counts.upcoming + ")" : "";
        document.getElementById("nPast").textContent = counts.past ? "(" + counts.past + ")" : "";
        document.getElementById("nCancelled").textContent = counts.cancelled ? "(" + counts.cancelled + ")" : "";

        var rows = all.filter(function (b) { return kind(b) === tab; });
        if (tab === "upcoming") rows.sort(function (a, b) { return a.departure_time < b.departure_time ? -1 : 1; });
        var el = document.getElementById("list");
        if (!rows.length) {
            var msg = { upcoming: "You have no upcoming trips.", past: "No past trips yet.", cancelled: "No cancelled tickets." }[tab];
            el.innerHTML = '<div class="empty"><i class="fa fa-ticket fa-2x mb-2"></i><div>' + msg + '</div>' +
                (tab === "upcoming" ? '<a class="btn btn-primary mt-3" href="index.php">Find a trip</a>' : "") + '</div>';
            return;
        }
        el.innerHTML = rows.map(function (b) {
            var k = kind(b), buttons = "";
            if (b.status !== "Cancelled") buttons += '<a class="btn btn-sm btn-primary" href="confirmation.php?booking=' + b.id + '"><i class="fa fa-qrcode"></i> View / print ticket</a> ';
            if (k === "upcoming" && b.status === "Confirmed") buttons += '<button class="btn btn-sm btn-outline-danger" data-cancel="' + b.id + '"><i class="fa fa-xmark"></i> Cancel</button> ';
            if (k !== "upcoming" || b.status === "Cancelled") buttons += '<a class="btn btn-sm btn-outline-primary" href="index.php?from=' + encodeURIComponent(b.from_city) + '&to=' + encodeURIComponent(b.to_city) + '"><i class="fa fa-rotate-right"></i> Book again</a> ';
            if (b.can_review) buttons += '<button class="btn btn-sm btn-outline-warning" data-review="' + b.id + '"><i class="fa fa-star"></i> Rate trip</button>';
            else if (b.reviewed) buttons += '<small class="text-muted"><i class="fa fa-circle-check text-success"></i> Reviewed</small>';
            return '<div class="tk ' + k + '">' +
                '<div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">' +
                    '<div><div class="route">' + esc(b.from_city) + ' <i class="fa fa-arrow-right-long mx-1"></i> ' + esc(b.to_city) + '</div>' +
                    '<div class="meta">' + esc(b.agency || "") + '</div></div>' + badge(b) +
                '</div>' +
                '<div class="meta mt-2"><i class="fa fa-calendar-day"></i> ' + esc(niceDate(b.departure_time)) +
                    ' &nbsp; <i class="fa fa-chair"></i> Seat <b>' + esc(b.seat) + '</b> &nbsp; <i class="fa fa-money-bill"></i> ' + money(b.amount) + '</div>' +
                '<div class="mt-2"><span class="ref">' + esc(b.reference) + '</span></div>' +
                '<div class="mt-3 d-flex gap-2 flex-wrap align-items-center">' + buttons + '</div></div>';
        }).join("");
    }
    function load() {
        fetch("api/get-my-bookings.php?limit=100", { credentials: "same-origin" })
            .then(function (r) {
                if (r.status === 401) { location.href = "login.php?redirect=my-tickets.php"; throw 0; }
                if (!r.ok) throw new Error("HTTP " + r.status);
                return r.json();
            })
            .then(function (rows) { all = rows; render(); })
            .catch(function (e) {
                if (e === 0) return;
                document.getElementById("list").innerHTML = '<div class="empty text-danger"><i class="fa fa-triangle-exclamation fa-2x mb-2"></i><div>Could not load your tickets. Please refresh the page.</div></div>';
            });
    }

    document.getElementById("tabs").addEventListener("click", function (e) {
        var b = e.target.closest("button[data-tab]"); if (!b) return;
        tab = b.dataset.tab;
        document.querySelectorAll("#tabs button").forEach(function (x) { x.classList.toggle("active", x === b); });
        render();
    });

    document.getElementById("list").addEventListener("click", function (e) {
        var c = e.target.closest("[data-cancel]"), r = e.target.closest("[data-review]");
        if (c) {
            if (!confirm("Cancel this ticket? This cannot be undone and there is no refund.")) return;
            c.disabled = true;
            fetch("api/cancel-my-booking.php", { method: "POST", credentials: "same-origin",
                headers: { "Content-Type": "application/x-www-form-urlencoded" }, body: "booking_id=" + encodeURIComponent(c.dataset.cancel) })
                .then(function (x) { return x.json().catch(function () { return {}; }); })
                .then(function (res) { alert(res.message || res.error || "Done."); load(); })
                .catch(function () { alert("Could not cancel the ticket. Please try again."); c.disabled = false; });
        }
        if (r) {
            var b = all.filter(function (x) { return String(x.id) === r.dataset.review; })[0];
            reviewId = r.dataset.review; rating = 0;
            document.getElementById("reviewLabel").textContent = b ? b.from_city + " → " + b.to_city : "";
            document.getElementById("reviewText").value = ""; document.getElementById("reviewErr").textContent = "";
            document.querySelectorAll("#stars .star").forEach(function (s) { s.classList.remove("on"); });
            new bootstrap.Modal(document.getElementById("reviewModal")).show();
        }
    });
    document.getElementById("stars").addEventListener("click", function (e) {
        var s = e.target.closest(".star"); if (!s) return;
        rating = parseInt(s.dataset.v, 10);
        document.querySelectorAll("#stars .star").forEach(function (x) { x.classList.toggle("on", parseInt(x.dataset.v, 10) <= rating); });
    });
    document.getElementById("reviewSend").addEventListener("click", function () {
        var err = document.getElementById("reviewErr");
        if (!rating) { err.textContent = "Please choose a star rating."; return; }
        fetch("api/submit-review.php", { method: "POST", credentials: "same-origin",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: "booking_id=" + encodeURIComponent(reviewId) + "&rating=" + rating + "&comment=" + encodeURIComponent(document.getElementById("reviewText").value) })
            .then(function (x) { return x.json().catch(function () { return {}; }); })
            .then(function (res) {
                if (res.success) { bootstrap.Modal.getInstance(document.getElementById("reviewModal")).hide(); load(); }
                else err.textContent = res.message || res.error || "Could not send the review.";
            })
            .catch(function () { err.textContent = "Could not send the review. Please try again."; });
    });
    load();
})();
</script>
<script src="pwa.js"></script>
</body>
</html>
