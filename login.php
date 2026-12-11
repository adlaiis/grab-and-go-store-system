<?php
require_once "databaseConnection.php";
require_once "helpers.php";
session_start();

// already logged in? go straight to your dashboard
if (isset($_SESSION['user_id'])) {
    $home = ['Admin' => 'admin/a_dashboard.php', 'Employee' => 'employee/e_dashboard.php', 'Cashier' => 'cashier/c_dashboard.php'];
    if (isset($home[$_SESSION['role'] ?? ''])) {
        header("Location: " . $home[$_SESSION['role']]);
        exit;
    }
}

$logoutSuccess = false;
$accountDeleted = false;

if (!empty($_SESSION['logout_success_flash'])) {
    $logoutSuccess = true;
    unset($_SESSION['logout_success_flash']);
}

if (!empty($_SESSION['account_deleted_flash'])) {
    $accountDeleted = true;
    unset($_SESSION['account_deleted_flash']);
}

//login
if (isset($_POST['sub'])) {
    $email = trim($_POST['email'] ?? '');
    $passwordPlain = $_POST['password'] ?? '';

    // look the account up by email or username (prepared statement: input can't change the query)
    $result = db_query($conn, "SELECT * FROM users WHERE email = ? OR username = ? LIMIT 1", "ss", $email, $email);
    $fieldnames = ($result && $result->num_rows == 1) ? $result->fetch_assoc() : null;

    $passwordOk = false;
    $needsRehash = false;

    if ($fieldnames) {
        $stored = $fieldnames['password'];

        if (password_get_info($stored)['algo'] !== null && password_get_info($stored)['algo'] !== 0) {
            // current format: bcrypt hash made by password_hash()
            $passwordOk = password_verify($passwordPlain, $stored);
            $needsRehash = $passwordOk && password_needs_rehash($stored, PASSWORD_DEFAULT);
        } else {
            // older accounts: plain text or MD5 (possibly applied several times by old edit pages).
            // if one matches, the password is upgraded to a secure hash below.
            $check = $passwordPlain;
            for ($i = 0; $i <= 5 && !$passwordOk; $i++) {
                if (hash_equals((string)$stored, $check)) {
                    $passwordOk = true;
                }
                $check = md5($check);
            }
            $needsRehash = $passwordOk;
        }
    }

    if ($passwordOk) {
        // upgrade old/weak password storage to password_hash()
        if ($needsRehash) {
            $newHash = password_hash($passwordPlain, PASSWORD_DEFAULT);
            db_query($conn, "UPDATE users SET password = ? WHERE user_id = ?", "si", $newHash, (int)$fieldnames['user_id']);
        }

        //checks if the account still needs otp
        if ($fieldnames['status'] == 'Pending') {
            $otp = $fieldnames['otp'];

            if ($otp <= 0) {
                // cryptographically secure 6-digit code
                $otp = random_int(0, 999999);
                db_query($conn, "UPDATE users SET otp = ? WHERE user_id = ?", "ii", $otp, (int)$fieldnames['user_id']);
            }

            $_SESSION['pending_user_id'] = $fieldnames['user_id'];
            $_SESSION['pending_email'] = $fieldnames['email'];

            //send otp before going to the otp page
            send_otp_verification($fieldnames['full_name'], $fieldnames['email'], $otp);

            header("Location: otpVerification.php");
            exit;
        }

        // new session id after login (prevents session fixation)
        session_regenerate_id(true);

        $_SESSION['user_id'] = $fieldnames['user_id'];
        $_SESSION['full_name'] = $fieldnames['full_name'];
        $_SESSION['role'] = $fieldnames['role'];

        if($fieldnames['img_path'] != ""){
            $_SESSION['img_path'] = $fieldnames['img_path'];
        } else {
            $_SESSION['img_path'] = 'default-photo.png';
        }

        //logs
        log_activity($conn, 'Logged In', $_SESSION['user_id']);

        if ($_SESSION['role'] == 'Admin') {
            header("Location: admin/a_dashboard.php");
            exit;
        } elseif ($_SESSION['role'] == 'Employee') {
            header("Location: employee/e_dashboard.php");
            exit;
        } elseif ($_SESSION['role'] == 'Cashier') {
            header("Location: cashier/c_dashboard.php");
            exit;
        }

        $loginError = "Invalid role.";
    } else {
        // same message whether the username or the password was wrong
        $loginError = "Incorrect username or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grab&Go - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="css/login.css?v=2">
    
    <!-- fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=League+Spartan:wght@100..900&family=Quicksand:wght@300..700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/v4-shims.min.css">  <!-- older icon names (fa-sign-out etc.) -->
</head>
<body style="min-height: 100vh; display: flex; align-items: center; justify-content: center;">
    <div class="login-container">
        <div class="login-card">
            <!-- logo -->
            <div class="logo-section">
                <img src="photos/logo4.png" alt="Grab&Go Logo" class="company-logo">
                <div class="company-info">
                    <h1 class="company-name">Grab&Go</h1>
                    <p class="company-type">MINI GROCERY</p>
                </div>
            </div>

            <!-- welcome text -->
            <h2 class="welcome-text">Welcome to Grab&Go</h2>

            <!-- login form -->
            <form id="loginForm" method="POST" action="">
                <!-- Email input -->
                <div class="form-group">
                    <i class="fa fa-envelope input-icon"></i>
                    <input 
                        type="text" 
                        class="form-control" 
                        id="email" 
                        name="email"
                        placeholder="Enter your email or username"
                        required
                    >
                    <div class="error-message" id="emailError"></div>
                </div>

                <!-- Password input -->
                <div class="form-group">
                    <i class="fa fa-lock input-icon"></i>
                    <input 
                        type="password" 
                        class="form-control" 
                        id="password" 
                        name="password"
                        placeholder="Enter your password"
                        required
                    >
                    <div class="error-message" id="passwordError"></div>
                </div>

                <!-- Submit button -->
                <button type="submit" class="login-btn" name="sub">
                    <i class="fa fa-sign-in me-2"></i>LOG IN
                </button>

                <!-- error message -->
                <div class="error-message" id="formError" style="display: block; text-align: center; margin-top: 1rem;"></div>
            </form>
           
        </div>
    </div>

    <!-- bootstrap link -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>

    <!-- sweet alert link -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        //validation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            const emailError = document.getElementById('emailError');
            const passwordError = document.getElementById('passwordError');
            const formError = document.getElementById('formError');

            let isValid = true;

            //reset error
            emailError.style.display = 'none';
            passwordError.style.display = 'none';
            formError.style.display = 'none';

            //email validation
            if (!email) {
                e.preventDefault();
                emailError.textContent = 'Email or username is required';
                emailError.style.display = 'block';
                isValid = false;
            }

            //password validation
            if (!password) {
                e.preventDefault();
                passwordError.textContent = 'Password is required';
                passwordError.style.display = 'block';
                isValid = false;
            }
        });

        //clear error
        document.getElementById('email').addEventListener('input', function() {
            document.getElementById('emailError').style.display = 'none';
        });

        document.getElementById('password').addEventListener('input', function() {
            document.getElementById('passwordError').style.display = 'none';
        });
    </script>
</body>
</html>

<?php if (!empty($loginError)) { ?>
<script>
    Swal.fire({
        position: "center",
        icon: "error",
        title: <?php echo json_encode($loginError); ?>,
        showConfirmButton: false,
        timer: 3000,
        background: "#16252b",
        color: "#e8e8e8",
        confirmButtonColor: "#335561"
    });
</script>
<?php } ?>

<?php if ($logoutSuccess) { ?>
<script>
    Swal.fire({
        position: "center",
        icon: "success",
        title: "Logged out successfully.",
        showConfirmButton: false,
        timer: 2000,
        background: "#16252b",
        color: "#e8e8e8",
        confirmButtonColor: "#335561"
    });
</script>
<?php } ?>

<?php if ($accountDeleted) { ?>
<script>
    Swal.fire({
        position: "center",
        icon: "warning",
        title: "Account no longer exists.",
        text: "Please contact the admin.",
        showConfirmButton: true,
        background: "#16252b",
        color: "#e8e8e8",
        confirmButtonColor: "#335561"
    });
</script>
<?php } ?>
