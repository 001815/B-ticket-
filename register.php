<?php
require_once __DIR__ . "/session.php";
require_once "db.php";

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (!is_same_origin_request()) {
        http_response_code(403);
        exit("Cross-site request blocked.");
    }

    $firstName = trim($_POST["first_name"] ?? "");
    $lastName = trim($_POST["last_name"] ?? "");
    $fullName = $firstName . " " . $lastName;

    $email = strtolower(trim($_POST["email"] ?? ""));
    $phone = preg_replace('/[\s-]+/', "", trim($_POST["phone"] ?? ""));
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";
    $role = "passenger";

    if ($firstName === "" || $lastName === "" || mb_strlen($fullName) > 120
        || preg_match('/[<>]/', $fullName)) {

        $message = "Please enter a valid first and last name.";
        $messageType = "danger";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {

        $message = "Please enter a valid email address.";
        $messageType = "danger";

    } elseif (!preg_match('/^\+?[0-9]{8,15}$/', $phone)) {

        $message = "Please enter a valid phone number (8 to 15 digits).";
        $messageType = "danger";

    } elseif (strlen($password) < 8) {

        $message = "Password must be at least 8 characters.";
        $messageType = "danger";

    } elseif ($password != $confirmPassword) {

        $message = "Passwords do not match.";
        $messageType = "danger";

    } else {

        $check = $conn->prepare("SELECT id FROM users WHERE email=? OR phone=?");
        $check->execute([$email, $phone]);

        if ($check->rowCount() > 0) {

            $message = "Email or Phone Number already exists.";
            $messageType = "warning";

        } else {

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $insert = $conn->prepare("
                INSERT INTO users
                (full_name,email,phone,password,role)
                VALUES (?,?,?,?,?)
            ");

            if($insert->execute([
                $fullName,
                $email,
                $phone,
                $hashedPassword,
                $role
            ])){

                $_SESSION["success"] = "Registration Successful.";

                header("Location: login.php");
                exit;

            }else{

                $message = "Registration Failed.";
                $messageType = "danger";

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

<title>B-Ticket | Passenger Registration</title>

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
Passenger Registration
</h3>

<p class="text-muted">
Create your B-Ticket account
</p>

</div>

<div id="registerMsg">

<?php if(!empty($message)){ ?>

<div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">

<?php echo $message; ?>

<button type="button"
class="btn-close"
data-bs-dismiss="alert"></button>

</div>

<?php } ?>

</div>

<form id="registerForm" method="POST">

<input type="hidden" name="role" value="passenger">

<div class="row">

<div class="col-6 mb-3">

<input
type="text"
name="first_name"
class="form-control form-control-lg"
placeholder="First Name"
required
value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">

</div>

<div class="col-6 mb-3">

<input
type="text"
name="last_name"
class="form-control form-control-lg"
placeholder="Last Name"
required
value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">

</div>

</div>

<div class="mb-3">

<input
type="email"
name="email"
class="form-control form-control-lg"
placeholder="Email Address"
required
value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">

</div>

<div class="mb-3">

<input
type="tel"
name="phone"
class="form-control form-control-lg"
placeholder="Phone Number"
required
value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">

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

<small id="strengthText" class="text-muted"></small>

<div class="progress mt-2" style="height:6px;">

<div
id="strengthBar"
class="progress-bar"
style="width:0%;">

</div>

</div>

</div>

<div class="mb-4">

<input
type="password"
name="confirm_password"
id="confirm_password"
class="form-control form-control-lg"
placeholder="Confirm Password"
required>

<small id="confirmMsg"></small>

</div>

<div class="form-check mb-4">

<input
type="checkbox"
class="form-check-input"
id="terms"
required>

<label class="form-check-label">

I agree to the <a href="terms.php" target="_blank">Terms & Conditions</a>

</label>

</div>

<button
type="submit"
id="registerBtn"
class="btn btn-register w-100 btn-lg">

<span id="btnText">

Register

</span>

<span
id="spinner"
class="spinner-border spinner-border-sm d-none">

</span>

</button>

</form>
<div class="text-center mt-4">

Already have an account?

<a href="login.php" class="text-decoration-none fw-bold">
Login Here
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
// PASSWORD STRENGTH
// =============================

const password = document.getElementById("password");
const strengthBar = document.getElementById("strengthBar");
const strengthText = document.getElementById("strengthText");

password.addEventListener("keyup", function(){

    let value = password.value.length;

    if(value < 6){

        strengthBar.style.width = "30%";
        strengthBar.className = "progress-bar bg-danger";
        strengthText.innerHTML = "Weak Password";

    }else if(value < 10){

        strengthBar.style.width = "70%";
        strengthBar.className = "progress-bar bg-warning";
        strengthText.innerHTML = "Medium Password";

    }else{

        strengthBar.style.width = "100%";
        strengthBar.className = "progress-bar bg-success";
        strengthText.innerHTML = "Strong Password";

    }

});

// =============================
// PASSWORD CONFIRMATION
// =============================

document.getElementById("confirm_password").addEventListener("keyup", function(){

    let msg = document.getElementById("confirmMsg");

    if(this.value === password.value){

        msg.innerHTML = "<span class='text-success'><i class='fa fa-circle-check'></i> Passwords Match</span>";

    }else{

        msg.innerHTML = "<span class='text-danger'><i class='fa fa-circle-xmark'></i> Passwords Do Not Match</span>";

    }

});

// =============================
// SHOW / HIDE PASSWORD
// =============================

document.getElementById("togglePassword").onclick = function(){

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

$("#registerForm").submit(function(){

    $("#registerBtn").prop("disabled", true);

    $("#btnText").addClass("d-none");

    $("#spinner").removeClass("d-none");

});

</script>

<script src="pwa.js"></script>
</body>

</html>