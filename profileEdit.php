<?php
require_once "databaseConnection.php";
require_once "helpers.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "refresh.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$id = (int)$_SESSION['user_id'];
$result = db_query($conn, "SELECT * FROM users WHERE user_id = ?", "i", $id);

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
} else {
    header("Location: login.php");
    exit;
}

$dashboardLink = "dashboard.php";
$usersLink = "users.php";
$activityLink = "activityLogs.php";
$inventoryLink = "inventory.php";
$transactionsLink = "transactions.php";
$salesLink = "sales.php";

if ($_SESSION['role'] == "Admin") {
    $dashboardLink = "admin/a_dashboard.php";
    $usersLink = "admin/a_users.php";
    $activityLink = "admin/a_activityLogs.php";
    $inventoryLink = "admin/a_inventory.php";
    $transactionsLink = "admin/a_transactions.php";
    $salesLink = "admin/a_sales.php";
} elseif ($_SESSION['role'] == "Employee") {
    $dashboardLink = "employee/e_dashboard.php";
    $inventoryLink = "employee/e_inventory.php";
    $transactionsLink = "employee/e_transactions.php";
    $salesLink = "employee/e_sales.php";
} elseif ($_SESSION['role'] == "Cashier") {
    $dashboardLink = "cashier/c_dashboard.php";
    $transactionsLink = "cashier/c_transactions.php";
    $salesLink = "cashier/c_sales.php";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile</title>
    <script src="https://use.fontawesome.com/0c7a3095b5.js"></script>
    <link rel="stylesheet" href="mainContainer.css?v=<?php echo time(); ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <!-- fonts:quicksand, league spartan -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Host+Grotesk:ital,wght@0,300..800;1,300..800&family=League+Spartan:wght@100..900&family=Lobster&family=Nunito:ital,wght@0,200..1000;1,200..1000&family=Quicksand:wght@300..700&display=swap" rel="stylesheet">
</head>

<body style="font-family: 'Quicksand', sans-serif; background:#16252b;">
    <div class="container-fluid">
        <div class="row" id="mainContainer">
            <!-- sidebar-left -->
            <div class="col-2 sidebar min-vh-100">
                <!-- company name and logo -->
                <div class="px-2 py-4">
                    <div class="d-flex align-items-center gap-2">
                        <img src="photos/logo4.png" alt="logo" class="company-logo">

                        <!-- text -->
                        <div class="d-flex flex-column company-name-type">
                            <div class="company-name fw-bold text-white">Grab&Go</div>
                            <div class="company-type">Mini Grocery</div>
                        </div>
                    </div>
                </div>

                <!-- naviagtion tabs -->
                <div class="d-flex flex-column">
                    <a href="<?php echo $dashboardLink; ?>" class=" sidebar-tab fw-bold">
                    <i class="fa fa-cubes me-2"></i>Dashboard
                    </a>

                    <?php if ($_SESSION['role'] == "Admin") { ?>
                    <a href="<?php echo $usersLink; ?>" class="sidebar-tab fw-bold">
                    <i class="fa fa-users me-2"></i>Users
                    </a>

                    <a href="<?php echo $activityLink; ?>" class="sidebar-tab fw-bold">
                    <i class="fa fa-list me-2"></i>Activity Logs
                    </a>
                    <?php } ?>

                    <?php if ($_SESSION['role'] != "Cashier") { ?>
                    <a href="<?php echo $inventoryLink; ?>" class="sidebar-tab fw-bold">
                    <i class="fa fa-database me-2"></i>Inventory
                    </a>
                    <?php } ?>

                    <a href="<?php echo $transactionsLink; ?>" class="sidebar-tab fw-bold">
                    <i class="fa fa-area-chart me-2"></i>Transactions
                    </a>

                    <a href="<?php echo $salesLink; ?>" class="sidebar-tab fw-bold">
                    <i class="fa fa-shopping-bag me-2"></i>Sales
                    </a>

                    <a href="logout.php" class="logout fw-bold">
                    <i class="fa fa-sign-out me-2"></i>Log Out
                    </a>
                </div>
            </div>

            <!-- content-right -->
            <div class="col main">
                <!-- header -->
                <div class="row pt-4 pb-1 align-items-center">
                    <div class="col ps-5 fw-bold text-start" id="title">
                        Edit Profile
                    </div>

                    <!-- Profile -->
                    <div class="col d-flex justify-content-end pe-4">
                        <div class="d-flex align-items-center gap-3">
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

                            <img src="<?php echo htmlspecialchars($_SESSION['img_path'] ?? 'default-photo.png'); ?>"
                                alt=""
                                class="user-picture"
                            >
                        </div>
                    </div>
                </div>

                <hr id="hr">

                <!-- main content -->
                <div class="row">
                    <div class="col px-5">
                        <form action="" method="post" enctype="multipart/form-data">
                            <div class="d-flex align-items-center pt-2">
                                <div class="me-2 title">Change Personal Information</div>
                                <hr class="flex-grow-1">
                            </div>

                            <!-- fullname -->
                            <div class="row mt-3">
                                <div class="col ps-5">
                                    <label class="form-label label">Fullname</label>
                                    <input type="text" name="fullname" class="form-control input" value="<?php echo htmlspecialchars($row['full_name']); ?>" required>
                                </div>
                            </div>

                            <!-- email -->
                            <div class="row mt-4">
                                <div class="col ps-5">
                                    <label class="form-label label">Email</label>
                                    <input type="email" name="email" class="form-control input" value="<?php echo htmlspecialchars($row['email']); ?>" required>
                                </div>
                            </div>

                            <div class="d-flex align-items-center pt-2 mt-4">
                                <div class="me-2 title">Change Login Details</div>
                                <hr class="flex-grow-1">
                            </div>

                            <!-- image preview and image input -->
                            <div class="row mt-3">
                                <label class="form-label label ps-5">Profile Picture</label>
                                <div class="col ps-5 text-center">
                                    <img src="<?php echo ($row['img_path'] != '') ? htmlspecialchars($row['img_path']) : 'default-photo.png'; ?>"
                                        alt=" " id="preview" width="100" height="100" class="img-thumbnail mb-4 mb-5">
                                    <input type="file" name="upload_img" accept="image/jpeg,image/png,image/gif,image/webp" class="form-control my-2" onchange="previewimg(event);">
                                </div>
                            </div>

                            <!-- username and password -->
                            <div class="row mt-3">
                                <div class="col ps-5">
                                    <label class="form-label label">Username</label>
                                    <input type="text" name="username" class="form-control input" value="<?php echo htmlspecialchars($row['username']); ?>" required>
                                </div>

                                <div class="col ps-5">
                                    <label class="form-label label">Password</label>
                                    <input type="password" name="password" class="form-control input" placeholder="Enter new password or keep blank">
                                </div>
                            </div>

                            <div class="row mt-5 text-end">
                                <div class="col">
                                    <a href="<?php echo $dashboardLink; ?>"><input type="button" value="Cancel" class="green-btn me-3"></a>
                                    <input type="submit" value="Save Changes" class="green-btn" name="saveProfile">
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
<!-- image function -->
<script>
    function previewimg(event) {
        var displayimg = document.getElementById("preview");
        displayimg.src = URL.createObjectURL(event.target.files[0]);
    }
</script>

<!-- logout -->
<script src="logoutConfirm.js"></script>

<!-- profile link -->
<script src="profileLink.js"></script>
</body>

<!-- sweetalert -->
<?php
if(isset($_POST['saveProfile'])){
    $fullname = ucwords(trim($_POST['fullname']));
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password'] ?? '');

    $img_path = $row['img_path'];
    if($img_path == ""){
        $img_path = "default-photo.png";
    }

    $uploadRejected = false;

    //upload new picture if there is one (images only, saved under a random name)
    if (!empty($_FILES['upload_img']['name'])) {
        $newPhoto = save_profile_photo($_FILES['upload_img']);
        if ($newPhoto !== null) {
            $img_path = $newPhoto;
        } else {
            $uploadRejected = true;
        }
    }

    try {
        if ($uploadRejected) {
            $result = false;
        } elseif ($password != "") {
            // new password: store a secure hash, never the password itself
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $result = db_query($conn, "UPDATE users SET full_name = ?, email = ?, username = ?, password = ?, img_path = ? WHERE user_id = ?",
                "sssssi", $fullname, $email, $username, $hashedPassword, $img_path, $id);
        } else {
            $result = db_query($conn, "UPDATE users SET full_name = ?, email = ?, username = ?, img_path = ? WHERE user_id = ?",
                "ssssi", $fullname, $email, $username, $img_path, $id);
        }
    } catch (mysqli_sql_exception $e) {
        // e.g. username or email already used by another account
        $result = false;
    }

    if($result == True){
        //logs
        log_activity($conn, "Edited Own Profile", (int)$_SESSION['user_id']);

        require_once "refresh.php";
        ?>
        <script>
            Swal.fire({
                title: "Success!",
                text: "Profile updated successfully.",
                icon: "success",
                background: "#16252b",
                color: "#e8e8e8",
                confirmButtonColor: "#335561",
                showConfirmButton: true
            }).then(() => {
                window.location.href = "<?php echo $dashboardLink; ?>";
            });
        </script>
        <?php
    }
    else{
        ?>
        <script>
            Swal.fire({
                title: "Error!",
                text: <?php echo json_encode($uploadRejected ? "Profile picture must be a JPG, PNG, GIF or WEBP image under 2 MB." : "Failed to update profile. The username or email may already be in use."); ?>,
                icon: "error",
                background: "#16252b",
                color: "#e8e8e8",
                confirmButtonColor: "#335561",
                showConfirmButton: true
            });
        </script>
        <?php
    }
}
?>
</html>
