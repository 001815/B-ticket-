<?php
require_once __DIR__ . "/session.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "agency") {
    header("Location: login.php?redirect=boarding.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Boarding Check | B-TICKET</title>
<link href="vendor/css/bootstrap.min.css" rel="stylesheet">
<link href="vendor/fontawesome/css/all.min.css" rel="stylesheet">
<style>
body{background:#f4f7fb}
.top{background:linear-gradient(135deg,#0a2c66,#0d6efd);color:#fff;padding:18px 0 56px}
.wrap{max-width:760px;margin:-40px auto 40px}
.panel{background:#fff;border-radius:16px;box-shadow:0 4px 16px rgba(0,0,0,.09);padding:18px;margin-bottom:18px}
.panel h2{font-size:16px;font-weight:700;color:#0a2c66;margin-bottom:12px}
#ref{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:20px;text-transform:uppercase;letter-spacing:.5px}
.res{border-radius:14px;padding:14px 16px;margin-top:12px;border:2px solid}
.res.ok{background:#e9f7ef;border-color:#198754}
.res.warn{background:#fff8e1;border-color:#f0ad00}
.res.bad{background:#fdecea;border-color:#dc3545}
.res.done{background:#eef2f8;border-color:#8a94a6}
.res .who{font-size:20px;font-weight:700}
.res .state{font-weight:700}
.trip{border:1px solid #e3e8f0;border-radius:12px;padding:12px 14px;margin-bottom:10px;cursor:pointer}
.trip:hover{border-color:#0d6efd}
.trip.today{border-left:5px solid #0d6efd}
.pl{border-top:1px solid #eef0f3;padding:9px 2px;display:flex;align-items:center;gap:10px}
.pl .seat{background:#0d6efd;color:#fff;border-radius:8px;min-width:46px;text-align:center;font-weight:700;padding:3px 0}
.pl.boarded .seat{background:#198754}
.pl .name{flex:1;min-width:0}
#cam{width:100%;border-radius:12px;background:#000;max-height:300px}
</style>
</head>
<body>

<div class="top">
    <div class="container" style="max-width:760px">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h1 class="h4 m-0"><i class="fa fa-clipboard-check"></i> Boarding check</h1>
            <a href="agency-admin-dashboard.php" class="btn btn-outline-light btn-sm"><i class="fa fa-arrow-left"></i> Dashboard</a>
        </div>
    </div>
</div>

<div class="container wrap">

    <div class="panel">
        <h2><i class="fa fa-ticket"></i> Check a ticket</h2>
        <form id="lookupForm" class="d-flex gap-2" autocomplete="off">
            <input id="ref" class="form-control form-control-lg" placeholder="TG-AB12CD-S1" maxlength="120" autocapitalize="characters" autofocus>
            <button class="btn btn-primary btn-lg" type="submit"><i class="fa fa-magnifying-glass"></i></button>
        </form>
        <div class="mt-2 d-flex gap-2 flex-wrap">
            <button class="btn btn-outline-primary btn-sm" id="scanBtn" type="button" style="display:none"><i class="fa fa-qrcode"></i> Scan QR code</button>
            <span class="text-muted small align-self-center">Type the reference printed on the ticket, or scan its QR code.</span>
        </div>
        <div id="camBox" class="mt-3" style="display:none">
            <video id="cam" playsinline muted></video>
            <button class="btn btn-sm btn-outline-secondary mt-2" id="stopScan" type="button">Close camera</button>
        </div>
        <div id="result"></div>
    </div>

    <div class="panel">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="m-0"><i class="fa fa-bus"></i> Departures (yesterday - tomorrow)</h2>
            <button class="btn btn-outline-primary btn-sm" id="reload"><i class="fa fa-rotate"></i></button>
        </div>
        <div id="trips" class="mt-3"><div class="text-center text-muted py-3"><div class="spinner-border spinner-border-sm"></div></div></div>
    </div>
</div>

<script src="esc.js"></script>
<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };
    var openTrip = null;

    function post(url, body) {
        return fetch(url, { method: "POST", credentials: "same-origin", headers: { "Content-Type": "application/x-www-form-urlencoded" }, body: body })
            .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { j._status = r.status; return j; }); });
    }
    function get(url) {
        return fetch(url, { credentials: "same-origin" }).then(function (r) {
            if (r.status === 401) { location.href = "login.php?redirect=boarding.php"; throw 0; }
            return r.json().then(function (j) { j._status = r.status; return j; });
        });
    }
    function toast(msg, bad) {
        var t = document.createElement("div");
        t.textContent = msg;
        t.style.cssText = "position:fixed;left:50%;bottom:24px;transform:translateX(-50%);z-index:9999;max-width:92vw;padding:12px 18px;border-radius:12px;color:#fff;font-weight:600;box-shadow:0 6px 18px rgba(0,0,0,.3);background:" + (bad ? "#dc3545" : "#198754");
        document.body.appendChild(t); setTimeout(function () { t.remove(); }, 3500);
    }
    var cls = { ok: "ok", wrong_day: "warn", unpaid: "warn", boarded: "done", cancelled: "bad", trip_cancelled: "bad" };
    var icon = { ok: "fa-circle-check text-success", wrong_day: "fa-triangle-exclamation text-warning", unpaid: "fa-triangle-exclamation text-warning", boarded: "fa-circle-check text-secondary", cancelled: "fa-circle-xmark text-danger", trip_cancelled: "fa-circle-xmark text-danger" };

    /* ---------- single ticket check ---------- */
    function lookup(text) {
        $("result").innerHTML = '<div class="text-center text-muted py-3"><div class="spinner-border spinner-border-sm"></div></div>';
        get("api/boarding-lookup.php?ref=" + encodeURIComponent(text)).then(function (res) {
            if (res.error) { $("result").innerHTML = '<div class="res bad"><i class="fa fa-circle-xmark text-danger"></i> ' + esc(res.error) + '</div>'; return; }
            if (!res.found) { $("result").innerHTML = '<div class="res bad"><i class="fa fa-circle-xmark text-danger"></i> <b>' + esc(res.message) + '</b></div>'; return; }
            var okIds = res.tickets.filter(function (t) { return t.state === "ok"; }).map(function (t) { return t.id; });
            var html = res.tickets.map(function (t) {
                var btn = "";
                if (t.state === "ok") btn = '<button class="btn btn-success" data-board="' + t.id + '"><i class="fa fa-check"></i> Board</button>';
                else if (t.state === "wrong_day") btn = '<button class="btn btn-warning" data-board="' + t.id + '" data-force="1">Board anyway</button>';
                else if (t.state === "boarded") btn = '<button class="btn btn-outline-secondary btn-sm" data-undo="' + t.id + '">Undo</button>';
                return '<div class="res ' + (cls[t.state] || "warn") + '">' +
                    '<div class="d-flex justify-content-between align-items-start gap-2 flex-wrap"><div><div class="who">' + esc(t.passenger) + '</div>' +
                    '<div class="text-muted">' + esc(t.route) + ' &bull; ' + esc(t.date) + ' ' + esc(t.time) + '</div>' +
                    '<div>Seat <b>' + esc(t.seat) + '</b> &bull; <span class="text-muted">' + esc(t.phone) + '</span></div></div><div>' + btn + '</div></div>' +
                    '<div class="state mt-2"><i class="fa ' + (icon[t.state] || "") + '"></i> ' + esc(t.message) + '</div></div>';
            }).join("");
            if (okIds.length > 1) html += '<button class="btn btn-success w-100 mt-3" data-board-all="' + okIds.join(",") + '"><i class="fa fa-check-double"></i> Board all ' + okIds.length + ' seats</button>';
            $("result").innerHTML = html;
        }).catch(function (e) { if (e !== 0) $("result").innerHTML = '<div class="res bad">Could not check the ticket. Check your connection.</div>'; });
    }
    $("lookupForm").addEventListener("submit", function (e) { e.preventDefault(); var v = $("ref").value.trim(); if (v) lookup(v); });

    /* ---------- boarding actions (result cards and passenger lists) ---------- */
    document.addEventListener("click", function (e) {
        var b = e.target.closest("[data-board],[data-undo],[data-board-all]"); if (!b) return;
        var ids = b.dataset.boardAll ? b.dataset.boardAll.split(",") : [b.dataset.board || b.dataset.undo];
        var undo = b.dataset.undo !== undefined;
        if (b.dataset.force && !confirm("This ticket is not for today. Board this passenger anyway?")) return;
        b.disabled = true;
        post("api/boarding-mark.php", ids.map(function (i) { return "booking_ids[]=" + encodeURIComponent(i); }).join("&") +
             "&action=" + (undo ? "undo" : "board") + (b.dataset.force ? "&force=1" : ""))
            .then(function (res) {
                toast(res.message || res.error || "Done.", !res.success);
                if ($("ref").value.trim() && b.closest("#result")) lookup($("ref").value.trim());
                loadTrips();
            }).catch(function () { toast("Could not save. Check your connection.", true); b.disabled = false; });
    });

    /* ---------- departures + passenger lists ---------- */
    function loadTrips() {
        get("api/boarding-trips.php").then(function (rows) {
            if (rows.error) { $("trips").innerHTML = '<div class="alert alert-warning mb-0">' + esc(rows.error) + '</div>'; return; }
            if (!rows.length) { $("trips").innerHTML = '<div class="text-muted text-center py-3">No departures yesterday, today or tomorrow.</div>'; return; }
            $("trips").innerHTML = rows.map(function (t) {
                var pct = t.booked ? Math.round(t.boarded * 100 / t.booked) : 0;
                return '<div class="trip ' + (t.is_today ? "today" : "") + '" data-trip="' + t.id + '">' +
                    '<div class="d-flex justify-content-between gap-2 flex-wrap"><div class="fw-bold">' + esc(t.route) + '</div>' +
                    '<div class="text-muted">' + (t.is_today ? "<b>Today</b>" : esc(t.date)) + ' &bull; ' + esc(t.time) + '</div></div>' +
                    '<div class="text-muted small">' + esc(t.bus) + '</div>' +
                    '<div class="progress mt-2" style="height:8px"><div class="progress-bar bg-success" style="width:' + pct + '%"></div></div>' +
                    '<div class="small mt-1"><b>' + t.boarded + '</b> of <b>' + t.booked + '</b> booked passengers boarded &bull; ' + t.seats + ' seats</div>' +
                    '<div class="plist" id="pl' + t.id + '" style="display:none"></div></div>';
            }).join("");
            if (openTrip) showPassengers(openTrip, true);
        }).catch(function (e) { if (e !== 0) $("trips").innerHTML = '<div class="text-danger text-center py-3">Could not load departures.</div>'; });
    }
    function showPassengers(id, keep) {
        var box = $("pl" + id); if (!box) return;
        if (!keep && box.style.display === "block") { box.style.display = "none"; openTrip = null; return; }
        document.querySelectorAll(".plist").forEach(function (x) { x.style.display = "none"; });
        openTrip = id; box.style.display = "block";
        box.innerHTML = '<div class="text-center py-2"><div class="spinner-border spinner-border-sm"></div></div>';
        get("api/boarding-passengers.php?trip_id=" + id).then(function (rows) {
            if (!rows.length) { box.innerHTML = '<div class="text-muted small pt-2">No confirmed passengers yet.</div>'; return; }
            box.innerHTML = '<div class="mt-2">' + rows.map(function (p) {
                var btn = p.state === "boarded" ? '<button class="btn btn-outline-secondary btn-sm" data-undo="' + p.id + '">Undo</button>'
                        : p.state === "ok" ? '<button class="btn btn-success btn-sm" data-board="' + p.id + '">Board</button>'
                        : p.state === "wrong_day" ? '<button class="btn btn-warning btn-sm" data-board="' + p.id + '" data-force="1">Board</button>' : "";
                return '<div class="pl ' + (p.state === "boarded" ? "boarded" : "") + '"><div class="seat">' + esc(p.seat) + '</div>' +
                    '<div class="name"><div class="fw-semibold text-truncate">' + esc(p.passenger) + '</div><div class="small text-muted">' + esc(p.phone) + ' &bull; ' + esc(p.reference) + '</div></div>' + btn + '</div>';
            }).join("") + '</div>';
        });
    }
    $("trips").addEventListener("click", function (e) {
        if (e.target.closest("button")) return;
        var t = e.target.closest(".trip"); if (t && !e.target.closest(".plist")) showPassengers(t.dataset.trip);
    });
    $("reload").addEventListener("click", loadTrips);

    /* ---------- camera QR scan (only where the browser supports it) ---------- */
    var stream = null, timer = null;
    function stopScan() { clearInterval(timer); if (stream) stream.getTracks().forEach(function (t) { t.stop(); }); stream = null; $("camBox").style.display = "none"; }
    if ("BarcodeDetector" in window && navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
        $("scanBtn").style.display = "inline-block";
        $("scanBtn").addEventListener("click", function () {
            var det = new BarcodeDetector({ formats: ["qr_code"] });
            navigator.mediaDevices.getUserMedia({ video: { facingMode: "environment" } }).then(function (s) {
                stream = s; $("cam").srcObject = s; $("cam").play(); $("camBox").style.display = "block";
                timer = setInterval(function () {
                    det.detect($("cam")).then(function (codes) {
                        if (!codes.length) return;
                        stopScan(); $("ref").value = codes[0].rawValue; lookup(codes[0].rawValue);
                    }).catch(function () {});
                }, 400);
            }).catch(function () { toast("Camera not available. Type the reference instead.", true); });
        });
        $("stopScan").addEventListener("click", stopScan);
    }

    loadTrips();
})();
</script>
</body>
</html>
