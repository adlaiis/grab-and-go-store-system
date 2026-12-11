<?php
session_start();

//role protection for every page - ADMIN
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../databaseConnection.php";
require_once "../helpers.php";
require_once "../refresh.php";

$row = null;
$inventoryProducts = inventory_products($conn);
$currentProduct = "";
$dtLocal = "";

if(isset($_GET['id'])){
    $id = (int)$_GET['id'];

    $sql = "SELECT t.transaction_id, t.product_id, t.quantity_sold, t.transaction_date, s.sales_id, s.total_amount, s.payment_method FROM transactions t LEFT JOIN sales s ON t.transaction_id = s.transaction_id WHERE t.transaction_id = ?";
    $result = db_query($conn, $sql, "i", $id);

    if($result && $result->num_rows > 0){
        $row = $result->fetch_assoc();
    } 
} 

if (!empty($row['transaction_date'])) {
    $dtLocal = str_replace(' ', 'T', substr($row['transaction_date'], 0, 16));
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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save1'])) {
    $editId = (int)($_GET['id'] ?? 0);
    if (!$row) {
        flash("error", "Not found", "That record no longer exists.");
        redirect_to("a_transactions.php");
    }
    if (!form_token_use()) {
        flash("info", "Already saved", "This form was already submitted, so it wasn't saved again.");
        redirect_to("a_transactions.php");
    }
    $in = validate_sale_input($_POST['product_id'] ?? '', $_POST['quantity_sold'] ?? '', $_POST['transaction_date'] ?? '', $_POST['payment_method'] ?? '');
    $transaction_id = $editId; $sales_id = (int)($row['sales_id'] ?? 0);
    $save = $in['success'] ? update_product_sale($conn, $transaction_id, $sales_id, $in['product_id'], $in['quantity'], $in['date'], $in['payment']) : $in;

    if ($save['success']) {
        log_activity($conn, "Edited Transaction #".$transaction_id, (int)$_SESSION['user_id']);
        flash("success", "Saved", "Transaction updated successfully.");
        redirect_to("a_transactions.php");
    }
    flash("error", "Not saved", $save['message']);
    redirect_to("a_transactionsEdit.php?id=" . $editId);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users</title>
    <script src="https://use.fontawesome.com/0c7a3095b5.js"></script>
    <link rel="stylesheet" href="../style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    
    <!-- fonts:quicksand, league spartan -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Host+Grotesk:ital,wght@0,300..800;1,300..800&family=League+Spartan:wght@100..900&family=Lobster&family=Nunito:ital,wght@0,200..1000;1,200..1000&family=Quicksand:wght@300..700&display=swap" rel="stylesheet">  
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

                    <a href="a_users.php" class="sidebar-tab fw-bold">
                    <i class="fa fa-users me-2"></i>Users
                    </a>

                    <a href="a_activityLogs.php" class="sidebar-tab fw-bold">
                    <i class="fa fa-list me-2"></i>Activity Logs
                    </a>

                    <a href="a_inventory.php" class="sidebar-tab fw-bold">
                    <i class="fa fa-database me-2"></i>Inventory
                    </a>

                    <a href="a_transactions.php" class="sidebar-tab fw-bold"
                        style="background: linear-gradient(180deg, #2a4a3d, #6e7848) !important; border-radius: 6px; color: #fff;"
                    >
                    <i class="fa fa-area-chart me-2"></i>Transactions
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
                    <div class="col ps-5 fw-bold text-start" id="title">
                        Transactions
                    </div>

                    <!-- Search -->
                    <div class="col d-flex justify-content-center">
                        <form action="a_transactions.php" method="post">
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
                            <!-- name and role -->
                            <div class="d-flex flex-column align-items-end">

                                <div class="username fw-bold text-end pb-1">
                                    <?php echo $_SESSION['full_name']?>
                                </div>

                                <div class="username-bg d-inline-flex align-items-center px-3">
                                    <span class="user-position d-flex align-items-center">
                                        <i class="fa fa-user text-white me-2"></i>
                                        <?php echo $_SESSION['role']?>
                                    </span>
                                </div>

                            </div>

                            <img src="../<?php echo $_SESSION['img_path']?>"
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
                        <form action="" method="post">
                            <?php echo form_token_field(); ?>
                            <div class="d-flex align-items-center pt-2">
                                <div class="me-2 title"> Change Transaction Record</div>
                                <hr class="flex-grow-1">
                            </div>

                            <!-- product search -->
                            <div class="row mt-3">
                                <div class="col ps-5">
                                    <label for="" class="form-label label">Search Product</label>
                                    <input type="text" name="product_search" id="" class="form-control input" list="productOptions" data-product-search value="<?php echo htmlspecialchars($currentProduct); ?>" placeholder="Search or choose product" autocomplete="off" required>
                                    <datalist id="productOptions">
                                        <?php foreach($inventoryProducts as $product){ ?>
                                            <option value="<?php echo htmlspecialchars($product['product_name']." (".$product['product_code'].")"); ?>">
                                        <?php } ?>
                                    </datalist>
                                </div>
                            </div>

                            <!-- product id -->
                            <div class="row mt-4">
                                <div class="col ps-5">
                                    <label for="" class="form-label label">Product ID</label>
                                    <input 
                                        type="text" 
                                        name="product_id" 
                                        class="form-control input" 
                                        data-product-id
                                        value="<?php echo htmlspecialchars($row['product_id'] ?? ''); ?>" 
                                        readonly
                                        required
                                    >
                                </div>
                            </div>

                            <!-- quantity sold -->
                            <div class="row mt-4">
                                <div class="col ps-5">
                                    <label for="" class="form-label label">Quantity Sold</label>
                                    <input 
                                        type="number" 
                                        name="quantity_sold" 
                                        class="form-control input" 
                                        data-product-quantity
                                        value="<?php echo htmlspecialchars($row['quantity_sold'] ?? ''); ?>" 
                                        min="1"
                                        required
                                    >
                                </div>
                            </div>

                            <!-- transaction date -->
                            <div class="row mt-4">
                                <div class="col ps-5">
                                    <label for="" class="form-label label">Transaction Date</label>
                                    <input max="<?php echo now_for_input(); ?>" 
                                        type="datetime-local" 
                                        name="transaction_date" 
                                        class="form-control input" 
                                        value="<?php echo htmlspecialchars($dtLocal); ?>" 
                                        required
                                    >
                                </div>
                            </div>

                            <input type="hidden" name="price" data-product-price>

                            <div class="row mt-4">
                                <div class="col ps-5">
                                    <label class="form-label label">Total Amount</label>
                                    <input type="number" name="total_amount" class="form-control input" data-product-total value="<?php echo htmlspecialchars($row['total_amount'] ?? ''); ?>" step="0.01" min="0" readonly required>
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

                            <div class="row mt-5 text-end">
                                <div class="col">
                                    <a href="a_transactions.php"><input type="button" value="Cancel" class="green-btn me-3"></a>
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
            window.location.href = 'a_transactions.php';
        }
    });

    //press enter to search
    document.querySelector('input[name="searchinput"]').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            this.form.querySelector('button[name="btnsearch"]').click();
        }
    });

    //button scroll top
    var backToTop = document.getElementById("backToTop");
    if (backToTop) {
        backToTop.addEventListener("click", function () {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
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
<script>
    window.inventoryProducts = <?php echo json_encode($inventoryProducts); ?>;
    window.oldProductId = "<?php echo htmlspecialchars($row['product_id'] ?? ''); ?>";
    window.oldQuantity = "<?php echo htmlspecialchars($row['quantity_sold'] ?? ''); ?>";
</script>
<script src="../productPicker.js"></script>
<!-- saved/deleted messages, and double-click protection -->
<?php flash_render(); ?>
<script src="../formGuard.js"></script>
</body>

</html>
