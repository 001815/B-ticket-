<?php
/*
================================================================
 ONE-TIME SETUP SCRIPT
 Run this once in your browser (e.g. http://localhost/tripgo/setup-admin.php)
 after importing schema.sql, to create the first Super Admin account.
 This file deletes itself automatically after a successful run,
 so it can never be used again (or reused by someone else).
================================================================
*/

require_once "db.php";

$done = false;
$error = "";

// Refuse to run twice, just in case the self-delete failed for some reason
$check = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role='admin'");
$adminExists = $check->fetch(PDO::FETCH_ASSOC)["total"] > 0;

if ($_SERVER["REQUEST_METHOD"] === "POST" && !$adminExists) {

    $fullName = trim($_POST["full_name"]);
    $email    = trim($_POST["email"]);
    $phone    = trim($_POST["phone"]);
    $password = $_POST["password"];

    if (empty($fullName) || empty($email) || empty($phone) || strlen($password) < 6) {
        $error = "Please fill in all fields (password must be at least 6 characters).";
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("
            INSERT INTO users (full_name, email, phone, password, role, status)
            VALUES (?, ?, ?, ?, 'admin', 'Active')
        ");

        if ($stmt->execute([$fullName, $email, $phone, $hashed])) {
            $done = true;
            // Self-delete so this script can't be reused
            @unlink(__FILE__);
        } else {
            $error = "Could not create the account. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>TripGo | Initial Setup</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
body{font-family:Segoe UI,sans-serif;background:#f4f7fc;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;}
.card{background:#fff;padding:35px;border-radius:16px;box-shadow:0 4px 20px rgba(0,0,0,.08);max-width:420px;width:100%;}
h2{margin-top:0;color:#0a2c66;}
label{display:block;margin:14px 0 6px;font-weight:600;color:#333;}
input{width:100%;padding:10px 12px;border:1px solid #ccc;border-radius:8px;box-sizing:border-box;}
button{margin-top:20px;width:100%;padding:12px;background:#0d6efd;color:#fff;border:none;border-radius:8px;font-weight:600;cursor:pointer;}
.msg{padding:12px;border-radius:8px;margin-bottom:15px;}
.msg.ok{background:#d1e7dd;color:#0f5132;}
.msg.err{background:#f8d7da;color:#842029;}
a{color:#0d6efd;}
</style>
</head>
<body>
<div class="card">
<h2><i class="fa fa-bus"></i> TripGo Setup</h2>

<?php if ($adminExists && !$done): ?>
    <div class="msg err">A super admin account already exists. This setup script is disabled. You can delete setup-admin.php manually.</div>
    <p><a href="login.php">Go to Login</a></p>

<?php elseif ($done): ?>
    <div class="msg ok">Super admin account created successfully. This file has deleted itself.</div>
    <p><a href="login.php">Go to Login</a></p>

<?php else: ?>

    <p>Create your first Super Admin account.</p>

    <?php if ($error): ?>
        <div class="msg err"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST">
        <label>Full Name</label>
        <input type="text" name="full_name" required>

        <label>Email</label>
        <input type="email" name="email" required>

        <label>Phone</label>
        <input type="text" name="phone" required>

        <label>Password</label>
        <input type="password" name="password" required minlength="6">

        <button type="submit">Create Super Admin</button>
    </form>

<?php endif; ?>

</div>
</body>
</html>
