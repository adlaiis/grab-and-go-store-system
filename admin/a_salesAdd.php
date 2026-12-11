<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Admin') {
    header("Location: ../login.php");
    exit;
}
require_once "../databaseConnection.php";
require_once "../helpers.php";
require_once "../refresh.php";
$inventoryProducts = inventory_products($conn);

// ---- save (Post/Redirect/Get: redirect after saving so refresh/back can't save twice)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['saveSale'])) {
    if (!form_token_use()) {
        flash("info", "Already saved", "This form was already submitted, so it wasn't saved again.");
        redirect_to("a_sales.php");
    }
    $in = validate_sale_input($_POST['product_id'] ?? '', $_POST['quantity_sold'] ?? '', $_POST['sales_date'] ?? '', $_POST['payment_method'] ?? '');
    $save = $in['success'] ? save_product_sale($conn, $in['product_id'], $in['quantity'], $in['date'], $in['payment']) : $in;

    if ($save['success']) {
        log_activity($conn, "Added Sale #".$save['sale_id']." and Transaction #".$save['transaction_id'], (int)$_SESSION['user_id']);
        flash("success", "Saved", "Sale added successfully.");
        redirect_to("a_sales.php");
    }
    flash("error", "Not saved", $save['message']);
    redirect_to("a_salesAdd.php");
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

    <link rel="stylesheet" href="../css/mainContainer.css">
    <link rel="stylesheet" href="../css/inventory.css?v=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <!-- fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Host+Grotesk:ital,wght@0,300..800;1,300..800&family=League+Spartan:wght@100..900&family=Lobster&family=Nunito:ital,wght@0,200..1000;1,200..1000&family=Quicksand:wght@300..700&display=swap" rel="stylesheet">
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

                    <a href="a_transactions.php" class="sidebar-tab fw-bold">
                        <i class="fa fa-area-chart me-2"></i>Transactions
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
                    <div class="col ps-5 fw-bold text-start" id="title">Sales</div>

                    <div class="col d-flex justify-content-end pe-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="d-flex flex-column align-items-end">
                                <div class="username fw-bold text-end pb-1"><?php echo htmlspecialchars($_SESSION['full_name'] ?? ''); ?></div>
                                <div class="username-bg d-inline-flex align-items-center px-3">
                                    <span class="user-position d-flex align-items-center">
                                        <i class="fa fa-user text-white me-2"></i><?php echo htmlspecialchars($_SESSION['role'] ?? ''); ?></span>
                                </div>
                            </div>

                            <img src="../<?php echo htmlspecialchars($_SESSION['img_path'] ?? 'default-photo.png'); ?>" alt="" class="user-picture">
                        </div>
                    </div>
                </div>

                <hr id="hr">

                <div class="row">
                    <div class="col px-4">
                        <form action="" method="post">
                            <?php echo form_token_field(); ?>
                            <div class="d-flex align-items-center pt-2">
                                <div class="me-2 title inventory-add-heading">Add Sale</div>
                                <hr class="flex-grow-1">
                            </div>

                            <!-- product search -->
                            <div class="row mt-3">
                                <div class="col ps-5">
                                    <label class="form-label label">Search Product</label>
                                    <input type="text" name="product_search" class="form-control input" list="productOptions" data-product-search placeholder="Search or choose product" autocomplete="off" required>
                                    <datalist id="productOptions">
                                        <?php foreach($inventoryProducts as $product){ ?>
                                            <option value="<?php echo htmlspecialchars($product['product_name']." (".$product['product_code'].")"); ?>">
                                        <?php } ?>
                                    </datalist>
                                </div>
                            </div>

                            <!-- transaction fields -->
                            <div class="row mt-4">
                                <div class="col ps-5">
                                    <label class="form-label label">Product ID</label>
                                    <input type="number" name="product_id" class="form-control input" data-product-id placeholder="Product ID" readonly required>
                                </div>
                            </div>

                            <div class="row mt-4">
                                <div class="col ps-5">
                                    <label class="form-label label">Quantity Sold</label>
                                    <input type="number" name="quantity_sold" class="form-control input" data-product-quantity placeholder="Enter quantity sold" min="1" required>
                                </div>
                            </div>

                            <!-- sales fields -->
                            <input type="hidden" name="price" data-product-price>

                            <div class="row mt-4">
                                <div class="col ps-5">
                                    <label class="form-label label">Total Amount</label>
                                    <input type="number" name="total_amount" class="form-control input" data-product-total step="0.01" placeholder="Total amount" min="0" readonly required>
                                </div>
                            </div>

                            <div class="row mt-4">
                                <div class="col ps-5">
                                    <label class="form-label label">Payment Method</label>
                                    <select name="payment_method" class="form-control input" required>
                                        <option value="" selected disabled>Select payment method</option>
                                        <option value="Cash">Cash</option>
                                        <option value="GCash">GCash</option>
                                        <option value="Card">Card</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row mt-4">
                                <div class="col ps-5">
                                    <label class="form-label label">Sale Date</label>
                                    <input value="<?php echo now_for_input(); ?>" max="<?php echo now_for_input(); ?>" type="datetime-local" name="sales_date" class="form-control input" required>
                                </div>
                            </div>

                            <div class="row mt-5 text-end">
                                <div class="col">
                                    <a href="a_sales.php"><input type="button" value="Cancel" class="green-btn me-3"></a>
                                    <input type="submit" value="Save" class="green-btn" name="saveSale">
                                </div>
                            </div>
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
</script>
<script src="../productPicker.js"></script>
<!-- saved/deleted messages, and double-click protection -->
<?php flash_render(); ?>
<script src="../formGuard.js"></script>
</body>

</html>
