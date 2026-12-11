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

$searchinput = $_POST['searchinput'] ?? '';
$searchinput = trim($searchinput);
$sort_field = $_POST['sort_field'] ?? 'product_id';
$sort_order = $_POST['sort_order'] ?? 'DESC';

// ---- delete: products with sales history are archived instead, so past sales stay intact
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $del = delete_or_archive_product($conn, (int)($_POST['product_id'] ?? 0));
    if ($del['success']) {
        log_activity($conn, ($del['action'] === "archived" ? "Archived Product: " : "Deleted Product: ").$del['name'], (int)$_SESSION['user_id']);
        flash($del['action'] === "archived" ? "info" : "success", $del['action'] === "archived" ? "Archived" : "Deleted", $del['message']);
    } else {
        flash("error", "Not deleted", $del['message']);
    }
    redirect_to("a_inventory.php");
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <!-- font awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/v4-shims.min.css">  <!-- older icon names (fa-sign-out etc.) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../mainContainer.css?v=2">
    <link rel="stylesheet" href="../css/inventory.css?v=2">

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
            <div class="col-2 sidebar">
                <!-- company name and logo -->
                <div class="px-2 py-4">
                    <div class="d-flex align-items-center gap-2">

                        <!-- logo -->
                        <img src="../photos/logo4.png"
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

                    <a href="a_inventory.php" class=" sidebar-tab fw-bold" 
                        style="background: linear-gradient(180deg, #2a4a3d, #6e7848) !important; border-radius: 6px; color: #fff;"
                    >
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
                <div class="row header pt-4 pb-1 align-items-center">
    
                    <!-- Title -->
                    <div class="col ps-5 fw-bold text-start" id="title" role="heading" aria-level="1">
                        Inventory
                    </div>

                    <!-- Search -->
                    <div class="col d-flex justify-content-center align-items-center">
                        <form action="a_inventory.php" method="post">
                            <?php echo keep_sort_fields(); ?>
                            <div class="input-group mb-4">
                                <input
                                    type="search"
                                    name="searchinput"
                                    class="form-control searchbar"
                                    placeholder="Search here"
                                    value="<?php echo htmlspecialchars($searchinput); ?>"
                                    autocomplete="off"
                                >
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

                            <img src="../<?php echo htmlspecialchars($_SESSION['img_path'] ?? 'default-photo.png'); ?>" alt="Edit your profile" class="user-picture">

                        </div>
                    </div>
                </div>

                <hr id="hr">

                <!-- main content -->
                <div class="row">
                    <div class="col px-4">
                        <div class="d-flex gap-1 mt-3 inventory-sales-sort">
                            <!-- sort by -->
                            <div class="dropdown">
                                <button class="btn green-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                    Sort By
                                </button>

                                <script>
                                dropdown = document.querySelector('.dropdown');
                                button = dropdown.querySelector('.dropdown-toggle');

                                // when dropdown opens
                                dropdown.addEventListener('show.bs.dropdown', function () {
                                    button.classList.add('active-sort');
                                });

                                // when dropdown closes
                                dropdown.addEventListener('hide.bs.dropdown', function () {
                                    button.classList.remove('active-sort');
                                });
                                </script>

                                <div class="dropdown-menu sort-container " >
                                    <form action="a_inventory.php" method="post">
                                        <?php echo keep_search_fields('searchinput'); ?>
                                        <span class="fw-bold sort-title">Sort By</span>

                                        <div class="field">
                                            <div class="form-check">
                                                <input type="radio" name="sort_field" value="product_id" class="form-check-input sort-option" required
                                                <?php if($sort_field == 'product_id') echo 'checked'; ?>>
                                                <label class="form-check-label sort-option">Product Code</label>
                                            </div>

                                            <div class="form-check">
                                                <input type="radio" name="sort_field" value="product_name" class="form-check-input sort-option"
                                                <?php if($sort_field == 'product_name') echo 'checked'; ?>>
                                                <label class="form-check-label sort-option">Product Name</label>
                                            </div>

                                            <div class="form-check">
                                                <input type="radio" name="sort_field" value="price" class="form-check-input sort-option"
                                                <?php if($sort_field == 'price') echo 'checked'; ?>>
                                                <label class="form-check-label sort-option">Price</label>
                                            </div>

                                            <div class="form-check">
                                                <input type="radio" name="sort_field" value="quantity_available" class="form-check-input sort-option"
                                                <?php if($sort_field == 'quantity_available') echo 'checked'; ?>>
                                                <label class="form-check-label sort-option">Available</label>
                                            </div>
                                        </div>

                                        <hr>

                                        <span class="fw-bold sort-title">Order</span>

                                        <div class="order">
                                            <div class="form-check">
                                                <input type="radio" name="sort_order" value="ASC" class="form-check-input sort-option" required
                                                <?php if($sort_order == 'ASC') echo 'checked'; ?>>
                                                <label class="form-check-label sort-option">Ascending</label>
                                            </div>

                                            <div class="form-check">
                                                <input type="radio" name="sort_order" value="DESC" class="form-check-input sort-option"
                                                <?php if($sort_order == 'DESC') echo 'checked'; ?>>
                                                <label class="form-check-label sort-option">Descending</label>
                                            </div>
                                        </div>

                                        <div class="text-center">
                                            <button type="submit" name="apply-sort-btn" class="btn green-btn" id="apply-sort-btn">
                                                Apply
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <!-- add button -->
                            <a href="a_inventoryAddInventory.php">
                                <button type="submit" class="green-btn">
                                    <i class="fa fa-plus me-2"></i>Add Product
                                </button>
                            </a>
                        </div>

                        <!-- table display -->
                        <div class="mt-4">
                            <?php
                                $sort_field = "product_id"; // default
                                $sort_order = "DESC";    // default

                                if (isset($_POST['apply-sort-btn'])) {
                                    $allowed_fields = ['product_id', 'product_name', 'price', 'quantity_available'];
                                    $allowed_order = ['ASC', 'DESC'];

                                    if (in_array($_POST['sort_field'], $allowed_fields)) {
                                        $sort_field = $_POST['sort_field'];
                                    }

                                    if (in_array($_POST['sort_order'], $allowed_order)) {
                                        $sort_order = $_POST['sort_order'];
                                    }
                                }

                                //search
                                if (isset($_POST['btnsearch'])) {
                                    $searchinput = trim($_POST['searchinput'] ?? '');
                                    $productCodeInput = product_id_from_code($searchinput);

                                    if ($searchinput !== '') {
                                        $sql = "SELECT product_id, product_code, product_name, description, price, quantity_available FROM products WHERE is_archived = 0 AND (
                                            product_id LIKE ? OR
                                            product_id LIKE ? OR
                                            product_code LIKE ? OR
                                            product_name LIKE ? OR
                                            description LIKE ? OR
                                            price LIKE ? OR
                                            quantity_available LIKE ?)
                                            ORDER BY $sort_field $sort_order";
                                        // search text is bound as a parameter (prepared statement), never pasted into the SQL
                                        $searchParams = ["%" . $searchinput . "%", "%" . $productCodeInput . "%", "%" . $searchinput . "%", "%" . $searchinput . "%", "%" . $searchinput . "%", "%" . $searchinput . "%", "%" . $searchinput . "%"];
                                    } else {
                                        $sql = "SELECT product_id, product_code, product_name, description, price, quantity_available FROM products WHERE is_archived = 0 ORDER BY $sort_field $sort_order";
                                    }
                                } else {
                                    $sql = "SELECT product_id, product_code, product_name, description, price, quantity_available FROM products WHERE is_archived = 0 ORDER BY $sort_field $sort_order";
                                }

                                $result = !empty($searchParams ?? []) ? db_query($conn, $sql, str_repeat("s", count($searchParams)), ...$searchParams) : $conn->query($sql);

                                if ($result && $result->num_rows > 0) {
                                    $hasLowStock = false;
                            ?>
                            <table class="table text-center custom-table" id="inventoryTable">
                                <tr>
                                    <th>PRODUCT CODE</th>
                                    <th>PRODUCT NAME</th>
                                    <th>DESCRIPTION</th>
                                    <th>PRICE</th>
                                    <th>AVAILABLE</th>
                                    <th>ACTION</th>
                                </tr>

                                <?php
                                    foreach ($result as $row) {
                                        echo "<tr>";
                                        $productCode = $row['product_code'] ?: product_code($row['product_id']);
                                        echo "<td>" . htmlspecialchars($productCode) . "</td>";
                                        echo "<td>" . htmlspecialchars($row['product_name']) . "</td>";
                                        echo "<td>" . htmlspecialchars($row['description'] ?? '') . "</td>";

                                        $price = (float)($row['price'] ?? 0);
                                        echo "<td>₱" . htmlspecialchars(number_format($price, 2)) . "</td>";

                                        $qty = (int)($row['quantity_available'] ?? 0);
                                        if ($qty < 10) {
                                            $hasLowStock = true;
                                            echo "<td class='low-stock low-stock--danger'>" . htmlspecialchars($qty) . " <span class='low-stock-badge low-stock-badge--danger' title='Low stock'><i class='fa-solid fa-triangle-exclamation'></i></span></td>";
                                        } elseif ($qty < 20) {
                                            echo "<td class='low-stock low-stock--warn'>" . htmlspecialchars($qty) . " <span class='low-stock-badge low-stock-badge--warn' title='Running low'><i class='fa-solid fa-triangle-exclamation'></i></span></td>";
                                        } else {
                                            echo "<td>" . htmlspecialchars($qty) . "</td>";
                                        }

                                        //actions
                                        echo "<td>
                                            <span class='action-icons'>
                                                <a class='action-icon edit' href='a_inventoryEdit.php?id=" . urlencode($row['product_id']) . "' title='Edit' aria-label='Edit'>
                                                    <i class='fa-solid fa-pen-to-square'></i>
                                                </a>

                                                <form method='POST' action='a_inventory.php' style='display:inline; margin:0;' onsubmit='return confirmDelete(event)'>
                                                    <input type='hidden' name='product_id' value='" . htmlspecialchars($row['product_id']) . "'>
                                                    <input type='hidden' name='delete' value='1'>
                                                    <button type='submit' name='delete' class='btn p-0 action-icon delete' title='Delete' aria-label='Delete' style='background:none;border:none;'>
                                                        <i class='fa-solid fa-trash'></i>
                                                    </button>
                                                </form>
                                            </span>
                                        </td>";

                                        echo "</tr>";
                                    }
                                ?>
                            </table>

                            <?php
                                } else {
                                    echo '<div class="text-center fw-bold mt-3 text-white">No record found.</div>';
                                }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- button back to top -->
    <button id="backToTop" title="Back to top">
        <i class="fa fa-arrow-up"></i>
    </button>

<!-- bootstrap link -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<!-- sweet alert link -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- script -->
<script>
    //clear search
    document.querySelector('input[name="searchinput"]').addEventListener('input', function () {
        if (this.value === '') {
            window.location.href = 'a_inventory.php';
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
    document.getElementById("backToTop").addEventListener("click", function () {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
</script>

<script>
    document.getElementById("logoutBtn")?.addEventListener("click", function(e) {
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
<script>
function confirmDelete(event) {
    event.preventDefault();
    const form = event.target;

    Swal.fire({
        title: 'Are you sure?',
        text: "Products with sales history are archived instead of deleted.",
        icon: 'warning',
        background: "#16252b",
        color: "#e8e8e8",
        showCancelButton: true,
        confirmButtonColor: '#335561',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            form.submit();
        }
    });

    return false;
}
</script>

<!-- profile link -->
<script src="../profileLink.js"></script>
<!-- saved/deleted messages, and double-click protection -->
<?php flash_render(); ?>
<script src="../formGuard.js?v=2"></script>
<script src="../mobileNav.js?v=4"></script>
</body>
</html>
    
