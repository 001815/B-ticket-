<?php
require_once __DIR__ . "/session.php";
require_once "db.php";

$message = "";
$messageType = "";

const MAX_LOGIN_ATTEMPTS = 5;
const LOCKOUT_MINUTES = 15;

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";

    if (!is_same_origin_request()) {

        http_response_code(403);
        $message = "Request blocked. Please reload the page and try again.";
        $messageType = "danger";

    } elseif ($email === "" || $password === "") {

        $message = "Please fill in all fields.";
        $messageType = "danger";

    } else {

        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $genericError = "Incorrect email or password.";

        if ($user && !empty($user["locked_until"]) && strtotime($user["locked_until"]) > time()) {

            $message = "Too many failed attempts. Please try again in a few minutes.";
            $messageType = "danger";

        } elseif (!$user || !password_verify($password, $user["password"])) {

            // Same message whether the email exists or not (no account enumeration)
            if ($user) {
                $fails = (int) $user["failed_logins"] + 1;
                if ($fails >= MAX_LOGIN_ATTEMPTS) {
                    $conn->prepare("UPDATE users SET failed_logins = 0, locked_until = DATE_ADD(NOW(), INTERVAL " . LOCKOUT_MINUTES . " MINUTE) WHERE id = ?")
                         ->execute([$user["id"]]);
                } else {
                    $conn->prepare("UPDATE users SET failed_logins = ? WHERE id = ?")
                         ->execute([$fails, $user["id"]]);
                }
            }
            $message = $genericError;
            $messageType = "danger";

        } elseif ($user["status"] === "Suspended") {

            $message = "This account has been suspended. Please contact support.";
            $messageType = "danger";

        } else {

            // New session id on login: prevents session fixation
            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["full_name"] = $user["full_name"];
            $_SESSION["email"] = $user["email"];
            $_SESSION["phone"] = $user["phone"];
            $_SESSION["role"] = $user["role"];
            $_SESSION["agency_id"] = $user["agency_id"];

            $conn->prepare("UPDATE users SET last_login = NOW(), failed_logins = 0, locked_until = NULL WHERE id = ?")
                 ->execute([$user["id"]]);

            $cookieOpts = [
                "path" => "/",
                "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
                "httponly" => true,
                "samesite" => "Lax",
            ];

            if (isset($_POST["remember"])) {
                setcookie("remember_email", $user["email"], $cookieOpts + ["expires" => time() + 86400 * 30]);
            } elseif (isset($_COOKIE["remember_email"])) {
                setcookie("remember_email", "", $cookieOpts + ["expires" => time() - 3600]);
            }

            if ($user["role"] == "admin") {

                header("Location: super-dashboard.php");
                exit;

            } elseif ($user["role"] == "agency") {

                header("Location: agency-admin-dashboard.php");
                exit;

            } else {

                $redirect = $_GET["redirect"] ?? $_POST["redirect"] ?? "index.php";
                // Only allow redirecting to local pages, never external URLs
                if (!preg_match('/^[a-zA-Z0-9_\-]+\.php(\?[^\s"\']*)?$/', $redirect)) {
                    $redirect = "index.php";
                }

                header("Location: " . $redirect);
                exit;

            }

        }

    }

}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>B-Ticket | Login</title>

<link rel="icon" href="mylogo.png">

<link href="vendor/css/bootstrap.min.css" rel="stylesheet">

<link rel="stylesheet" href="style.css">

<link rel="stylesheet" href="vendor/fontawesome/css/all.min.css">

<link rel="manifest" href="manifest.json">
<meta name="theme-color" content="#0a2c66">
<link rel="icon" type="image/png" href="assets/icons/icon-192.png">
<link rel="apple-touch-icon" href="assets/icons/icon-192.png">
</head>

<body class="register-bg d-flex align-items-center justify-content-center" style="min-height:100vh;">
<div class="container">

<div class="row justify-content-center">

<div class="col-md-6 col-lg-5">

<div class="card register-card shadow-lg border-0 p-4">

<div class="text-center mb-4">

<img src="mylogo.png" width="100">

<h3 class="fw-bold mt-3">
Welcome Back
</h3>

<p class="text-muted">
Login to continue your journey
</p>

</div>

<div id="loginMsg">

<?php if (isset($_SESSION["success"])): ?>

<div class="alert alert-success alert-dismissible fade show">

<?php
    echo $_SESSION["success"];
    unset($_SESSION["success"]);
?>

<button type="button"
class="btn-close"
data-bs-dismiss="alert"></button>

</div>

<?php endif; ?>

<?php if (!empty($message)): ?>

<div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">

<?php echo $message; ?>

<button type="button"
class="btn-close"
data-bs-dismiss="alert"></button>

</div>

<?php endif; ?>

</div>

<form id="loginForm" method="POST">

<div class="mb-3">

<input
type="email"
name="email"
class="form-control form-control-lg"
placeholder="Email Address"
required
value="<?php echo isset($_COOKIE['remember_email']) ? htmlspecialchars($_COOKIE['remember_email']) : (isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''); ?>">

</div>

<div class="mb-3">

<div class="input-group">

<input
type="password"
name="password"
id="password"
class="form-control form-control-lg"
placeholder="Password"
required>

<button
class="btn btn-outline-secondary"
type="button"
id="togglePassword">

<i class="fas fa-eye"></i>

</button>

</div>

</div>

<div class="d-flex justify-content-between align-items-center mb-4">

<div class="form-check">

<input
type="checkbox"
class="form-check-input"
id="remember"
name="remember"
<?php if (isset($_COOKIE["remember_email"])) echo "checked"; ?>>

<label class="form-check-label" for="remember">
Remember Me
</label>

</div>

<a href="forgot-password.php" class="text-decoration-none fw-bold">
Forgot Password?
</a>

</div>

<button
type="submit"
id="loginBtn"
class="btn btn-register w-100 btn-lg">

<span id="btnText">

Login

</span>

<span
id="spinner"
class="spinner-border spinner-border-sm d-none">

</span>

</button>

</form>

<div class="text-center mt-4">

Don't have an account?

<a href="register.php" class="text-decoration-none fw-bold">
Register Here
</a>

</div>

</div>

</div>

</div>

</div>

<script src="jquery-3.7.1.min.js"></script>
<script src="vendor/js/bootstrap.bundle.min.js"></script>

<script>

// =============================
// SHOW / HIDE PASSWORD
// =============================

document.getElementById("togglePassword").onclick = function(){

    let password = document.getElementById("password");

    if(password.type === "password"){

        password.type = "text";

        this.innerHTML = '<i class="fas fa-eye-slash"></i>';

    }else{

        password.type = "password";

        this.innerHTML = '<i class="fas fa-eye"></i>';

    }

};

// =============================
// BUTTON LOADING
// =============================

$("#loginForm").submit(function(){

    $("#loginBtn").prop("disabled", true);

    $("#btnText").addClass("d-none");

    $("#spinner").removeClass("d-none");

});

// =============================
// AUTO CLOSE ALERTS
// =============================

setTimeout(function(){

    $(".alert").fadeOut("slow");

},5000);

</script>

<script src="pwa.js"></script>
</body>

</html>
