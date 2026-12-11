<?php
session_start();

//role protection
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Cashier') {
    header("Location: ../login.php");
    exit;
}

require_once "../databaseConnection.php";
require_once "../helpers.php";
require_once "../refresh.php";

$searchinput = $_POST['searchinput'] ?? '';
$searchinput = trim($searchinput);
$sort_field = $_POST['sort_field'] ?? 'sales_date';
$sort_order = $_POST['sort_order'] ?? 'DESC';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales</title>

    <!-- font awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../mainContainer.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../css/sales.css?v=<?php echo time(); ?>">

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

                    <a href="c_dashboard.php" class="sidebar-tab fw-bold">
                        <i class="fa fa-cubes me-2"></i>Dashboard
                    </a>

                    <a href="c_transactions.php" class="sidebar-tab fw-bold">
                        <i class="fa fa-area-chart me-2"></i>Transactions
                    </a>

                    <a href="c_sales.php" class="sidebar-tab fw-bold"
                        style="background: linear-gradient(180deg, #2a4a3d, #6e7848) !important; border-radius: 6px; color: #fff;">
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
                    <div class="col ps-5 fw-bold text-start" id="title">
                        Sales
                    </div>

                    <!-- Search -->
                    <div class="col d-flex justify-content-center align-items-center">
                        <form action="c_sales.php" method="post">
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

                            <div class="d-flex flex-column align-items-end">
                                <div class="username fw-bold text-end pb-1">
                                    <?php echo $_SESSION['full_name'] ?? ''; ?>
                                </div>

                                <div class="username-bg d-inline-flex align-items-center px-3">
                                    <span class="user-position d-flex align-items-center">
                                        <i class="fa fa-user text-white me-2"></i>
                                        <?php echo $_SESSION['role'] ?? ''; ?>
                                    </span>
                                </div>
                            </div>

                            <img src="../<?php echo $_SESSION['img_path'] ?? ''; ?>" alt="" class="user-picture">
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
                                    <form action="c_sales.php" method="post">
                                        <span class="fw-bold sort-title">Sort By</span>

                                        <div class="field">
                                            <div class="form-check">
                                                <input type="radio" name="sort_field" value="sales_id" class="form-check-input sort-option" required
                                                <?php if($sort_field == 'sales_id') echo 'checked'; ?>>
                                                <label class="form-check-label sort-option">Sales ID</label>
                                            </div>

                                            <div class="form-check">
                                                <input type="radio" name="sort_field" value="transaction_id" class="form-check-input sort-option"
                                                <?php if($sort_field == 'transaction_id') echo 'checked'; ?>>
                                                <label class="form-check-label sort-option">Transaction ID</label>
                                            </div>

                                            <div class="form-check">
                                                <input type="radio" name="sort_field" value="total_amount" class="form-check-input sort-option"
                                                <?php if($sort_field == 'total_amount') echo 'checked'; ?>>
                                                <label class="form-check-label sort-option">Total Amount</label>
                                            </div>

                                            <div class="form-check">
                                                <input type="radio" name="sort_field" value="payment_method" class="form-check-input sort-option"
                                                <?php if($sort_field == 'payment_method') echo 'checked'; ?>>
                                                <label class="form-check-label sort-option">Payment Method</label>
                                            </div>

                                            <div class="form-check">
                                                <input type="radio" name="sort_field" value="sales_date" class="form-check-input sort-option"
                                                <?php if($sort_field == 'sales_date') echo 'checked'; ?>>
                                                <label class="form-check-label sort-option">Sale Date</label>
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
                        </div>

                        <div class="mt-4">
                            <?php
                                $sort_field = "sales_date"; // default
                                $sort_order = "DESC";    // default

                                if (isset($_POST['apply-sort-btn'])) {
                                    $allowed_fields = ['sales_id', 'transaction_id', 'total_amount', 'payment_method', 'sales_date'];
                                    $allowed_order = ['ASC', 'DESC'];

                                    if (in_array($_POST['sort_field'], $allowed_fields)) {
                                        $sort_field = $_POST['sort_field'];
                                    }

                                    if (in_array($_POST['sort_order'], $allowed_order)) {
                                        $sort_order = $_POST['sort_order'];
                                    }
                                }

                                if (isset($_POST['btnsearch'])) {
                                    $searchinput = trim($_POST['searchinput'] ?? '');

                                    if ($searchinput !== '') {
                                        $sql = "SELECT sales_id, transaction_id, total_amount, payment_method, sales_date
                                                FROM sales
                                                WHERE
                                                    sales_id LIKE ? OR
                                                    transaction_id LIKE ? OR
                                                    total_amount LIKE ? OR
                                                    payment_method LIKE ? OR
                                                    sales_date LIKE ?
                                                ORDER BY $sort_field $sort_order";
                                        // search text is bound as a parameter (prepared statement), never pasted into the SQL
                                        $searchParams = ["%" . $searchinput . "%", "%" . $searchinput . "%", "%" . $searchinput . "%", "%" . $searchinput . "%", "%" . $searchinput . "%"];
                                    } else {
                                        $sql = "SELECT sales_id, transaction_id, total_amount, payment_method, sales_date
                                                FROM sales
                                                ORDER BY $sort_field $sort_order";
                                    }
                                } else {
                                    $sql = "SELECT sales_id, transaction_id, total_amount, payment_method, sales_date
                                            FROM sales
                                            ORDER BY $sort_field $sort_order";
                                }

                                $result = !empty($searchParams ?? []) ? db_query($conn, $sql, str_repeat("s", count($searchParams)), ...$searchParams) : $conn->query($sql);

                                if ($result && $result->num_rows > 0) {
                            ?>
                            <table class="table text-center custom-table" id="salesTable">
                                <tr>
                                    <th>SALES ID</th>
                                    <th>TRANSACTION ID</th>
                                    <th>TOTAL AMOUNT</th>
                                    <th>PAYMENT METHOD</th>
                                    <th>SALE DATE</th>
                                </tr>

                                <?php
                                    foreach ($result as $row) {
                                        $amount = (float)($row['total_amount'] ?? 0);

                                        echo "<tr>";
                                        echo "<td>" . htmlspecialchars($row['sales_id']) . "</td>";
                                        echo "<td>" . htmlspecialchars($row['transaction_id']) . "</td>";
                                        echo "<td>₱" . htmlspecialchars(number_format($amount, 2)) . "</td>";
                                        echo "<td>" . htmlspecialchars($row['payment_method']) . "</td>";
                                        echo "<td>" . htmlspecialchars($row['sales_date']) . "</td>";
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

<!-- bootstrap link -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    //press enter to search
    document.querySelector('input[name="searchinput"]').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            this.form.querySelector('button[name="btnsearch"]').click();
        }
    });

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

<!-- profile link -->
<script src="../profileLink.js"></script>
<!-- saved/deleted messages -->
<?php flash_render(); ?>
</body>
</html>
