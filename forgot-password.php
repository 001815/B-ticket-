<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>B-TICKET | Reset Password</title>

<link href="vendor/css/bootstrap.min.css" rel="stylesheet">
<link href="vendor/fontawesome/css/all.min.css" rel="stylesheet">
<link href="styles.css" rel="stylesheet">

<style>

body{
    background:linear-gradient(135deg,#0d6efd,#6610f2);
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    font-family:'Segoe UI',sans-serif;
}

.reset-card{
    width:100%;
    max-width:470px;
    background:#fff;
    border-radius:22px;
    overflow:hidden;
    box-shadow:0 20px 60px rgba(0,0,0,.25);
    animation:fadeIn .5s ease;
}

.header{
    padding:35px;
    text-align:center;
    background:linear-gradient(135deg,#0d6efd,#4f46e5);
    color:#fff;
}

.header img{
    width:80px;
    height:80px;
    object-fit:cover;
    border-radius:50%;
    background:#fff;
    padding:6px;
    margin-bottom:15px;
}

.header h3{
    font-weight:700;
    margin-bottom:5px;
}

.header p{
    margin:0;
    opacity:.9;
}

.content{
    padding:30px;
}

.method-card{
    border:2px solid #dee2e6;
    border-radius:15px;
    text-align:center;
    padding:18px;
    cursor:pointer;
    transition:.3s;
}

.method-card i{
    font-size:34px;
    margin-bottom:10px;
}

.method-card:hover{
    transform:translateY(-5px);
    border-color:#0d6efd;
}

.method-card.active{
    background:#eaf3ff;
    border-color:#0d6efd;
}

.step{
    display:none;
}

.step.active{
    display:block;
}

.btn{
    border-radius:12px;
}

.code-box{
    letter-spacing:8px;
    font-size:24px;
    text-align:center;
    font-weight:bold;
}

.progress{
    height:8px;
    border-radius:20px;
    margin-bottom:25px;
}

.footer{
    text-align:center;
    padding-top:15px;
}

.footer a{
    text-decoration:none;
}

@keyframes fadeIn{
from{opacity:0;transform:translateY(30px);}
to{opacity:1;transform:translateY(0);}
}

</style>

</head>

<body>

<div class="reset-card">

<div class="header">

<img src="logo.jpeg" alt="Logo">

<h3>B-TICKET</h3>

<p>Secure Password Recovery</p>

</div>

<div class="content">

<div class="progress">

<div class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
id="progressBar"
style="width:33%"></div>

</div>

<!-- STEP 1 -->

<div class="step active" id="step1">

<h5 class="mb-3 text-center">
Verify Your Account
</h5>

<p class="text-muted text-center">
Choose where to receive your verification code.
</p>

<input
type="tel"
id="phone"
class="form-control mb-4"
placeholder="Enter phone number">

<div class="row g-3">

<div class="col-6">

<div class="method-card active"
onclick="selectMethod('sms',this)">

<i class="fa-solid fa-comment-sms text-success"></i>

<h6>SMS</h6>

<small class="text-muted">
Receive via SMS
</small>

</div>

</div>

<div class="col-6">

<div class="method-card"
onclick="selectMethod('whatsapp',this)">

<i class="fa-brands fa-whatsapp text-success"></i>

<h6>WhatsApp</h6>

<small class="text-muted">
Receive via WhatsApp
</small>

</div>

</div>

</div>

<button class="btn btn-primary w-100 mt-4"
onclick="sendCode()">

<i class="fa-solid fa-paper-plane me-2"></i>

Send Verification Code

</button>

</div>
<!-- STEP 2 -->

<div class="step" id="step2">

<div class="text-center mb-4">

<i class="fa-solid fa-shield-halved fa-3x text-primary mb-3"></i>

<h5>Verify Code</h5>

<p class="text-muted">

We sent a 6-digit verification code to

<br>

<strong id="phoneDisplay"></strong>

</p>

</div>

<input
type="text"
id="verificationCode"
class="form-control code-box mb-4"
maxlength="6"
placeholder="000000">

<button
class="btn btn-success w-100 mb-3"
onclick="verifyCode()">

<i class="fa-solid fa-circle-check me-2"></i>

Verify Code

</button>

<button
class="btn btn-outline-secondary w-100"
onclick="backStep1()">

<i class="fa-solid fa-arrow-left me-2"></i>

Change Phone Number

</button>

<div class="text-center mt-3">

<small class="text-muted">

Didn't receive the code?

<a href="#" onclick="sendCode();return false;">
Resend Code
</a>

</small>

</div>

</div>

<!-- STEP 3 -->

<div class="step" id="step3">

<div class="text-center mb-4">

<i class="fa-solid fa-lock fa-3x text-primary mb-3"></i>

<h5>Create New Password</h5>

<p class="text-muted">

Your new password must be at least 6 characters long.

</p>

</div>

<div class="mb-3">

<input
type="password"
id="newPassword"
class="form-control"
placeholder="New Password">

</div>

<div class="mb-3">

<input
type="password"
id="confirmPassword"
class="form-control"
placeholder="Confirm Password">

</div>

<button
class="btn btn-primary w-100"
onclick="resetPassword()">

<i class="fa-solid fa-key me-2"></i>

Reset Password

</button>

</div>

<div class="footer">

<hr>

<a href="login.php">

<i class="fa-solid fa-arrow-left me-2"></i>

Back to Login

</a>

</div>

</div>

</div>

<script src="jquery-3.7.1.min.js"></script>
<script src="vendor/js/bootstrap.bundle.min.js"></script>
<script src="lang.js"></script>

<script>
const API_URL = "api/";
let selectedMethod = "sms";
let phoneNumber = "";

// SELECT SMS / WHATSAPP
function selectMethod(method, element){

    selectedMethod = method;

    $(".method-card").removeClass("active");

    $(element).addClass("active");

}

// SEND VERIFICATION CODE
function sendCode(){

    phoneNumber = $("#phone").val().trim();

    if(phoneNumber === ""){

        alert("Please enter your phone number.");

        return;

    }

    $.ajax({

        url: API_URL + "send-reset-code.php",

        method: "POST",

        dataType: "json",

        data:{
            phone: phoneNumber,
            method: selectedMethod
        },

        success:function(res){

            alert(res.message);

            if(res.success){

                $("#phoneDisplay").text(phoneNumber);

                $("#step1").removeClass("active");
                $("#step2").addClass("active");

                $("#progressBar").css("width","66%");

            }

        },

        error:function(){

            alert("Unable to send verification code.");

        }

    });

}

// VERIFY CODE
let verifiedCode = "";

function verifyCode(){

    const enteredCode = $("#verificationCode").val().trim();

    $.ajax({

        url: API_URL + "verify-reset-code.php",

        method:"POST",

        dataType:"json",

        data:{

            phone: phoneNumber,

            code: enteredCode

        },

        success:function(res){

            alert(res.message);

            if(res.success){

                verifiedCode = enteredCode;

                $("#step2").removeClass("active");
                $("#step3").addClass("active");

                $("#progressBar").css("width","100%");

            }

        }

    });

}

// RESET PASSWORD
function resetPassword(){

    let pass = $("#newPassword").val();
    let confirm = $("#confirmPassword").val();

    if(pass !== confirm){

        alert("Passwords do not match.");

        return;

    }

    if(pass.length < 8){

        alert("Password must be at least 8 characters.");

        return;

    }

    $.ajax({

        url: API_URL + "reset-password.php",

        method:"POST",

        dataType:"json",

        data:{

            phone: phoneNumber,

            code: verifiedCode,

            password: pass

        },

        success:function(res){

            alert(res.message);

            if(res.success){

                window.location.href="login.php";

            }

        }

    });

}

// BACK TO STEP 1
function backStep1(){

    $("#step2").removeClass("active");

    $("#step1").addClass("active");

    $("#progressBar").css("width","33%");

}

</script>

<script src="errors.js?v=3"></script>
</body>
</html>