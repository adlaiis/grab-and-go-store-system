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

$row = null;
$inventoryProducts = inventory_products($conn);
$currentProduct = "";

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $selectsql = "SELECT s.sales_id, s.transaction_id, s.total_amount, s.payment_method, s.sales_date, t.product_id, t.quantity_sold, t.transaction_date FROM sales s JOIN transactions t ON s.transaction_id = t.transaction_id WHERE s.sales_id = ?";
    $result = db_query($conn, $selectsql, "i", $id);

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
    }
}
$dtLocal = '';
if (!empty($row['sales_date'])) {
    $dtLocal = str_replace(' ', 'T', substr($row['sales_date'], 0, 16));
}

$txDtLocal = '';
if (!empty($row['transaction_date'])) {
    $txDtLocal = str_replace(' ', 'T', substr($row['transaction_date'], 0, 16));
}

if ($row) {
    foreach($inventoryProducts as $product){
        if ($product['product_id'] == $row['product_id']) {
            $currentProduct = $product['product_name']." (".$product['product_code'].")";
        }
    }
}

// show the product name even if the product has since been archived
if ($row) {
    $inventoryProducts = inventory_products($conn, (int)$row['product_id']);
    foreach ($inventoryProducts as $product) {
        if ($product['product_id'] == $row['product_id']) {
            $currentProduct = $product['product_name']." (".$product['product_code'].")";
        }
    }
}

// ---- save (Post/Redirect/Get)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['saveSale'])) {
    $editId = (int)($_GET['id'] ?? 0);
    if (!$row) {
        flash("error", "Not found", "That record no longer exists.");
        redirect_to("a_sales.php");
    }
    if (!form_token_use()) {
        flash("info", "Already saved", "This form was already submitted, so it wasn't saved again.");
        redirect_to("a_sales.php");
    }
    $in = validate_sale_input($_POST['product_id'] ?? '', $_POST['quantity_sold'] ?? '', $_POST['sales_date'] ?? '', $_POST['payment_method'] ?? '');
    $sales_id = $editId; $transaction_id = (int)$row['transaction_id'];
    $save = $in['success'] ? update_product_sale($conn, $transaction_id, $sales_id, $in['product_id'], $in['quantity'], $in['date'], $in['payment']) : $in;

    if ($save['success']) {
        log_activity($conn, "Edited Sale #".$sales_id." and Transaction #".$transaction_id, (int)$_SESSION['user_id']);
        flash("success", "Saved", "Sale updated successfully.");
        redirect_to("a_sales.php");
    }
    flash("error", "Not saved", $save['message']);
    redirect_to("a_salesEdit.php?id=" . $editId);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales</title>

    <!-- font awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/v4-shims.min.css">  <!-- older icon names (fa-sign-out etc.) -->

    <link rel="stylesheet" href="../css/mainContainer.css?v=2">
    <link rel="stylesheet" href="../css/inventory.css?v=2">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <!-- fonts -->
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
                <div class="px-2 py-4">
                    <div class="d-flex align-items-center gap-2">
                        <img src="../photos/logo4.png" alt="logo" class="company-logo">
                        <div class="d-flex flex-column company-name-type">
                            <div class="company-name fw-bold text-white">Grab&Go</div>
                            <div class="company-type">Mini Grocery</div>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-column">
                    <a href="a_dashboard.php" class="sidebar-tab fw-bold">
                        <i class="fa fa-cubes me-2"></i>Dashboard
                    </a>

                    <a href="a_users.php" class="sidebar-tab fw-bold">
                        <i class="fa fa-users me-2"></i>Users
                    </a>

                    <a href="a_activityLogs.php" class="sidebar-tab fw-bold">
                        <i class="fa fa-list me-2"></i>Activity Logs
                    </a>

                    <a href="a_inventory.php" class="sidebar-tab fw-bold">
                        <i class="fa fa-database me-2"></i>Inventory
                    </a>


                    <a href="a_sales.php" class="sidebar-tab fw-bold"
                        style="background: linear-gradient(180deg, #2a4a3d, #6e7848) !important; border-radius: 6px; color: #fff;">
                        <i class="fa fa-shopping-bag me-2"></i>Sales
                    </a>

                    <a href="../logout.php" class="logout fw-bold">
                        <i class="fa fa-sign-out me-2"></i>Log Out
                    </a>
                </div>
            </div>

            <!-- content-right -->
            <div class="col main">
                <div class="row pt-4 pb-1 align-items-center">
                    <div class="col ps-5 fw-bold text-start" id="title" role="heading" aria-level="1">Sales</div>

                    <div class="col d-flex justify-content-end pe-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="d-flex flex-column align-items-end">
                                <div class="username fw-bold text-end pb-1"><?php echo htmlspecialchars($_SESSION['full_name'] ?? ''); ?></div>
                                <div class="username-bg d-inline-flex align-items-center px-3">
                                    <span class="user-position d-flex align-items-center">
                                        <i class="fa fa-user text-white me-2"></i><?php echo htmlspecialchars($_SESSION['role'] ?? ''); ?></span>
                                </div>
                            </div>

                            <img src="../<?php echo htmlspecialchars($_SESSION['img_path'] ?? 'default-photo.png'); ?>" alt="Edit your profile" class="user-picture">
                        </div>
                    </div>
                </div>

                <hr id="hr">

                <div class="row">
                    <div class="col px-5">
                        <form action="" method="post">
                            <?php echo form_token_field(); ?>
                            <div class="d-flex align-items-center pt-2">
                                <div class="me-2 title inventory-edit-heading">Change Sale Record</div>
                                <hr class="flex-grow-1">
                            </div>

                            <?php if (!$row) { ?>
                                <div class="text-center fw-bold mt-4 text-white">No record found.</div>
                            <?php } else { ?>

                            <!-- product search -->
                            <div class="row mt-3">
                                <div class="col ps-5">
                                    <label class="form-label label">Search Product</label>
                                    <input type="text" name="product_search" class="form-control input" list="productOptions" data-product-search required value="<?php echo htmlspecialchars($currentProduct); ?>" placeholder="Search or choose product" autocomplete="off" required>
                                    <datalist id="productOptions">
                                        <?php foreach($inventoryProducts as $product){ ?>
                                            <option value="<?php echo htmlspecialchars($product['product_name']." (".$product['product_code'].")"); ?>">
                                        <?php } ?>
                                    </datalist>
                                    <div class="stock-hint" data-product-stock aria-live="polite"></div>
                                </div>
                            </div>

                            <!-- transaction fields -->
                            <!-- product id is filled in by the product search (hidden) -->
                            <input type="hidden" name="product_id" data-product-id value="<?php echo htmlspecialchars($row['product_id'] ?? ''); ?>">

                            <div class="row mt-4">
                                <div class="col ps-5">
                                    <label class="form-label label">Quantity Sold</label>
                                    <input type="number" name="quantity_sold" class="form-control input" data-product-quantity value="<?php echo htmlspecialchars($row['quantity_sold'] ?? ''); ?>" min="1" required>
                                </div>
                            </div>

                            <!-- sales fields -->
                            <input type="hidden" name="price" data-product-price>

                            <input type="hidden" name="total_amount" data-product-total value="<?php echo htmlspecialchars($row['total_amount'] ?? ''); ?>">
                            <div class="row mt-4">
                                <div class="col ps-5">
                                    <div class="sale-total" aria-live="polite">
                                        <span class="sale-total-label">Total</span>
                                        <span class="text-end">
                                            <span class="sale-total-value" data-product-total-display>₱0.00</span>
                                            <span class="sale-total-detail" data-product-total-detail></span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="row mt-4">
                                <div class="col ps-5">
                                    <label class="form-label label">Payment Method</label>
                                    <?php $pm = $row['payment_method'] ?? ''; ?>
                                    <select name="payment_method" class="form-control input" required>
                                        <option value="Cash" <?php echo ($pm === 'Cash') ? 'selected' : ''; ?>>Cash</option>
                                        <option value="GCash" <?php echo ($pm === 'GCash') ? 'selected' : ''; ?>>GCash</option>
                                        <option value="Card" <?php echo ($pm === 'Card') ? 'selected' : ''; ?>>Card</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row mt-4">
                                <div class="col ps-5">
                                    <label class="form-label label">Sale Date</label>
                                    <input max="<?php echo now_for_input(); ?>" type="datetime-local" name="sales_date" class="form-control input" value="<?php echo htmlspecialchars($dtLocal); ?>" required>
                                </div>
                            </div>

                            <div class="row mt-5 text-end">
                                <div class="col">
                                    <a href="a_sales.php"><input type="button" value="Cancel" class="green-btn me-3"></a>
                                    <input type="submit" value="Save Changes" class="green-btn" name="saveSale">
                                </div>
                            </div>

                            <?php } ?>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- logout -->
<script src="../logoutConfirm.js"></script>

<!-- profile link -->
<script src="../profileLink.js"></script>
<script>
    window.inventoryProducts = <?php echo json_encode($inventoryProducts); ?>;
    window.oldProductId = "<?php echo htmlspecialchars($row['product_id'] ?? ''); ?>";
    window.oldQuantity = "<?php echo htmlspecialchars($row['quantity_sold'] ?? ''); ?>";
</script>
<script src="../productPicker.js?v=2"></script>
<!-- saved/deleted messages, and double-click protection -->
<?php flash_render(); ?>
<script src="../formGuard.js?v=2"></script>
<script src="../mobileNav.js?v=4"></script>
</body>

</html>
