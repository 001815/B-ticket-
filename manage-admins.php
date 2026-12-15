<?php
require_once __DIR__ . "/session.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . "/db.php";

$adminName = $_SESSION["full_name"] ?? "Super Administrator";

// Load administrators server-side. The table is rendered in the initial HTML so
// ordinary page clicks can never trigger an AJAX table replacement.
$adminStmt = $conn->query("
    SELECT
        users.id,
        users.full_name AS name,
        users.email,
        users.phone,
        users.status,
        users.agency_id,
        users.last_login,
        COALESCE(agencies.name, 'Unassigned') AS agency_name
    FROM users
    LEFT JOIN agencies ON users.agency_id = agencies.id
    WHERE users.role = 'agency'
    ORDER BY users.id DESC
");
$adminsServer = $adminStmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($adminsServer as &$adminRow) {
    $adminRow['last_login'] = $adminRow['last_login'] ?: 'Never';
    $adminRow['status'] = $adminRow['status'] ?: 'Suspended';
}
unset($adminRow);

$totalAdminsServer = count($adminsServer);
$activeAdminsServer = count(array_filter($adminsServer, fn($a) => $a['status'] === 'Active'));
$suspendedAdminsServer = count(array_filter($adminsServer, fn($a) => $a['status'] === 'Suspended'));
$assignedAgenciesServer = (int)$conn->query("SELECT COUNT(*) FROM agencies")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>B-Ticket | Agency Admins</title>

<link rel="icon" href="mylogo.png">

<link href="vendor/css/bootstrap.min.css" rel="stylesheet">

<link href="vendor/fontawesome/css/all.min.css" rel="stylesheet">

<link href="styles.css" rel="stylesheet">

<style>

body{
background:#f4f7fc;
font-family:Segoe UI,sans-serif;
overflow-x:hidden;
}

.sidebar{
position:fixed;
left:0;
top:0;
width:270px;
height:100vh;
background:#0d6efd;
padding:20px;
overflow-y:auto;
}

.sidebar .brand{
color:#fff;
font-size:22px;
font-weight:bold;
text-align:center;
margin-bottom:25px;
}

.sidebar a{
display:block;
padding:13px;
border-radius:12px;
color:#fff;
text-decoration:none;
margin-bottom:8px;
transition:.3s;
}

.sidebar a:hover,
.sidebar a.active{
background:rgba(255,255,255,.15);
}

.main-content{
margin-left:270px;
padding:25px;
}

.topbar{
background:#fff;
padding:18px;
border-radius:15px;
display:flex;
justify-content:space-between;
align-items:center;
box-shadow:0 4px 15px rgba(0,0,0,.08);
margin-bottom:25px;
}

.stat-card{
background:#fff;
border-radius:18px;
padding:20px;
display:flex;
align-items:center;
box-shadow:0 4px 15px rgba(0,0,0,.08);
height:100%;
transition:.3s;
}

.stat-card:hover{
transform:translateY(-5px);
}

.icon-box{
width:60px;
height:60px;
border-radius:50%;
display:flex;
justify-content:center;
align-items:center;
font-size:24px;
color:#fff;
margin-right:18px;
}

.bg-blue{background:#0d6efd;}
.bg-green{background:#198754;}
.bg-red{background:#dc3545;}
.bg-orange{background:#fd7e14;}

.table-box{
background:#fff;
padding:20px;
margin-top:25px;
border-radius:18px;
box-shadow:0 4px 15px rgba(0,0,0,.08);
}

.badge-active{
background:#198754;
}

.badge-suspended{
background:#dc3545;
}

.admin-avatar{
width:45px;
height:45px;
border-radius:50%;
display:flex;
justify-content:center;
align-items:center;
background:#0d6efd;
color:#fff;
font-weight:bold;
}

</style>

    <link rel="stylesheet" href="mobile-nav.css">
    <script src="mobile-nav.js" defer></script>
</head>

<body>

<div class="wrapper">

<div class="sidebar">
  <img src="mylogo.png" width="170" class="rounded">


<a href="super-dashboard.php">

<i class="fa fa-gauge"></i>

Dashboard

</a>

<a href="manage-agencies.php">

<i class="fa fa-building"></i>

Manage Agencies

</a>

<a href="manage-admins.php" class="active">

<i class="fa fa-user-shield"></i>

Agency Admins

</a>

<a href="manage-buses.php">

<i class="fa fa-bus"></i>

Manage Buses

</a>

<a href="manage-bookings.php">

<i class="fa fa-ticket"></i>

Bookings

</a>

<a href="logout.php">

<i class="fa fa-right-from-bracket"></i>

Logout

</a>

</div>

<div class="main-content">

<div class="topbar">

<div>

<h3>Agency Administrators</h3>

<p class="text-muted mb-0">

Manage agency login accounts

</p>

</div>

<div class="d-flex gap-2">

<input
type="text"
id="searchAdmin"
class="form-control"
placeholder="Search Admin">

<button
class="btn btn-primary"
data-bs-toggle="modal"
data-bs-target="#addAdminModal">

<i class="fa fa-plus"></i>

Assign Admin

</button>

</div>

</div>

<div class="row g-4">

<div class="col-lg-3">

<div class="stat-card">

<div class="icon-box bg-blue">

<i class="fa fa-users"></i>

</div>

<div>

<h6>Total Admins</h6>

<h2 id="totalAdmins"><?= $totalAdminsServer ?></h2>

</div>

</div>

</div>

<div class="col-lg-3">

<div class="stat-card">

<div class="icon-box bg-green">

<i class="fa fa-user-check"></i>

</div>

<div>

<h6>Active</h6>

<h2 id="activeAdmins"><?= $activeAdminsServer ?></h2>

</div>

</div>

</div>

<div class="col-lg-3">

<div class="stat-card">

<div class="icon-box bg-red">

<i class="fa fa-user-slash"></i>

</div>

<div>

<h6>Suspended</h6>

<h2 id="suspendedAdmins"><?= $suspendedAdminsServer ?></h2>

</div>

</div>

</div>

<div class="col-lg-3">

<div class="stat-card">

<div class="icon-box bg-orange">

<i class="fa fa-building"></i>

</div>

<div>

<h6>Assigned Agencies</h6>

<h2 id="assignedAgencies"><?= $assignedAgenciesServer ?></h2>

</div>

</div>

</div>

</div>

<!-- ================= ADMINS TABLE ================= -->

<div class="table-box">

<div class="d-flex justify-content-between align-items-center mb-4">

<h5>

<i class="fa fa-user-shield text-primary"></i>

Agency Administrators

</h5>

<select id="sortAdmin" class="form-select" style="width:220px;">

<option value="name">Sort by Name</option>

<option value="agency">Sort by Agency</option>

<option value="status">Sort by Status</option>

<option value="date">Newest First</option>

</select>

</div>

<div class="table-responsive">

<table class="table table-hover align-middle">

<thead class="table-light">

<tr>

<th>Admin</th>

<th>Email</th>

<th>Agency</th>

<th>Phone</th>

<th>Last Login</th>

<th>Status</th>

<th width="270">Actions</th>

</tr>

</thead>

<tbody id="adminTable">
<?php if (empty($adminsServer)): ?>
<tr data-admin-row>
<td colspan="7" class="text-center">No administrators found</td>
</tr>
<?php else: ?>
<?php foreach ($adminsServer as $a): ?>
<?php
    $statusClass = $a['status'] === 'Active' ? 'badge-active' : 'badge-suspended';
    $initial = strtoupper(substr(trim($a['name'] ?? ''), 0, 1));
    $jsonId = (int)$a['id'];
?>
<tr data-admin-row
    data-name="<?= htmlspecialchars(strtolower($a['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
    data-email="<?= htmlspecialchars(strtolower($a['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
    data-phone="<?= htmlspecialchars($a['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
    data-agency="<?= htmlspecialchars(strtolower($a['agency_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
    data-agency-id="<?= (int)($a['agency_id'] ?? 0) ?>"
    data-status="<?= htmlspecialchars($a['status'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
    data-id="<?= $jsonId ?>">
<td>
<div class="d-flex align-items-center">
<div class="admin-avatar me-2"><?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?></div>
<?= htmlspecialchars($a['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>
</div>
</td>
<td><?= htmlspecialchars($a['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
<td><?= htmlspecialchars($a['agency_name'] ?? 'Unassigned', ENT_QUOTES, 'UTF-8') ?></td>
<td><?= htmlspecialchars($a['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
<td><?= htmlspecialchars($a['last_login'] ?? 'Never', ENT_QUOTES, 'UTF-8') ?></td>
<td><span class="badge <?= $statusClass ?>"><?= htmlspecialchars($a['status'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></td>
<td>
<button type="button" class="btn btn-warning btn-sm" onclick="editAdmin(<?= $jsonId ?>)"><i class="fa fa-pen"></i></button>

<button type="button" class="btn btn-secondary btn-sm" onclick="toggleStatus(<?= $jsonId ?>)"><i class="fa fa-ban"></i></button>
<button type="button" class="btn btn-danger btn-sm" onclick="removeAdmin(<?= $jsonId ?>)"><i class="fa fa-trash"></i></button>
</td>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody>

</table>

</div>

<nav class="mt-4" aria-label="Administrator pagination">
<ul class="pagination justify-content-center" id="pagination"></ul>
</nav>

</div>

<!-- ================= ADD ADMIN MODAL ================= -->

<div class="modal fade" id="addAdminModal">

<div class="modal-dialog modal-lg">

<div class="modal-content">

<div class="modal-header bg-primary text-white">

<h5>Assign Agency Administrator</h5>

<button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>

</div>

<div class="modal-body">

<form id="adminForm">

<div class="row">

<div class="col-md-6 mb-3">

<label>Agency</label>

<select class="form-select" name="agency_id" id="agencySelect" required>

<option value="">Select Agency</option>

</select>

</div>

<div class="col-md-6 mb-3">

<label>Full Name</label>

<input type="text" class="form-control" name="name" required>

</div>

<div class="col-md-6 mb-3">

<label>Email Address</label>

<input type="email" class="form-control" name="email" required>

</div>

<div class="col-md-6 mb-3">

<label>Phone Number</label>

<input type="text" class="form-control" name="phone" required>

</div>

<div class="col-md-6 mb-3">

<label>Password</label>

<input type="password" class="form-control" name="password" required>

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

<button class="btn btn-primary" id="saveAdmin">

Assign Admin

</button>

</div>

</div>

</div>

</div>

<!-- ================= EDIT ADMIN MODAL ================= -->

<div class="modal fade" id="editAdminModal">

<div class="modal-dialog">

<div class="modal-content">

<div class="modal-header bg-warning">

<h5>Edit Administrator</h5>

<button class="btn-close" data-bs-dismiss="modal"></button>

</div>

<div class="modal-body">

<form id="editAdminForm">

<input type="hidden" name="id" id="editAdminId">

<div class="mb-3">

<label>Agency</label>

<select class="form-select" id="editAgencySelect" name="agency_id"></select>

</div>

<div class="mb-3">

<label>Full Name</label>

<input type="text" class="form-control" id="editAdminName" name="name">

</div>

<div class="mb-3">

<label>Email</label>

<input type="email" class="form-control" id="editAdminEmail" name="email">

</div>

<div class="mb-3">

<label>Phone</label>

<input type="text" class="form-control" id="editAdminPhone" name="phone">

</div>

</form>

</div>

<div class="modal-footer">

<button class="btn btn-secondary" data-bs-dismiss="modal">

Cancel

</button>

<button class="btn btn-warning" id="updateAdmin">

Save Changes

</button>

</div>

</div>

</div>

</div>
<!-- ================= DELETE MODAL ================= -->

<div class="modal fade" id="deleteAdminModal">

<div class="modal-dialog">

<div class="modal-content">

<div class="modal-header bg-danger text-white">

<h5>Remove Administrator</h5>

<button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>

</div>

<div class="modal-body text-center">

<i class="fa fa-user-slash fa-4x text-danger mb-3"></i>

<h4 id="deleteAdminName"></h4>

<p>

This administrator account will be disabled.

</p>

</div>

<div class="modal-footer">

<button class="btn btn-secondary" data-bs-dismiss="modal">

Cancel

</button>

<button class="btn btn-danger" id="confirmDeleteAdmin">

Remove

</button>

</div>

</div>

</div>

</div>


<!-- closing wrapper/main-content -->
</div>
</div>

<script src="jquery-3.7.1.min.js"></script>
<script src="vendor/js/bootstrap.bundle.min.js"></script>

<script>

const API = "api/";
const admins = <?php echo json_encode($adminsServer, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
const agencies = [];

let deleteId = 0;
let resetId = 0;

/*
 * IMPORTANT: the administrator table is rendered by PHP.
 * This script deliberately NEVER replaces #adminTable.innerHTML.
 * Ordinary clicks on the page therefore cannot make the table disappear.
 */
$(function () {
    loadAgencySelect();
    initAdminSearchAndSort();
});

function loadAgencySelect() {
    $.getJSON(API + "get-agencies.php")
        .done(function (r) {
            if (!Array.isArray(r)) return;
            let html = '<option value="">Select Agency</option>';
            r.forEach(function (a) {
                html += '<option value="' + escapeHtml(a.id) + '">' + escapeHtml(a.name) + '</option>';
            });
            $("#agencySelect").html(html);
            $("#editAgencySelect").html(html);
        })
        .fail(function () {
            // Agency loading failure must not touch the administrator table.
        });
}

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function initAdminSearchAndSort() {
    const search = document.getElementById('searchAdmin');
    const sort = document.getElementById('sortAdmin');
    const tbody = document.getElementById('adminTable');
    if (!tbody) return;

    function applyFilter() {
        const key = (search.value || '').trim().toLowerCase();
        const rows = Array.from(tbody.querySelectorAll('tr[data-admin-row]'));
        let visible = 0;

        rows.forEach(function (row) {
            const haystack = [row.dataset.name, row.dataset.email, row.dataset.agency]
                .join(' ')
                .toLowerCase();
            const show = !key || haystack.includes(key);
            row.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        let empty = document.getElementById('noAdminSearchResults');
        if (key && visible === 0 && rows.length > 0) {
            if (!empty) {
                empty = document.createElement('tr');
                empty.id = 'noAdminSearchResults';
                empty.innerHTML = '<td colspan="7" class="text-center">No administrators found</td>';
                tbody.appendChild(empty);
            }
            empty.style.display = '';
        } else if (empty) {
            empty.remove();
        }
    }

    function applySort() {
        const rows = Array.from(tbody.querySelectorAll('tr[data-admin-row]'));
        const mode = sort.value;
        rows.sort(function (a, b) {
            if (mode === 'agency') return (a.dataset.agency || '').localeCompare(b.dataset.agency || '');
            if (mode === 'status') return (a.dataset.status || '').localeCompare(b.dataset.status || '');
            if (mode === 'date') return Number(b.dataset.id) - Number(a.dataset.id);
            return (a.dataset.name || '').localeCompare(b.dataset.name || '');
        });
        rows.forEach(function (row) { tbody.appendChild(row); });
        applyFilter();
    }

    search.addEventListener('input', applyFilter);
    sort.addEventListener('change', applySort);
    applySort();
}

function findAdmin(id) {
    return admins.find(function (x) { return Number(x.id) === Number(id); });
}

function reloadAfterChange(message) {
    if (message) alert(message);
    window.location.reload();
}

/* ================= CREATE ================= */
$(document).on('click', '#saveAdmin', function (event) {
    event.preventDefault();
    $.post(API + 'add-admin.php', $('#adminForm').serialize())
        .done(function () {
            const modal = bootstrap.Modal.getInstance(document.getElementById('addAdminModal'));
            if (modal) modal.hide();
            reloadAfterChange('Administrator created');
        })
        .fail(function (xhr) {
            alert('Unable to create administrator. ' + (xhr.responseText || 'Please try again.'));
        });
});

/* ================= EDIT ================= */
window.editAdmin = function (id) {
    const row = document.querySelector('#adminTable tr[data-id="' + id + '"]');
    const a = findAdmin(id);

    if (!row && !a) {
        alert('Administrator could not be found.');
        return;
    }

    const source = a || {
        id: id,
        name: row?.dataset.name || '',
        email: row?.dataset.email || '',
        phone: row?.dataset.phone || '',
        agency_id: row?.dataset.agencyId || ''
    };

    $('#editAdminId').val(source.id);
    $('#editAdminName').val(source.name || '');
    $('#editAdminEmail').val(source.email || '');
    $('#editAdminPhone').val(source.phone || '');

    const agencyId = source.agency_id || row?.dataset.agencyId || '';
    const agencySelect = document.getElementById('editAgencySelect');

    if (agencySelect) {
        agencySelect.value = String(agencyId || '');
        setTimeout(function () {
            agencySelect.value = String(agencyId || '');
        }, 200);
        setTimeout(function () {
            agencySelect.value = String(agencyId || '');
        }, 600);
    }

    const modalElement = document.getElementById('editAdminModal');
    if (modalElement && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(modalElement).show();
    }
};

$(document).on('click', '#updateAdmin', function (event) {
    event.preventDefault();

    const form = document.getElementById('editAdminForm');
    if (!form) return;

    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }

    const button = this;
    button.disabled = true;

    $.ajax({
        url: API + 'edit-admin.php',
        type: 'POST',
        data: $('#editAdminForm').serialize()
    })
    .done(function () {
        alert('Administrator updated successfully.');
        window.location.reload();
    })
    .fail(function (xhr) {
        alert('Unable to update administrator. ' + (xhr.responseText || 'Please try again.'));
    })
    .always(function () {
        button.disabled = false;
    });
});

/* ================= REMOVE ================= */
window.removeAdmin = function (id) {
    deleteId = id;

    const row = document.querySelector('#adminTable tr[data-id="' + id + '"]');
    const a = findAdmin(id);
    const name = a?.name || row?.dataset.name || 'Administrator';

    $('#deleteAdminName').text(name);

    const modalElement = document.getElementById('deleteAdminModal');
    if (modalElement && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(modalElement).show();
    }
};

$(document).on('click', '#confirmDeleteAdmin', function (event) {
    event.preventDefault();

    if (!deleteId) {
        alert('No administrator selected.');
        return;
    }

    const button = this;
    button.disabled = true;

    $.ajax({
        url: API + 'toggle-admin-status.php',
        type: 'POST',
        data: { id: deleteId, status: 'Removed' }
    })
    .done(function () {
        alert('Administrator removed successfully.');
        window.location.reload();
    })
    .fail(function (xhr) {
        alert('Unable to remove administrator. ' + (xhr.responseText || 'Please try again.'));
    })
    .always(function () {
        button.disabled = false;
    });
});

/* ================= ACTIVATE/SUSPEND ================= */
window.toggleStatus = function (id) {
    $.post(API + 'toggle-admin-status.php', { id: id })
        .done(function () { reloadAfterChange('Status updated'); })
        .fail(function (xhr) { alert('Unable to update status. ' + (xhr.responseText || 'Please try again.')); });
}

</script>

<script src="errors.js?v=3"></script>
</body>

</html>