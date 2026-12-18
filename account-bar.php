<?php
/*
 * Slim account bar shared by passenger-facing pages.
 * Self-contained (own CSS + tiny JS) so it works on pages without Bootstrap's JS.
 * Include right after <body>:  <?php include __DIR__ . "/account-bar.php"; ?>
 * Needs session.php to have been loaded already.
 */
$abRole = $_SESSION["role"] ?? "";
$abLogged = isset($_SESSION["user_id"]);
$abName = trim((string) ($_SESSION["full_name"] ?? "")) ?: "My account";
$abFirst = explode(" ", $abName)[0];
?>
<style>
.acctbar{background:#fff;border-bottom:1px solid #e3e9f3;font-family:inherit}
.acctbar .in{max-width:1140px;margin:0 auto;padding:8px 16px;display:flex;align-items:center;justify-content:space-between;gap:10px}
.acctbar a.brand{display:flex;align-items:center;gap:8px;text-decoration:none;color:#0d6efd;font-weight:700}
.acctbar a.brand img{width:30px;height:30px;border-radius:8px}
.acctbar .right{display:flex;align-items:center;gap:8px;position:relative}
.acctbar .lnk{color:#0a2c66;text-decoration:none;font-weight:600;font-size:14px;padding:6px 10px;border-radius:8px}
.acctbar .lnk:hover{background:#eef3fb}
.acctbar .lnk.primary{background:#0d6efd;color:#fff}
.acctbar .who{border:0;background:#eef3fb;color:#0a2c66;font-weight:600;font-size:14px;border-radius:999px;padding:4px 12px 4px 4px;display:flex;align-items:center;gap:8px;cursor:pointer}
.acctbar .who .av{width:28px;height:28px;border-radius:50%;background:#0d6efd;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-weight:700;font-size:13px}
.acctbar .menu{display:none;position:absolute;right:0;top:calc(100% + 6px);min-width:180px;background:#fff;border-radius:12px;box-shadow:0 8px 30px rgba(0,0,0,.18);padding:6px;z-index:2000}
.acctbar .menu.open{display:block}
.acctbar .menu a{display:block;padding:9px 12px;border-radius:8px;color:#0a2c66;text-decoration:none;font-size:14px}
.acctbar .menu a:hover{background:#eef3fb}
.acctbar .menu a.out{color:#dc3545}
.acctbar .menu hr{margin:4px 0;border:0;border-top:1px solid #e3e9f3}
@media (max-width:420px){.acctbar .brand span{display:none}}
@media print{.acctbar{display:none}}
</style>
<div class="acctbar">
  <div class="in">
    <a class="brand" href="index.php"><img src="mylogo.png" alt=""><span>B-TICKET</span></a>
    <div class="right">
      <a class="lnk" href="index.php">Home</a>
      <?php if ($abLogged && $abRole === "passenger"): ?>
        <button type="button" class="who" id="acctWho" aria-haspopup="true" aria-expanded="false">
          <span class="av"><?php echo htmlspecialchars(mb_strtoupper(mb_substr($abName, 0, 1))); ?></span>
          <span><?php echo htmlspecialchars($abFirst); ?> &#9662;</span>
        </button>
        <div class="menu" id="acctMenu">
          <a href="profile.php">My Profile</a>
          <a href="my-tickets.php">My Tickets</a>
          <hr>
          <a class="out" href="logout.php">Logout</a>
        </div>
      <?php elseif ($abLogged): ?>
        <a class="lnk primary" href="<?php echo $abRole === "admin" ? "super-dashboard.php" : "agency-admin-dashboard.php"; ?>">Dashboard</a>
      <?php else: ?>
        <a class="lnk" href="login.php">Login</a>
        <a class="lnk primary" href="register.php">Register</a>
      <?php endif; ?>
    </div>
  </div>
</div>
<script>
(function(){
  var b=document.getElementById('acctWho'), m=document.getElementById('acctMenu');
  if(!b||!m) return;
  b.addEventListener('click',function(e){e.stopPropagation();var o=m.classList.toggle('open');b.setAttribute('aria-expanded',o?'true':'false');});
  document.addEventListener('click',function(e){if(!m.contains(e.target)){m.classList.remove('open');b.setAttribute('aria-expanded','false');}});
})();
</script>
