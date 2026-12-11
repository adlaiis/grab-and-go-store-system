<?php
session_start();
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

    $selectsql = "SELECT product_id, product_name, description, price, quantity_available, is_archived FROM products WHERE product_id = ?";
    $result = db_query($conn, $selectsql, "i", $id);

    if($result && $result->num_rows > 0){
        $row = $result->fetch_assoc();
    }
}

// archived products can't be edited
if (!empty($row) && (int)$row['is_archived'] === 1) {
    $row = null;
}

// ---- save (Post/Redirect/Get)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['saveProduct'])) {
    $editId = (int)($_GET['id'] ?? 0);
    if (empty($row)) {
        flash("error", "Not found", "That product no longer exists.");
        redirect_to("a_inventory.php");
    }
    if (!form_token_use()) {
        flash("info", "Already saved", "This form was already submitted, so it wasn't saved again.");
        redirect_to("a_inventory.php");
    }
    $in = validate_product_input($_POST['product_name'] ?? '', $_POST['description'] ?? '', $_POST['price'] ?? '', $_POST['quantity_available'] ?? '');
    if (!$in['success']) {
        flash("error", "Not saved", $in['message']);
        redirect_to("a_inventoryEdit.php?id=" . $editId);
    }
    db_query($conn, "UPDATE products SET product_name = ?, description = ?, price = ?, quantity_available = ? WHERE product_id = ?",
        "ssdii", $in['name'], $in['description'], $in['price'], $in['quantity'], $editId);
    log_activity($conn, "Edited Product: ".$in['name'], (int)$_SESSION['user_id']);
    flash("success", "Saved", "Product updated successfully.");
    redirect_to("a_inventory.php");
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory</title>
    <!-- font awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/v4-shims.min.css">  <!-- older icon names (fa-sign-out etc.) -->
    <link rel="stylesheet" href="../css/mainContainer.css?v=2">
    <link rel="stylesheet" href="../css/inventory.css?v=2">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <!-- fonts:quicksand, league spartan -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=League+Spartan:wght@100..900&family=Quicksand:wght@300..700&display=swap" rel="stylesheet">  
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
                        <img src="../photos/logo4.png" alt="logo" class="company-logo">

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

                    <a href="a_users.php" class="sidebar-tab fw-bold">
                        <i class="fa fa-users me-2"></i>Users
                    </a>

                    <a href="a_activityLogs.php" class="sidebar-tab fw-bold">
                        <i class="fa fa-list me-2"></i>Activity Logs
                    </a>

                    <a href="a_inventory.php" class=" sidebar-tab fw-bold" 
                        style="background: linear-gradient(180deg, #2a4a3d, #6e7848) !important; border-radius: 6px; color: #fff;"
                    >
                        <i class="fa fa-database me-2"></i>Inventory
                    </a>


                    <a href="a_sales.php" class="sidebar-tab fw-bold">
                        <i class="fa fa-shopping-bag me-2"></i>Sales
                    </a>

                    <a href="../logout.php" class="logout fw-bold">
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
                        Inventory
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
                                        <i class="fa fa-user text-white me-2"></i><?php echo htmlspecialchars($_SESSION['role'] ?? ''); ?></span>
                                </div>

                            </div>

                            <img src="../<?php echo htmlspecialchars($_SESSION['img_path'] ?? 'default-photo.png'); ?>"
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
                        <form action="" method="post">
                            <?php echo form_token_field(); ?>
                            <div class="d-flex align-items-center pt-2">
                                <div class="me-2 title inventory-edit-heading"> Change Product Record</div>
                                <hr class="flex-grow-1">
                            </div>

                            <div class="row mt-3">
                                <div class="col ps-5">
                                    <label class="form-label label">Product Name</label>
                                    <input type="text" name="product_name" maxlength="100" class="form-control input" value="<?php echo htmlspecialchars($row['product_name'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="row mt-4">
                                <div class="col ps-5">
                                    <label class="form-label label">Description</label>
                                    <textarea name="description" maxlength="1000" class="form-control input" rows="3" placeholder="Enter description (optional)"><?php echo htmlspecialchars($row['description'] ?? ''); ?></textarea>
                                </div>
                            </div>

                            <div class="row mt-4">
                                <div class="col ps-5">
                                    <label class="form-label label">Price</label>
                                    <input type="number" name="price" min="0" class="form-control input" value="<?php echo htmlspecialchars($row['price'] ?? ''); ?>" step="0.01" required>
                                </div>
                            </div>

                            <div class="row mt-4">
                                <div class="col ps-5">
                                    <label class="form-label label">Quantity Available</label>
                                    <input type="number" name="quantity_available" class="form-control input" value="<?php echo htmlspecialchars($row['quantity_available'] ?? '0'); ?>" min="0" required>
                                </div>
                            </div>

                            <div class="row mt-5 text-end">
                                <div class="col">
                                    <a href="a_inventory.php"><input type="button" value="Cancel" class="green-btn me-3"></a>
                                    <input type="submit" value="Change" class="green-btn" name="saveProduct">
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


<!-- logout -->
<script src="../logoutConfirm.js"></script>

<!-- profile link -->
<script src="../profileLink.js"></script>
<!-- saved/deleted messages, and double-click protection -->
<?php flash_render(); ?>
<script src="../formGuard.js?v=2"></script>
<script src="../mobileNav.js?v=4"></script>
</body>

</html>
