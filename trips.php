<?php
require_once __DIR__ . "/session.php";
require_once __DIR__ . "/db.php";

$from = trim($_GET["from"] ?? "");
$to = trim($_GET["to"] ?? "");
$travelDate = trim($_GET["travel_date"] ?? "");
$passengers = (int) ($_GET["passengers"] ?? 1);

$trips = [];

if ($from && $to && $travelDate) {
    $stmt = $conn->prepare("
        SELECT
            trips.*,
            buses.plate_number, buses.bus_type, buses.total_seats,
            agencies.name AS agency_name, agencies.logo AS agency_logo,
            (SELECT COUNT(*) FROM bookings WHERE bookings.trip_id = trips.id AND bookings.status != 'Cancelled') AS booked
        FROM trips
        JOIN buses ON trips.bus_id = buses.id
        JOIN agencies ON trips.agency_id = agencies.id
        WHERE trips.from_city = ? AND trips.to_city = ? AND trips.travel_date = ? AND trips.status = 'Active'
          AND buses.status = 'Active' AND agencies.status = 'Active'
          AND TIMESTAMP(trips.travel_date, trips.departure_time) > NOW()
        ORDER BY trips.departure_time ASC
    ");
    $stmt->execute([$from, $to, $travelDate]);
    $trips = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Search Results | B-Ticket</title>

<link href="vendor/css/bootstrap.min.css" rel="stylesheet">
<link href="vendor/fontawesome/css/all.min.css" rel="stylesheet">
<link href="style.css" rel="stylesheet">

<style>

body{ background:#f4f7fb; }

.trip-card{
    background:#fff;
    border-radius:16px;
    box-shadow:0 4px 15px rgba(0,0,0,.08);
    padding:22px;
    margin-bottom:18px;
}

.trip-route{
    font-size:20px;
    font-weight:700;
    color:#0a2c66;
}

.trip-fare{
    font-size:22px;
    font-weight:700;
    color:#0d6efd;
}

.filter-bar{background:#fff;border-radius:16px;box-shadow:0 4px 15px rgba(0,0,0,.08);padding:14px 16px;margin-bottom:18px}
.filter-bar .chip{border:1px solid #cfd8e6;background:#fff;color:#0a2c66;border-radius:999px;padding:5px 14px;font-size:14px;cursor:pointer}
.filter-bar .chip.active{background:#0d6efd;border-color:#0d6efd;color:#fff}
.chips{display:flex;gap:8px;overflow-x:auto;padding-bottom:4px;-webkit-overflow-scrolling:touch}
.chips .chip{white-space:nowrap;flex:0 0 auto}
.trip-card.is-full{opacity:.7}
.search-summary{
    background:#0a2c66;
    color:#fff;
    padding:25px 0;
}

</style>

<link rel="manifest" href="manifest.json">
<meta name="theme-color" content="#0a2c66">
<link rel="icon" type="image/png" href="assets/icons/icon-192.png">
<link rel="apple-touch-icon" href="assets/icons/icon-192.png">
</head>
<body>
<?php include __DIR__ . "/account-bar.php"; ?>

<div class="search-summary">
    <div class="container d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h4 class="mb-0"><?php echo htmlspecialchars($from); ?> &rarr; <?php echo htmlspecialchars($to); ?></h4>
            <small><?php echo htmlspecialchars($travelDate); ?> &bull; <?php echo $passengers; ?> passenger(s)</small>
        </div>
        <a href="index.php" class="btn btn-outline-light">
            <i class="fa fa-arrow-left"></i> New Search
        </a>
    </div>
</div>

<div class="container py-5">

<?php if (!$from || !$to || !$travelDate): ?>

    <div class="alert alert-warning text-center">
        Please provide a departure city, destination, and travel date to search for trips.
    </div>

<?php elseif (count($trips) === 0): ?>

    <div class="alert alert-light border text-center p-5">
        <i class="fa fa-bus fa-3x text-secondary mb-3"></i>
        <h5>No trips found for this route on this date.</h5>
        <p class="text-muted mb-0">Try a different date or route.</p>
    </div>

<?php else: ?>

    <?php
        $busTypes = array_values(array_unique(array_map(fn($t) => (string) $t["bus_type"], $trips)));
        sort($busTypes);
        $agencyNames = array_values(array_unique(array_map(fn($t) => (string) $t["agency_name"], $trips)));
        sort($agencyNames);
    ?>
    <?php if (count($trips) > 1): ?>
    <div class="filter-bar" id="filterBar">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-4">
                <select id="sortBy" class="form-select form-select-sm" aria-label="Sort trips">
                    <option value="time">Sort: Earliest departure</option>
                    <option value="price">Sort: Lowest price</option>
                    <option value="seats">Sort: Most seats left</option>
                </select>
            </div>
            <?php if (count($agencyNames) > 1): ?>
            <div class="col-12 col-md-4">
                <select id="filterAgency" class="form-select form-select-sm" aria-label="Filter by agency">
                    <option value="">All agencies</option>
                    <?php foreach ($agencyNames as $n): ?>
                        <option value="<?php echo htmlspecialchars($n); ?>"><?php echo htmlspecialchars($n); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-12 col-md-4">
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" id="hideFull">
                    <label class="form-check-label small" for="hideFull">Hide fully booked</label>
                </div>
            </div>
            <?php if (count($busTypes) > 1): ?>
            <div class="col-12">
                <div class="chips" id="typeChips">
                    <button type="button" class="chip active" data-type="">All bus types</button>
                    <?php foreach ($busTypes as $bt): ?>
                        <button type="button" class="chip" data-type="<?php echo htmlspecialchars($bt); ?>"><?php echo htmlspecialchars($bt); ?></button>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <div class="small text-muted mt-2" id="filterCount"></div>
    </div>
    <?php endif; ?>

    <div id="tripList">
    <?php foreach ($trips as $t):
        $available = (int) $t["total_seats"] - (int) $t["booked"];
    ?>

    <div class="trip-card<?php echo $available <= 0 ? ' is-full' : ''; ?>"
         data-time="<?php echo htmlspecialchars($t["departure_time"]); ?>"
         data-price="<?php echo (int) $t["fare"]; ?>"
         data-seats="<?php echo max(0, $available); ?>"
         data-type="<?php echo htmlspecialchars($t["bus_type"]); ?>"
         data-agency="<?php echo htmlspecialchars($t["agency_name"]); ?>">
        <div class="row align-items-center">

            <div class="col-md-3">
                <img src="<?php echo $t["agency_logo"] ? "uploads/" . htmlspecialchars($t["agency_logo"]) : "assets/images/default-agency.svg"; ?>"
                     onerror="this.onerror=null;this.src='assets/images/default-agency.svg';"
                     alt="<?php echo htmlspecialchars($t["agency_name"]); ?>"
                     style="width:60px;height:60px;object-fit:cover;border-radius:10px;">
                <div class="fw-bold mt-2"><?php echo htmlspecialchars($t["agency_name"]); ?></div>
            </div>

            <div class="col-md-4">
                <div class="trip-route"><?php echo htmlspecialchars($from); ?> &rarr; <?php echo htmlspecialchars($to); ?></div>
                <small class="text-muted">
                    Departs <?php echo htmlspecialchars($t["departure_time"]); ?>
                    &bull; <?php echo htmlspecialchars($t["bus_type"]); ?>
                    (<?php echo htmlspecialchars($t["plate_number"]); ?>)
                </small>
            </div>

            <div class="col-md-2 text-center">
                <?php if ($available <= 0): ?>
                    <span class="badge bg-danger">Sold out</span>
                <?php elseif ($available <= 5): ?>
                    <span class="badge bg-warning text-dark">Only <?php echo $available; ?> left!</span>
                    <?php if ($available < $passengers): ?><div class="small text-muted mt-1">Fewer than your <?php echo $passengers; ?> passengers</div><?php endif; ?>
                <?php elseif ($available >= $passengers): ?>
                    <span class="badge bg-success"><?php echo $available; ?> seats left</span>
                <?php else: ?>
                    <span class="badge bg-warning text-dark"><?php echo $available; ?> seats left</span>
                <?php endif; ?>
            </div>

            <div class="col-md-2 text-center">
                <div class="trip-fare">XAF <?php echo number_format($t["fare"]); ?></div>
                <small class="text-muted">per seat</small>
            </div>

            <div class="col-md-1 text-center">
                <?php if ($available > 0): ?>
                    <a href="seats-selection.php?trip_id=<?php echo (int) $t["id"]; ?>" class="btn btn-primary btn-sm w-100">
                        Book
                    </a>
                <?php else: ?>
                    <button type="button" class="btn btn-outline-warning btn-sm w-100 wl-open" data-trip="<?php echo (int) $t["id"]; ?>">Waiting list</button>
                <?php endif; ?>
            </div>

        </div>
        <?php if ($available <= 0): ?>
        <div class="wl-box mt-3" id="wl-<?php echo (int) $t["id"]; ?>" style="display:none">
            <?php if (($_SESSION["role"] ?? "") === "passenger"): ?>
            <form class="wl-form row g-2" data-trip="<?php echo (int) $t["id"]; ?>">
                <div class="col-12"><div class="small text-muted">This trip is full. Leave your number and the agency will call you if a seat is freed.</div></div>
                <div class="col-md-4"><input name="full_name" class="form-control form-control-sm" placeholder="Your name" maxlength="120" value="<?php echo htmlspecialchars($_SESSION["full_name"] ?? ""); ?>" required></div>
                <div class="col-md-4"><input name="phone" type="tel" class="form-control form-control-sm" placeholder="6XXXXXXXX" maxlength="20" value="<?php echo htmlspecialchars($_SESSION["phone"] ?? ""); ?>" required></div>
                <div class="col-6 col-md-2"><select name="seats" class="form-select form-select-sm"><?php for ($i = 1; $i <= 5; $i++) echo "<option value=\"$i\">$i seat" . ($i > 1 ? "s" : "") . "</option>"; ?></select></div>
                <div class="col-6 col-md-2"><button class="btn btn-warning btn-sm w-100" type="submit">Join</button></div>
                <div class="col-12 wl-msg small"></div>
            </form>
            <?php else: ?>
            <div class="small">This trip is full. <a href="login.php?redirect=<?php echo urlencode("trips.php?" . http_build_query(["from" => $from, "to" => $to, "travel_date" => $travelDate, "passengers" => $passengers])); ?>">Log in</a> as a passenger to join the waiting list.</div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <?php endforeach; ?>
    </div>

<?php endif; ?>

</div>
<script>
(function(){
    document.addEventListener('click',function(e){
        var b=e.target.closest('.wl-open'); if(!b) return;
        var box=document.getElementById('wl-'+b.dataset.trip); if(box) box.style.display=box.style.display==='none'?'':'none';
    });
    document.addEventListener('submit',function(e){
        var f=e.target.closest('.wl-form'); if(!f) return; e.preventDefault();
        var msg=f.querySelector('.wl-msg'), btn=f.querySelector('button[type=submit]'); btn.disabled=true;
        var d=new URLSearchParams(new FormData(f)); d.set('trip_id',f.dataset.trip);
        fetch('api/waitlist-join.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:d.toString()})
          .then(function(r){return r.json().catch(function(){return {};});})
          .then(function(j){ msg.className='wl-msg small '+(j.success?'text-success':'text-danger'); msg.textContent=j.message||j.error||'Could not join the list.'; if(j.success){btn.textContent='Joined';} else {btn.disabled=false;} })
          .catch(function(){ msg.className='wl-msg small text-danger'; msg.textContent='Network problem. Please try again.'; btn.disabled=false; });
    });
})();
</script>
<script>
(function(){
    var list=document.getElementById('tripList'); if(!list) return;
    var cards=[].slice.call(list.querySelectorAll('.trip-card'));
    var sortBy=document.getElementById('sortBy'), ag=document.getElementById('filterAgency'),
        hide=document.getElementById('hideFull'), chips=document.getElementById('typeChips'),
        count=document.getElementById('filterCount'), type='';
    if(!sortBy) return;
    var order=cards.slice();
    function apply(){
        var mode=sortBy.value, a=ag?ag.value:'', h=hide.checked, shown=0;
        var sorted=order.slice().sort(function(x,y){
            if(mode==='price') return (+x.dataset.price)-(+y.dataset.price)||x.dataset.time.localeCompare(y.dataset.time);
            if(mode==='seats') return (+y.dataset.seats)-(+x.dataset.seats)||x.dataset.time.localeCompare(y.dataset.time);
            return x.dataset.time.localeCompare(y.dataset.time);
        });
        sorted.forEach(function(c){
            var ok=(!type||c.dataset.type===type)&&(!a||c.dataset.agency===a)&&!(h&&+c.dataset.seats===0);
            c.style.display=ok?'':'none'; if(ok) shown++; list.appendChild(c);
        });
        count.textContent=shown+' of '+cards.length+' trips shown';
        var none=document.getElementById('noMatch');
        if(!shown&&!none){none=document.createElement('div');none.id='noMatch';none.className='alert alert-light border text-center';none.textContent='No trips match these filters.';list.appendChild(none);}
        else if(shown&&none){none.remove();}
    }
    sortBy.addEventListener('change',apply); hide.addEventListener('change',apply);
    if(ag) ag.addEventListener('change',apply);
    if(chips) chips.addEventListener('click',function(e){
        var b=e.target.closest('.chip'); if(!b) return;
        [].forEach.call(chips.children,function(c){c.classList.remove('active');});
        b.classList.add('active'); type=b.dataset.type; apply();
    });
    apply();
})();
</script>
<script src="jquery-3.7.1.min.js"></script>
<script src="script.js"></script>
<script src="pwa.js"></script>
</body>
</html>
