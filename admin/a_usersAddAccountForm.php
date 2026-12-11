<?php
    session_start();
    //role protection for every page
    // not logged in -> login page; logged in with another role -> that role's own dashboard
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../login.php");
        exit;
    }
    if (($_SESSION['role'] ?? '') !== 'Admin') {
        $home = ['Admin' => 'admin/a_dashboard.php', 'Employee' => 'employee/e_dashboard.php', 'Cashier' => 'cashier/c_dashboard.php'];
        header("Location: ../" . ($home[$_SESSION['role'] ?? ''] ?? 'logout.php'));
        exit;
    }

    require_once "../databaseConnection.php";
    require_once "../helpers.php";
    require_once "../refresh.php";

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save1'])) {
        if (!form_token_use()) {
            flash("info", "Already saved", "This form was already submitted, so it wasn't saved again.");
            redirect_to("a_users.php");
        }
        $in = validate_user_input($_POST['fullname'] ?? '', $_POST['email'] ?? '', $_POST['username'] ?? '', $_POST['role'] ?? '');
        $plainPassword = (string)($_POST['password'] ?? '');
        if ($in['success'] && strlen($plainPassword) < 6) {
            $in = ["success" => false, "message" => "Password must be at least 6 characters."];
        }
        if (!$in['success']) {
            flash("error", "Not saved", $in['message']);
            redirect_to("a_usersAddAccountForm.php");
        }

        $taken = db_query($conn, "SELECT user_id FROM users WHERE username = ? OR email = ?", "ss", $in['username'], $in['email']);
        if ($taken && $taken->num_rows > 0) {
            flash("error", "Not saved", "That username or email is already in use.");
            redirect_to("a_usersAddAccountForm.php");
        }

        // photo is saved only after everything else checks out
        $img_path = "default-photo.png";
        if (!empty($_FILES['upload_img']['name'])) {
            $newPhoto = save_profile_photo($_FILES['upload_img']);
            if ($newPhoto === null) {
                flash("error", "Not saved", "Profile picture must be a JPG, PNG, GIF or WEBP image under 2 MB.");
                redirect_to("a_usersAddAccountForm.php");
            }
            $img_path = $newPhoto;
        }

        // store a secure hash, never the password itself
        $password = password_hash($plainPassword, PASSWORD_DEFAULT);
        $otp = random_int(0, 999999);
        try {
            db_query($conn, "INSERT INTO users (full_name, role, username, password, email, img_path, status, otp)
                VALUES (?, ?, ?, ?, ?, ?, 'Pending', ?)",
                "ssssssi", $in['full_name'], $in['role'], $in['username'], $password, $in['email'], $img_path, $otp);
        } catch (mysqli_sql_exception $e) {
            flash("error", "Not saved", "Failed to create the account. Please try again.");
            redirect_to("a_usersAddAccountForm.php");
        }

        log_activity($conn, "Created New User Account: ".$in['full_name'], (int)$_SESSION['user_id']);
        $mailSent = send_account_credentials($in['full_name'], $in['email'], $in['username'], $plainPassword);
        $otpSent = send_otp_verification($in['full_name'], $in['email'], $otp);
        if ($mailSent && $otpSent) {
            flash("success", "Saved", "Account created. Login details and an activation code were emailed.");
        } else {
            flash("warning", "Account created", "The account was created, but the email couldn't be sent. Check the email settings in config.php.");
        }
        redirect_to("a_users.php");
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users</title>
    <link rel="stylesheet" href="../style.css?v=2">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <!-- fonts:quicksand, league spartan -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=League+Spartan:wght@100..900&family=Quicksand:wght@300..700&display=swap" rel="stylesheet">  

    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/v4-shims.min.css">  <!-- older icon names (fa-sign-out etc.) -->
    <link rel="stylesheet" href="../css/app.css?v=4">
</head>

<body style="font-family: 'Quicksand', sans-serif; background:#16252b;">    
    <div class="container-fluid">
        <div class="row" id="mainContainer">
            <!-- sidebar-left -->
            <div class="col-2 sidebar min-vh-100">
                <!-- company name and logo -->
                <div class="px-2 py-4">
                    <div class="d-flex align-items-center gap-2">

                        <!-- logo -->
                        <img src="../logo4.png"
                            alt="logo"
                            class="company-logo"
                        >

                        <!-- text -->
                        <div class="d-flex flex-column company-name-type">
                            <div class="company-name fw-bold text-white">Grab&Go</div>
                            <div class="company-type">Mini Grocery</div>
                        </div>

                    </div>
                </div>

                <!-- naviagtion tabs -->
                <div class="d-flex flex-column">

                    <a href="a_dashboard.php" class=" sidebar-tab fw-bold">
                    <i class="fa fa-cubes me-2"></i>Dashboard
                    </a>

                    <a href="a_users.php" class="sidebar-tab fw-bold"
                        style="background: linear-gradient(180deg, #2a4a3d, #6e7848) !important; border-radius: 6px; color: #fff;"                    
                    >
                    <i class="fa fa-users me-2"></i>Users
                    </a>

                    <a href="a_activityLogs.php" class="sidebar-tab fw-bold">
                    <i class="fa fa-list me-2"></i>Activity Logs
                    </a>

                    <a href="a_inventory.php" class="sidebar-tab fw-bold">
                    <i class="fa fa-database me-2"></i>Inventory
                    </a>


                    <a href="a_sales.php" class="sidebar-tab fw-bold">
                    <i class="fa fa-shopping-bag me-2"></i>Sales
                    </a>

                    <a href="#" class="logout fw-bold" id="logoutBtn">
                    <i class="fa fa-sign-out me-2"></i>Log Out
                    </a>

                </div>
            </div>

            <!-- content-right -->
            <div class="col main">
                <!-- header -->
                <div class="row pt-4 pb-1 align-items-center">
    
                    <!-- Title -->
                    <div class="col ps-5 fw-bold text-start" id="title" role="heading" aria-level="1">
                        Users
                    </div>

                    <!-- Search -->
                    <div class="col d-flex justify-content-center">
                        <form action="a_users.php" method="post">
                            <div class="input-group mb-4">
                                <!-- input -->
                                <input 
                                    type="search" 
                                    name="searchinput" 
                                    class="form-control searchbar" 
                                    placeholder="Search here" 
                                    value="<?php echo htmlspecialchars($_POST['searchinput'] ?? ''); ?>"
                                    autocomplete="off"
                                >
                                
                                <!-- search button (icon) -->
                                <button type="submit" name="btnsearch" class="input-group-text" id="search-icon-container">
                                    <i class="fa fa-search"></i>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Profile -->
                    <div class="col d-flex justify-content-end pe-4">
                        <div class="d-flex align-items-center gap-3">

                            <!-- name and role -->
                            <div class="d-flex flex-column align-items-end">

                                <div class="username fw-bold text-end pb-1">
                                    <?php echo htmlspecialchars($_SESSION['full_name'] ?? ''); ?>
                                </div>

                                <div class="username-bg d-inline-flex align-items-center px-3">
                                    <span class="user-position d-flex align-items-center">
                                        <i class="fa fa-user text-white me-2"></i>
                                        <?php echo htmlspecialchars($_SESSION['role'] ?? ''); ?>
                                    </span>
                                </div>

                            </div>

                            <img src="../<?php echo htmlspecialchars($_SESSION['img_path'] ?? ''); ?>"
                                alt=""
                                class="rounded-circle me-2"
                                width="40"
                                height="40"
                            >
                        </div>
                    </div>
                </div>

                <hr id="hr">

                <!-- main content -->
                <div class="row">
                    <div class="col px-5">
                        <form action="" method="post" enctype="multipart/form-data">
                            <?php echo form_token_field(); ?>
                            <div class="d-flex align-items-center pt-2">
                                <div class="me-2 title">Personal Information</div>
                                <hr class="flex-grow-1">
                            </div>

                            <!-- fullname -->
                            <div class="row mt-3">
                                <div class="col ps-5">
                                    <label for="" class="form-label label">Fullname</label>
                                    <input type="text" name="fullname" maxlength="100" id="" class="form-control input" placeholder="Enter fullname" required>
                                </div>
                            </div>

                            <!-- email -->
                            <div class="row mt-4">
                                <div class="col ps-5">
                                    <label for="" class="form-label label">Email</label>
                                    <input type="email" name="email" id="" class="form-control input" placeholder="Enter email" required>
                                </div>
                            </div>

                            <!-- role -->
                            <div class="row mt-4">
                                <div class="col ps-5">
                                    <label for="" class="form-label label">Role</label>
                                    <select name="role" id="" class="form-select input" required>
                                        <option disabled selected>-- Select role -- </option>
                                        <option value="Admin">Admin</option>
                                        <option value="Employee">Employee</option>
                                        <option value="Cashier">Cashier</option>
                                    </select>
                                </div>
                            </div>

                            <div class="d-flex align-items-center pt-2 mt-4">
                                <div class="me-2 title">Account Creation</div>
                                <hr class="flex-grow-1">
                            </div>

                            <!-- image preview and image input -->
                            <div class="row mt-3">
                                <label for="" class="form-label label ps-5">Profile Picture</label>
                                <div class="col ps-5 text-center">
                                    <img 
                                        src="../default-photo.png" 
                                        alt="Profile Preview" 
                                        id="preview" 
                                        width="100" 
                                        height="100" 
                                        class="img-thumbnail mb-4"
                                    />
                                    <input type="file" name="upload_img" id="" class="form-control my-2 input" onchange="previewimg(event);">
                                </div>
                            </div>

                            <!-- username and password -->
                            <div class="row mt-3">
                                <div class="col ps-5">
                                    <label for="" class="form-label label">Username</label>
                                    <input type="text" name="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]{3,50}" title="3–50 letters, numbers, dots, dashes or underscores" id="" class="form-control input" placeholder="Enter username" required>
                                </div>

                                <div class="col ps-5">
                                    <label for="" class="form-label label">Password</label>
                                    <input type="password" name="password" minlength="6" id="" class="form-control input" placeholder="Enter password" required>
                                </div>
                            </div>

                            <div class="row mt-5 mb-5 text-end">
                                <div class="col">
                                    <a href="a_users.php"><input type="button" value="Cancel" class="green-btn me-3"></a>
                                    <input type="submit" value="Save" class="green-btn" name="save1">
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
<!-- bootstrap link -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<!-- sweet alert link -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script> 
<!-- script -->
<script>
    //clear search
    document.querySelector('input[name="searchinput"]').addEventListener('input', function () {
        if (this.value === '') {
            window.location.href = 'a_users.php';
        }
    });

    //press enter to search
    document.querySelector('input[name="searchinput"]').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            this.form.querySelector('button[name="btnsearch"]').click();
        }
    });

</script>
<!-- image function -->
<script>
    function previewimg(event) {
        var displayimg = document.getElementById("preview");
        displayimg.src = URL.createObjectURL(event.target.files[0]);
    }
</script>

<!-- logout -->
<script>
    document.getElementById("logoutBtn").addEventListener("click", function(e) {

        e.preventDefault();

        const logoutBtn = this;

        Swal.fire({
            title: 'Are you sure?',
            text: "You will be logged out.",
            icon: 'warning',
            background: "#16252b",
            color: "#e8e8e8",
            confirmButtonColor: "#335561",
            showCancelButton: true

        }).then((result) => {

            if (result.isConfirmed) {
                logoutBtn.style.pointerEvents = "none";
                window.location.href = "../logout.php";
            }

        });

    });
</script>


<!-- profile link -->
<script src="../profileLink.js"></script>

<!-- saved/deleted messages, and double-click protection -->
<?php flash_render(); ?>
<script src="../formGuard.js?v=2"></script>
<script src="../mobileNav.js?v=4"></script>
</body>

</html>
