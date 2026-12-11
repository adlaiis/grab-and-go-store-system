<?php
session_start();

//role protection for every page - ADMIN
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

if(isset($_GET['id'])){
    $id = (int)$_GET['id'];

    $result = db_query($conn, "SELECT * FROM users WHERE user_id = ?", "i", $id);

    if($result && $result->num_rows > 0){
        $row = $result->fetch_assoc();
    } 
} 

// ---- save (Post/Redirect/Get)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save1'])) {
    $id = (int)($_GET['id'] ?? 0);
    if (empty($row)) {
        flash("error", "Not found", "That account no longer exists.");
        redirect_to("a_users.php");
    }
    if (!form_token_use()) {
        flash("info", "Already saved", "This form was already submitted, so it wasn't saved again.");
        redirect_to("a_users.php");
    }
    $in = validate_user_input($_POST['fullname'] ?? '', $_POST['email'] ?? '', $_POST['username'] ?? '', $_POST['role'] ?? '');
    $passwordInput = (string)($_POST['password'] ?? '');
    if ($in['success'] && $passwordInput !== '' && strlen($passwordInput) < 6) {
        $in = ["success" => false, "message" => "Password must be at least 6 characters."];
    }
    // never leave the system without an admin
    if ($in['success'] && $row['role'] === 'Admin' && $in['role'] !== 'Admin' && active_admin_count($conn, $id) === 0) {
        $in = ["success" => false, "message" => "This is the last admin account, so its role can't be changed. Make another user an admin first."];
    }
    if ($in['success']) {
        $taken = db_query($conn, "SELECT user_id FROM users WHERE (username = ? OR email = ?) AND user_id <> ?", "ssi", $in['username'], $in['email'], $id);
        if ($taken && $taken->num_rows > 0) {
            $in = ["success" => false, "message" => "That username or email is already used by another account."];
        }
    }
    if (!$in['success']) {
        flash("error", "Not saved", $in['message']);
        redirect_to("a_usersEdit.php?id=" . $id);
    }

    $password = $passwordInput === '' ? $row['password'] : password_hash($passwordInput, PASSWORD_DEFAULT);
    $oldImage = (string)$row['img_path'];
    $img_path = $oldImage !== '' ? $oldImage : "default-photo.png";

    //upload new picture if there is one (images only, saved under a random name)
    if (!empty($_FILES['upload_img']['name'])) {
        $newPhoto = save_profile_photo($_FILES['upload_img']);
        if ($newPhoto === null) {
            flash("error", "Not saved", "Profile picture must be a JPG, PNG, GIF or WEBP image under 2 MB.");
            redirect_to("a_usersEdit.php?id=" . $id);
        }
        $img_path = $newPhoto;
    }

    db_query($conn, "UPDATE users SET full_name = ?, email = ?, role = ?, username = ?, password = ?, img_path = ? WHERE user_id = ?",
        "ssssssi", $in['full_name'], $in['email'], $in['role'], $in['username'], $password, $img_path, $id);

    // remove the old picture once it has been replaced (only files inside user_photos/)
    if ($img_path !== $oldImage && strpos($oldImage, "user_photos/") === 0
        && basename($oldImage) !== "default-photo.png" && file_exists("../".$oldImage)) {
        unlink("../".$oldImage);
    }

    log_activity($conn, "Edited User Account (ID: ".$id.")", (int)$_SESSION['user_id']);
    flash("success", "Saved", "User account updated successfully.");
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

<body style="font-family: 'Quicksand', sans-serif; background:#16252b;">    <div class="container-fluid">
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
                                class="rounded-circle me-3"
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
                                <div class="me-2 title"> Change Personal Information</div>
                                <hr class="flex-grow-1">
                            </div>

                            <!-- fullname -->
                            <div class="row mt-3">
                                <div class="col ps-5">
                                    <label for="" class="form-label label">Fullname</label>
                                    <input 
                                        type="text" 
                                        name="fullname" maxlength="100" 
                                        class="form-control input" 
                                        value="<?php echo htmlspecialchars($row['full_name']); ?>" 
                                        required
                                    >
                                </div>
                            </div>

                            <!-- email -->
                            <div class="row mt-4">
                                <div class="col ps-5">
                                    <label for="" class="form-label label">Email</label>
                                    <input 
                                        type="email" 
                                        name="email" 
                                        class="form-control input" 
                                        value="<?php echo htmlspecialchars($row['email']); ?>" 
                                        required
                                    >
                                </div>
                            </div>

                            <!-- role -->
                            <div class="row mt-4">
                                <div class="col ps-5">
                                    <label for="" class="form-label label">Role</label>
                                    <select name="role" class="form-select input">
                                        <option value="Admin" <?php if($row['role']=="Admin") echo "selected"; ?>>Admin</option>
                                        <option value="Employee" <?php if($row['role']=="Employee") echo "selected"; ?>>Employee</option>
                                        <option value="Cashier" <?php if($row['role']=="Cashier") echo "selected"; ?>>Cashier</option>
                                    </select>
                                </div>
                            </div>

                            <div class="d-flex align-items-center pt-2 mt-4">
                                <div class="me-2 title">Change Login Details </div>
                                <hr class="flex-grow-1">
                            </div>

                            <!-- image preview and image input -->
                            <div class="row mt-3">
                                <label for="" class="form-label label ps-5">Profile Picture</label>
                                <div class="col ps-5 text-center">
                                    <img src="../<?php echo ($row['img_path'] != '') ? $row['img_path'] : 'default-photo.png'; ?>" 
                                        alt=" " id="preview" width=100 height=100 class="img-thumbnail mb-4 mb-5">
                                    <input type="file" name="upload_img" id="" class="form-control my-2" onchange="previewimg(event);">
                                </div>
                            </div>

                            <!-- username and password -->
                            <div class="row mt-3">
                                <div class="col ps-5">
                                    <label for="" class="form-label label">Username</label>
                                    <input 
                                        type="text" 
                                        name="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]{3,50}" title="3–50 letters, numbers, dots, dashes or underscores" 
                                        class="form-control input" 
                                        value="<?php echo htmlspecialchars($row['username']); ?>" 
                                        required
                                    >
                                </div>

                                <div class="col ps-5">
                                    <label for="" class="form-label label">Password</label>
                                    <input 
                                        type="password" 
                                        name="password" minlength="6" 
                                        class="form-control input" 
                                        placeholder="Enter new password or keep blank"
                                    >
                                </div>
                            </div>

                            <div class="row mt-5 mb-5 text-end">
                                <div class="col">
                                    <a href="a_users.php"><input type="button" value="Cancel" class="green-btn me-3"></a>
                                    <input type="submit" value="Save Changes" class="green-btn" name="save1">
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
