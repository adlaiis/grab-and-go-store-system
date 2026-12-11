<?php
require_once "databaseConnection.php";
require_once "helpers.php";
session_start();

$message = "";
$messageType = "";

if(isset($_POST['ver'])){
    $userotp = $_POST['otp'];

    if(isset($_SESSION['pending_user_id'])){
        $pendingUserId = $_SESSION['pending_user_id'];
    } else {
        $pendingUserId = "";
    }

    //check otp (prepared statements)
    $userotp = trim((string)$userotp);
    if(!ctype_digit($userotp)){
        $userotp = "-1"; // not a number: can never match
    }

    // the code is only checked against the account that just logged in,
    // so nobody can guess codes to activate other people's accounts
    if($pendingUserId != ""){
        $result = db_query($conn, "SELECT * FROM users WHERE otp = ? AND status = 'Pending' AND user_id = ?", "ii", (int)$userotp, (int)$pendingUserId);
    } else {
        $result = false;
    }

    if($result && $result->num_rows == 1){
        $fieldnames = $result->fetch_assoc();

        db_query($conn, "UPDATE users SET otp = NULL, status = 'Active' WHERE user_id = ?", "i", (int)$fieldnames['user_id']);

        unset($_SESSION['pending_user_id']);
        unset($_SESSION['pending_email']);

        $message = "Account Activated";
        $messageType = "success";
    } else {
        $message = "Invalid OTP";
        $messageType = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grab&Go - OTP Verification</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="css/login.css?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=League+Spartan:wght@100..900&family=Quicksand:wght@300..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/v4-shims.min.css">  <!-- older icon names (fa-sign-out etc.) -->
</head>
<body style="min-height: 100vh; display: flex; align-items: center; justify-content: center;">
    <div class="login-container">
        <div class="login-card">
            <div class="logo-section">
                <img src="photos/logo4.png" alt="Grab&Go Logo" class="company-logo">
                <div class="company-info">
                    <h1 class="company-name">Grab&Go</h1>
                    <p class="company-type">MINI GROCERY</p>
                </div>
            </div>

            <h2 class="welcome-text">OTP Verification</h2>

            <form id="otpForm" method="POST" action="">
                <div class="form-group">
                    <i class="fa fa-key input-icon"></i>
                    <input
                        type="text"
                        class="form-control"
                        id="otp"
                        name="otp"
                        placeholder="Enter OTP"
                        minlength="6"
                        maxlength="6"
                        pattern="[0-9]{6}"
                        required
                    >
                    <div class="error-message" id="otpError"></div>
                </div>

                <button type="submit" class="login-btn" name="ver">
                    <i class="fa fa-check me-2"></i>VERIFY
                </button>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('otpForm').addEventListener('submit', function(e) {
            const otp = document.getElementById('otp').value.trim();
            const otpError = document.getElementById('otpError');
            otpError.style.display = 'none';

            if (!/^[0-9]{6}$/.test(otp)) {
                e.preventDefault();
                otpError.textContent = 'Please enter the 6-digit OTP';
                otpError.style.display = 'block';
            }
        });
    </script>

    <?php if ($messageType === 'success') { ?>
    <script>
        Swal.fire({
            position: "center",
            icon: "success",
            title: "Account Activated",
            text: "Redirecting to login...",
            showConfirmButton: false,
            timer: 3000,
            background: "#16252b",
            color: "#e8e8e8"
        }).then(() => {
            window.location.href = "login.php";
        });
    </script>
    <?php } elseif ($messageType === 'error') { ?>
    <script>
        Swal.fire({
            position: "center",
            icon: "error",
            title: "Invalid OTP",
            text: "Please check your code and try again.",
            showConfirmButton: true,
            background: "#16252b",
            color: "#e8e8e8",
            confirmButtonColor: "#335561"
        });
    </script>
    <?php } ?>
</body>
</html>
