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

$sort_field = $_POST['sort_field'] ?? 'user_id';
$sort_order = $_POST['sort_order'] ?? 'DESC';

// ---- delete user (never yourself, never the last admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $id = (int)($_POST['user_id'] ?? 0);
    $target = db_query($conn, "SELECT full_name, role FROM users WHERE user_id = ?", "i", $id);
    $target = ($target && $target->num_rows) ? $target->fetch_assoc() : null;

    if (!$target) {
        flash("error", "Not deleted", "That account no longer exists.");
    } elseif ($id === (int)$_SESSION['user_id']) {
        flash("error", "Not deleted", "You can't delete your own account while you're logged in to it.");
    } elseif ($target['role'] === 'Admin' && active_admin_count($conn, $id) === 0) {
        flash("error", "Not deleted", "This is the last admin account. Make another user an admin first.");
    } else {
        db_query($conn, "DELETE FROM users WHERE user_id = ?", "i", $id);
        log_activity($conn, "Deleted User Account: ".$target['full_name'], (int)$_SESSION['user_id']);
        flash("success", "Deleted", "User account deleted.");
    }
    redirect_to("a_users.php");
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/v4-shims.min.css">  <!-- older icon names (fa-sign-out etc.) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../mainContainer.css?v=2">
   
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
                <div class="row header pt-4 pb-1 align-items-center">
                    <!-- Title -->
                    <div class="col ps-5 fw-bold text-start" id="title" role="heading" aria-level="1">
                        Users
                    </div>

                    <!-- Search -->
                    <div class="col d-flex justify-content-center align-items-center">
                        <form action="a_users.php" method="post">
                            <?php echo keep_sort_fields(); ?>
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

                            <img src="../<?php echo htmlspecialchars($_SESSION['img_path'] ?? 'default-photo.png'); ?>" alt="Edit your profile" class="user-picture">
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

                                <div class="dropdown-menu sort-container " >
                                    <form action="a_users.php" method="post">
                                        <?php echo keep_search_fields('searchinput'); ?>
                                        <span class="fw-bold sort-title">Sort By</span>

                                        <div class="field">
                                            <div class="form-check">
                                                <input type="radio" name="sort_field" value="user_id" class="form-check-input sort-option" required
                                                <?php if($sort_field == 'user_id') echo 'checked'; ?>>
                                                <label class="form-check-label sort-option">User ID</label>
                                                
                                            </div>

                                            <div class="form-check">
                                                <input type="radio" name="sort_field" value="full_name" class="form-check-input sort-option"
                                                <?php if($sort_field == 'full_name') echo 'checked'; ?>>
                                                <label class="form-check-label sort-option">Full Name</label>
                                                
                                            </div>

                                            <div class="form-check">
                                                <input type="radio" name="sort_field" value="role" class="form-check-input sort-option"
                                                <?php if($sort_field == 'role') echo 'checked'; ?>>
                                                <label class="form-check-label sort-option">Role</label>
                                                
                                            </div>

                                            <div class="form-check">
                                                <input type="radio" name="sort_field" value="email" class="form-check-input sort-option"
                                                <?php if($sort_field == 'email') echo 'checked'; ?>>
                                                <label class="form-check-label sort-option">Email</label>
                                                
                                            </div>

                                            <div class="form-check">
                                                <input type="radio" name="sort_field" value="username" class="form-check-input sort-option"
                                                <?php if($sort_field == 'username') echo 'checked'; ?>>
                                                <label class="form-check-label sort-option">Username</label>
                                                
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

                            <a href="a_usersAddAccountForm.php">
                                <button type="submit" class="green-btn">
                                    <i class="fa fa-plus me-2"></i>Add Account
                                </button>
                            </a>
                        </div>

                        <!-- table display -->
                        <div class="mt-4">
                            <!-- php -->
                            <?php
                                require_once "../databaseConnection.php";

                                $sort_field = "user_id"; // default
                                $sort_order = "DESC";    // default

                                if (isset($_POST['apply-sort-btn'])) {
                                    $allowed_fields = ['user_id', 'full_name', 'role', 'email', 'username'];
                                    $allowed_order = ['ASC', 'DESC'];

                                    if (in_array($_POST['sort_field'], $allowed_fields)) {
                                        $sort_field = $_POST['sort_field'];
                                    }

                                    if (in_array($_POST['sort_order'], $allowed_order)) {
                                        $sort_order = $_POST['sort_order'];
                                    }
                                }


                                if(isset($_POST['btnsearch'])){
                                    $searchinput = $_POST['searchinput'];

                                    if($searchinput != NULL){
                                        $displaysql = "SELECT * FROM users WHERE
                                            user_id LIKE ? OR
                                            full_name LIKE ? OR
                                            role LIKE ? OR
                                            username LIKE ? OR
                                            email LIKE ?
                                            ORDER BY $sort_field $sort_order";
                                        // search text is bound as a parameter (prepared statement), never pasted into the SQL
                                        $searchParams = ["%" . $searchinput . "%", "%" . $searchinput . "%", "%" . $searchinput . "%", "%" . $searchinput . "%", "%" . $searchinput . "%"];
                                    } else {
                                        $displaysql = "SELECT * FROM users ORDER BY $sort_field $sort_order";
                                    }
                                } else {
                                    $displaysql = "SELECT * FROM users ORDER BY $sort_field $sort_order";
                                }


                                $result = !empty($searchParams ?? []) ? db_query($conn, $displaysql, str_repeat("s", count($searchParams)), ...$searchParams) : $conn->query($displaysql);

                                if($result->num_rows > 0){
                            ?>
                                <table class="table text-center custom-table">
                                    <tr>
                                        <th>USER ID</th>
                                        <th>FULLNAME</th>
                                        <th>ROLE</th>
                                        <th>EMAIL</th>
                                        <th>USERNAME</th>
                                        <th>PASSWORD</th>
                                        <th>STATUS</th>
                                        <th>ACTION</th>
                                    </tr>

                                    <?php
                                        foreach($result as $fieldnames){
                                            echo "<tr>";
                                            echo "<td>".htmlspecialchars($fieldnames['user_id'] ?? '')."</td>";
                                            echo "<td>".htmlspecialchars($fieldnames['full_name'] ?? '')."</td>";
                                            echo "<td>".htmlspecialchars($fieldnames['role'] ?? '')."</td>";
                                            echo "<td>".htmlspecialchars($fieldnames['email'] ?? '')."</td>";
                                            echo "<td>".htmlspecialchars($fieldnames['username'] ?? '')."</td>";
                                            // passwords are hashed, so show a fixed mask instead of the stored value
                                            echo "<td>••••••••</td>";
                                            echo "<td>".htmlspecialchars($fieldnames['status'] ?? '')."</td>";
                                            echo "<td>
                                                <span class='action-icons'>
                                                    <a class='action-icon edit' href='a_usersEdit.php?id=".$fieldnames['user_id']."' title='Edit' aria-label='Edit'>
                                                        <i class='fa-solid fa-pen-to-square'></i>
                                                    </a>

                                                    <form method='POST' action='a_users.php' style='display:inline; margin:0;' onsubmit='return confirmDelete(event)'>
                                                        <input type='hidden' name='user_id' value='".$fieldnames['user_id']."'>
                                                        <input type='hidden' name='delete' value='1'>
                                                        <button type='submit' name='delete' class='btn p-0 action-icon delete' title='Delete' aria-label='Delete' style='background:none;border:none;'>
                                                            <i class='fa-solid fa-trash'></i>
                                                        </button>
                                                    </form>
                                                </span>
                                            </td>";
                                            echo "</tr>";
                                        }

                                        }
                                        else{
                                            echo '<div class=\"text-center fw-bold mt-3 text-white\">No record found.</div>';
                                        }
                                    ?>
                                    <!-- php end -->
                                </table>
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
<!-- saved/deleted messages, and double-click protection -->
<?php flash_render(); ?>
<script src="../formGuard.js?v=2"></script>
<script src="../mobileNav.js?v=4"></script>
</body>
</html>

<script>
function confirmDelete(event) {
    event.preventDefault();
    const form = event.target;

    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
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

<?php
$conn->close();
?>
