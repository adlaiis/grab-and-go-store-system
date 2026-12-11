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

$sort_field = $_POST['sort_field'] ?? 'action_time';
$sort_order = $_POST['sort_order'] ?? 'DESC';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Logs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../mainContainer.css?v=2">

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

                    <a href="a_activityLogs.php" class="sidebar-tab fw-bold"
                        style="background: linear-gradient(180deg, #2a4a3d, #6e7848) !important; border-radius: 6px; color: #fff;"                    
                    >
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
                        Activity Logs
                    </div>

                    <!-- Search -->
                    <div class="col d-flex justify-content-center">
                        <form action="a_activityLogs.php" method="post">
                            <?php echo keep_sort_fields(); ?>
                            <div class="input-group mb-4">
                                <!-- input -->
                                <input 
                                    type="search" 
                                    name="searchinputactivitylogs" 
                                    class="form-control searchbar" 
                                    placeholder="Search here" 
                                    value="<?php echo htmlspecialchars($_POST['searchinputactivitylogs'] ?? ''); ?>"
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
                    <div class="col px-4">
                        <div class="d-flex buttons gap-1 mt-3">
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

                                <div class="dropdown-menu sort-container" >
                                    <form action="a_activityLogs.php" method="post">
                                        <?php echo keep_search_fields('searchinputactivitylogs'); ?>
                                        <span class="fw-bold sort-title">Sort By</span>

                                        <div class="field">
                                            <div class="form-check">
                                                <input type="radio" name="sort_field" value="log_id" class="form-check-input sort-option" required
                                                <?php if($sort_field == 'log_id') echo 'checked'; ?>>
                                                <label class="form-check-label sort-option">Log ID</label>
                                            </div>

                                            <div class="form-check">
                                                <input type="radio" name="sort_field" value="user_id" class="form-check-input sort-option" required
                                                <?php if($sort_field == 'user_id') echo 'checked'; ?>>
                                                <label class="form-check-label sort-option">User ID</label>
                                            </div>

                                            <div class="form-check">
                                                <input type="radio" name="sort_field" value="action" class="form-check-input sort-option"
                                                <?php if($sort_field == 'action') echo 'checked'; ?>>
                                                <label class="form-check-label sort-option">Action</label>
                                            </div>

                                            <div class="form-check">
                                                <input type="radio" name="sort_field" value="action_time" class="form-check-input sort-option"
                                                <?php if($sort_field == 'action_time') echo 'checked'; ?>>
                                                <label class="form-check-label sort-option">Date and Time</label>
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

                        <!-- table display -->
                        <div class="mt-4">
                            <!-- php -->
                            <?php
                                $sort_field = "action_time"; // default
                                $sort_order = "DESC";    // default

                                if (isset($_POST['apply-sort-btn'])) {
                                    $allowed_fields = ['log_id', 'user_id', 'action', 'action_time'];
                                    $allowed_order = ['ASC', 'DESC'];

                                    if (in_array($_POST['sort_field'], $allowed_fields)) {
                                        $sort_field = $_POST['sort_field'];
                                    }

                                    if (in_array($_POST['sort_order'], $allowed_order)) {
                                        $sort_order = $_POST['sort_order'];
                                    }
                                }

                                if(isset($_POST['btnsearch'])){
                                    $searchinput = trim($_POST['searchinputactivitylogs'] ?? '');


                                    if($searchinput != NULL){
                                        $displaysql = "SELECT * FROM logs WHERE
                                        log_id LIKE ?
                                        OR user_id LIKE ?
                                        OR action LIKE ?
                                        OR action_time LIKE ?
                                        ORDER BY $sort_field $sort_order";
                                        // search text is bound as a parameter (prepared statement), never pasted into the SQL
                                        $like = "%" . $searchinput . "%";
                                        $searchParams = [$like, $like, $like, $like];
                                    }
                                    else{
                                        $displaysql = "SELECT * FROM logs ORDER BY $sort_field $sort_order";
                                    }
                                }
                                else{
                                    $displaysql = "SELECT * FROM logs ORDER BY $sort_field $sort_order";
                                }


                                $result = !empty($searchParams ?? []) ? db_query($conn, $displaysql, "ssss", ...$searchParams) : $conn->query($displaysql);


                                if($result->num_rows > 0){
                            ?>
                                <table class="table text-center custom-table">
                                    <tr>
                                        <th>LOG ID</th>
                                        <th>USER ID</th>
                                        <th>ACTION</th>
                                        <th>DATE AND TIME</th>
                                    </tr>


                               
                                    <?php
                                        foreach($result as $fieldnames){
                                            echo "<tr>";
                                            echo "<td>".htmlspecialchars($fieldnames['log_id'] ?? '')."</td>";
                                            echo "<td>".htmlspecialchars($fieldnames['user_id'] ?? '')."</td>";
                                            echo "<td>".htmlspecialchars($fieldnames['action'] ?? '')."</td>";
                                            echo "<td>".htmlspecialchars($fieldnames['action_time'] ?? '')."</td>";
                                            echo "</tr>";
                                        }


                                        }
                                        else{
                                            echo '<div class="text-center fw-bold mt-3 text-white">No record found.</div>';
                                        }
                                    ?>
                                    <!-- php end -->
                                </table>
                        </div>
                    </div>
                </div>

                <!-- back to top button -->
                <button id="backToTop" title="Back to top">
                    <i class="fa fa-arrow-up"></i>
                </button>

            </div>
        </div>
    </div>
    
<!-- bootstrap link -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- searchbar script -->
<script>
    //clear search
    document.querySelector('input[name="searchinputactivitylogs"]').addEventListener('input', function () {
        if (this.value === '') {
            window.location.href = 'a_activityLogs.php';
        }
    });

    //press enter to search
    document.querySelector('input[name="searchinputactivitylogs"]').addEventListener('keypress', function(e) {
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

<!-- profile link -->
<script src="../profileLink.js"></script>
<!-- saved/deleted messages -->
<?php flash_render(); ?>
<script src="../mobileNav.js?v=4"></script>
</body>
</html>
