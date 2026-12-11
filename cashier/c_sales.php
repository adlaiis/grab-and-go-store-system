<?php
session_start();

//role protection
// not logged in -> login page; logged in with another role -> that role's own dashboard
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}
if (($_SESSION['role'] ?? '') !== 'Cashier') {
    $home = ['Admin' => 'admin/a_dashboard.php', 'Employee' => 'employee/e_dashboard.php', 'Cashier' => 'cashier/c_dashboard.php'];
    header("Location: ../" . ($home[$_SESSION['role'] ?? ''] ?? 'logout.php'));
    exit;
}

require_once "../databaseConnection.php";
require_once "../helpers.php";
require_once "../salesTable.php";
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/v4-shims.min.css">  <!-- older icon names (fa-sign-out etc.) -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../mainContainer.css?v=2">
    <link rel="stylesheet" href="../css/sales.css?v=2">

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
                    <div class="col ps-5 fw-bold text-start" id="title" role="heading" aria-level="1">
                        Sales
                    </div>

                    <!-- Search -->
                    <div class="col d-flex justify-content-center align-items-center">
                        <form action="c_sales.php" method="post">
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

                            <img src="../<?php echo htmlspecialchars($_SESSION['img_path'] ?? ''); ?>" alt="Edit your profile" class="user-picture">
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
                                        <?php echo keep_search_fields('searchinput'); ?>
                                        <span class="fw-bold sort-title">Sort By</span>

                                        <?php echo sales_sort_options_html(); ?>
                                        <hr>

                                        <span class="fw-bold sort-title">Order</span>

                                        <div class="order">
                                            <div class="form-check">
                                                <input type="radio" name="sort_order" value="ASC" class="form-check-input sort-option" required
                                                <?php if(sales_list_sort()[1] == 'ASC') echo 'checked'; ?>>
                                                <label class="form-check-label sort-option">Ascending</label>
                                            </div>

                                            <div class="form-check">
                                                <input type="radio" name="sort_order" value="DESC" class="form-check-input sort-option"
                                                <?php if(sales_list_sort()[1] == 'DESC') echo 'checked'; ?>>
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
                            <a href="c_salesAdd.php">
                                <button type="button" class="green-btn">
                                    <i class="fa fa-plus me-2"></i>New Sale
                                </button>
                            </a>
                        </div>

                        <!-- table display: one row per sale (product, quantity, total, payment, date) -->
                        <div class="mt-4">
                            <?php sales_list_render($conn, ["page" => "c_sales.php", "edit" => null, "delete" => false]); ?>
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
<script src="../mobileNav.js?v=4"></script>
</body>
</html>
