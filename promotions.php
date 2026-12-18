<?php
require_once __DIR__ . "/session.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "agency") {
    header("Location: login.php?redirect=promotions.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Promos and Waiting List | B-TICKET</title>
<link href="vendor/css/bootstrap.min.css" rel="stylesheet">
<link href="vendor/fontawesome/css/all.min.css" rel="stylesheet">
<style>
body{background:#f4f7fb}
.top{background:linear-gradient(135deg,#0a2c66,#0d6efd);color:#fff;padding:18px 0 56px}
.wrap{max-width:860px;margin:-40px auto 40px}
.panel{background:#fff;border-radius:16px;box-shadow:0 4px 16px rgba(0,0,0,.09);padding:18px;margin-bottom:18px}
.panel h2{font-size:16px;font-weight:700;color:#0a2c66;margin-bottom:12px}
.code{font-family:ui-monospace,Menlo,Consolas,monospace;font-weight:700;font-size:17px;color:#0a2c66}
.item{border:1px solid #e3e8f0;border-radius:12px;padding:12px 14px;margin-bottom:10px}
.item.off{opacity:.6}
.nav-pills .nav-link{border-radius:999px;font-weight:600}
</style>
</head>
<body>
<div class="top">
  <div class="container" style="max-width:860px">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
      <h1 class="h4 m-0"><i class="fa fa-tags"></i> Promos and waiting list</h1>
      <a href="agency-admin-dashboard.php" class="btn btn-outline-light btn-sm"><i class="fa fa-arrow-left"></i> Dashboard</a>
    </div>
  </div>
</div>

<div class="container wrap">
  <ul class="nav nav-pills mb-3 gap-2" id="tabs">
    <li class="nav-item"><button class="nav-link active" data-tab="promos" type="button"><i class="fa fa-tags"></i> Promo codes</button></li>
    <li class="nav-item"><button class="nav-link" data-tab="wait" type="button"><i class="fa fa-user-clock"></i> Waiting list <span class="badge bg-light text-dark" id="waitCount">0</span></button></li>
  </ul>

  <div id="promosTab">
    <div class="panel">
      <h2>New promo code</h2>
      <form id="promoForm" class="row g-2" autocomplete="off">
        <div class="col-6 col-md-3"><label class="form-label small mb-1">Code</label>
          <input name="code" class="form-control text-uppercase" maxlength="30" placeholder="NOEL10" required></div>
        <div class="col-6 col-md-3"><label class="form-label small mb-1">Type</label>
          <select name="discount_type" class="form-select"><option value="percent">Percent (%)</option><option value="fixed">Fixed (XAF per seat)</option></select></div>
        <div class="col-6 col-md-3"><label class="form-label small mb-1">Value</label>
          <input name="discount_value" type="number" min="1" class="form-control" placeholder="10" required></div>
        <div class="col-6 col-md-3"><label class="form-label small mb-1">Max uses (optional)</label>
          <input name="max_uses" type="number" min="1" class="form-control" placeholder="Unlimited"></div>
        <div class="col-6"><label class="form-label small mb-1">Valid from (optional)</label>
          <input name="valid_from" type="date" class="form-control"></div>
        <div class="col-6"><label class="form-label small mb-1">Valid until (optional)</label>
          <input name="valid_until" type="date" class="form-control"></div>
        <div class="col-12"><button class="btn btn-primary" type="submit"><i class="fa fa-plus"></i> Create code</button>
          <span class="text-muted small ms-2">Works only on your agency's trips.</span></div>
      </form>
      <div id="promoMsg" class="mt-2"></div>
    </div>
    <div class="panel"><h2>Your codes</h2><div id="promoList"><div class="text-center text-muted py-3"><div class="spinner-border spinner-border-sm"></div></div></div></div>
  </div>

  <div id="waitTab" style="display:none">
    <div class="panel">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="m-0">People waiting for a seat</h2>
        <button class="btn btn-outline-primary btn-sm" id="waitReload" type="button"><i class="fa fa-rotate"></i></button>
      </div>
      <p class="text-muted small">When a trip is full, passengers can leave their number. Call them if a seat is freed, then mark them contacted.</p>
      <div id="waitList"><div class="text-center text-muted py-3"><div class="spinner-border spinner-border-sm"></div></div></div>
    </div>
  </div>
</div>

<script src="esc.js"></script>
<script src="errors.js?v=3"></script>
<script>
(function () {
  function post(url, data) {
    return fetch(url, { method: "POST", credentials: "same-origin", headers: { "Content-Type": "application/x-www-form-urlencoded" }, body: new URLSearchParams(data).toString() })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { j._status = r.status; return j; }); });
  }
  function get(url) {
    return fetch(url, { credentials: "same-origin" }).then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { s: r.status, j: j }; }); });
  }
  function money(n) { return Number(n).toLocaleString("en-US"); }

  /* ---- tabs ---- */
  document.getElementById("tabs").addEventListener("click", function (e) {
    var b = e.target.closest("button[data-tab]"); if (!b) return;
    document.querySelectorAll("#tabs .nav-link").forEach(function (x) { x.classList.toggle("active", x === b); });
    document.getElementById("promosTab").style.display = b.dataset.tab === "promos" ? "" : "none";
    document.getElementById("waitTab").style.display = b.dataset.tab === "wait" ? "" : "none";
  });

  /* ---- promo codes ---- */
  function loadPromos() {
    var el = document.getElementById("promoList");
    get("api/promo-manage.php").then(function (r) {
      if (r.s !== 200) { el.innerHTML = '<div class="alert alert-warning mb-0">' + esc(r.j.error || "Could not load codes.") + "</div>"; return; }
      var rows = r.j;
      if (!rows.length) { el.innerHTML = '<div class="text-muted">No promo codes yet.</div>'; return; }
      el.innerHTML = rows.map(function (p) {
        var off = p.discount_type === "percent" ? p.discount_value + "% off" : money(p.discount_value) + " XAF off per seat";
        var when = (p.valid_from ? "from " + esc(p.valid_from) + " " : "") + (p.valid_until ? "until " + esc(p.valid_until) : (p.valid_from ? "" : "no end date"));
        var uses = p.used_count + (p.max_uses ? " / " + p.max_uses : "") + " used";
        return '<div class="item' + (Number(p.is_active) ? "" : " off") + '"><div class="d-flex justify-content-between flex-wrap gap-2">' +
          '<div><span class="code">' + esc(p.code) + '</span> <span class="badge ' + (Number(p.is_active) ? "bg-success" : "bg-secondary") + '">' + (Number(p.is_active) ? "Active" : "Paused") + '</span>' +
          '<div class="small text-muted mt-1">' + esc(off) + " &bull; " + when + " &bull; " + esc(uses) + "</div></div>" +
          '<div class="d-flex gap-2 align-items-start"><button class="btn btn-sm btn-outline-secondary" data-toggle="' + p.id + '">' + (Number(p.is_active) ? "Pause" : "Activate") + '</button>' +
          '<button class="btn btn-sm btn-outline-danger" data-del="' + p.id + '"><i class="fa fa-trash"></i></button></div></div></div>';
      }).join("");
    });
  }
  document.getElementById("promoForm").addEventListener("submit", function (e) {
    e.preventDefault();
    var f = e.target, msg = document.getElementById("promoMsg");
    post("api/promo-manage.php", Object.assign({ action: "create" }, Object.fromEntries(new FormData(f)))).then(function (j) {
      if (j.success) { msg.innerHTML = '<div class="alert alert-success py-2 mb-0">' + esc(j.message) + "</div>"; f.reset(); loadPromos(); }
      else msg.innerHTML = '<div class="alert alert-danger py-2 mb-0">' + esc(j.error || j.message || "Could not create the code.") + "</div>";
    });
  });
  document.getElementById("promoList").addEventListener("click", function (e) {
    var t = e.target.closest("[data-toggle]"), d = e.target.closest("[data-del]");
    if (t) post("api/promo-manage.php", { action: "toggle", id: t.dataset.toggle }).then(loadPromos);
    if (d && confirm("Delete this promo code?")) post("api/promo-manage.php", { action: "delete", id: d.dataset.del }).then(loadPromos);
  });

  /* ---- waiting list ---- */
  function loadWait() {
    var el = document.getElementById("waitList");
    get("api/waitlist-manage.php").then(function (r) {
      if (r.s !== 200) { el.innerHTML = '<div class="alert alert-warning mb-0">' + esc(r.j.error || "Could not load the list.") + "</div>"; return; }
      var rows = r.j;
      document.getElementById("waitCount").textContent = rows.filter(function (x) { return x.status === "Waiting"; }).length;
      if (!rows.length) { el.innerHTML = '<div class="text-muted">Nobody is waiting right now.</div>'; return; }
      el.innerHTML = rows.map(function (w) {
        var free = Number(w.seats_free);
        return '<div class="item' + (w.status === "Contacted" ? " off" : "") + '"><div class="d-flex justify-content-between flex-wrap gap-2">' +
          "<div><b>" + esc(w.full_name) + "</b> &bull; " + w.seats_wanted + " seat(s)" +
          '<div><a href="tel:' + esc(w.phone) + '">' + esc(w.phone) + "</a></div>" +
          '<div class="small text-muted">' + esc(w.from_city) + " &rarr; " + esc(w.to_city) + " &bull; " + esc(w.travel_date) + " " + esc(String(w.departure_time).slice(0, 5)) + "</div>" +
          (free > 0 ? '<div class="small text-success fw-bold">' + free + " seat(s) free now - call them!</div>" : "") + "</div>" +
          '<div class="d-flex gap-2 align-items-start">' +
          (w.status === "Waiting" ? '<button class="btn btn-sm btn-success" data-contacted="' + w.id + '"><i class="fa fa-phone"></i> Contacted</button>' : '<span class="badge bg-secondary">Contacted</span>') +
          '<button class="btn btn-sm btn-outline-danger" data-remove="' + w.id + '"><i class="fa fa-xmark"></i></button></div></div></div>';
      }).join("");
    });
  }
  document.getElementById("waitList").addEventListener("click", function (e) {
    var c = e.target.closest("[data-contacted]"), d = e.target.closest("[data-remove]");
    if (c) post("api/waitlist-manage.php", { action: "contacted", id: c.dataset.contacted }).then(loadWait);
    if (d && confirm("Remove this person from the list?")) post("api/waitlist-manage.php", { action: "remove", id: d.dataset.remove }).then(loadWait);
  });
  document.getElementById("waitReload").addEventListener("click", loadWait);

  loadPromos(); loadWait();
})();
</script>
</body>
</html>
