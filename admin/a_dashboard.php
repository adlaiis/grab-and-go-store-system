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

//date ranges
$todayStart = date('Y-m-d 00:00:00');
$todayEnd   = date('Y-m-d 23:59:59');

$weekStart = date('Y-m-d 00:00:00', strtotime('monday this week'));
$weekEnd   = date('Y-m-d 23:59:59', strtotime('sunday this week'));

$monthStart = date('Y-m-01 00:00:00');
$monthEnd   = date('Y-m-t 23:59:59');

//metrics
$todaySales = 0.0;
$weeklySales = 0.0;
$monthlySales = 0.0;
$totalInventoryQty = 0;

//sales totals
$salessql = "SELECT
        COALESCE(SUM(CASE WHEN DATE(sales_date) = CURDATE() THEN total_amount END),0) AS today_total,
        COALESCE(SUM(CASE WHEN YEARWEEK(sales_date, 1) = YEARWEEK(CURDATE(), 1) THEN total_amount END),0) AS week_total,
        COALESCE(SUM(CASE WHEN YEAR(sales_date) = YEAR(CURDATE()) AND MONTH(sales_date) = MONTH(CURDATE()) THEN total_amount END),0) AS month_total
     FROM sales";
$result = $conn->query($salessql);
if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $todaySales = (float)($row['today_total'] ?? 0);
    $weeklySales = (float)($row['week_total'] ?? 0);
    $monthlySales = (float)($row['month_total'] ?? 0);
}

//total inventory
$res = $conn->query("SELECT COALESCE(SUM(quantity_available),0) AS total_qty FROM products WHERE is_archived = 0");
if ($res) {
    $totalInventoryQty = (int)($res->fetch_assoc()['total_qty'] ?? 0);
}

//inventory status
$inStockCount = 0;
$lowStockCount = 0;
$outOfStockCount = 0;

$res = $conn->query("SELECT
    SUM(CASE WHEN quantity_available >= 20 THEN 1 ELSE 0 END) AS in_stock,
    SUM(CASE WHEN quantity_available BETWEEN 1 AND 19 THEN 1 ELSE 0 END) AS low_stock,
    SUM(CASE WHEN quantity_available = 0 THEN 1 ELSE 0 END) AS out_of_stock
    FROM products WHERE is_archived = 0");
if ($res) {
    $r = $res->fetch_assoc();
    $inStockCount = (int)($r['in_stock'] ?? 0);
    $lowStockCount = (int)($r['low_stock'] ?? 0);
    $outOfStockCount = (int)($r['out_of_stock'] ?? 0);
}

//low stock
$lowStockItems = [];
$res = $conn->query("SELECT product_name, quantity_available FROM products WHERE is_archived = 0 AND quantity_available < 20 ORDER BY quantity_available ASC, product_name ASC LIMIT 6");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $lowStockItems[] = $row;
    }
}

//sales trend
$trendLabels = [];
$trendValues = [];

$trendStart = date('Y-m-d 00:00:00', strtotime('-6 day'));
$trendEnd   = date('Y-m-d 23:59:59');

$trendMap = [];
$trendsql = "SELECT DATE(sales_date) AS d, COALESCE(SUM(total_amount),0) AS total
     FROM sales
     WHERE sales_date BETWEEN '".$trendStart."' AND '".$trendEnd."'
     GROUP BY DATE(sales_date)
     ORDER BY d";
$result = $conn->query($trendsql);
if ($result && $result->num_rows > 0) {
    foreach ($result as $row) {
        $trendMap[$row['d']] = (float)($row['total'] ?? 0);
    }
}

for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $trendLabels[] = date('D', strtotime($d));
    $trendValues[] = (float)($trendMap[$d] ?? 0);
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
    <link rel="stylesheet" href="../mainContainer.css?v=2">
    <link rel="stylesheet" href="../css/dashboard.css?v=2">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <!-- fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=League+Spartan:wght@100..900&family=Quicksand:wght@300..700&display=swap" rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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
                        <img src="../photos/logo4.png" alt="logo" class="company-logo">
                        <div class="d-flex flex-column company-name-type">
                            <div class="company-name fw-bold text-white">Grab&Go</div>
                            <div class="company-type">Mini Grocery</div>
                        </div>
                    </div>
                </div>

                <!-- navigation tabs -->
                <div class="d-flex flex-column">
                    <a href="a_dashboard.php" class=" sidebar-tab fw-bold" 
                        style="background: linear-gradient(180deg, #2a4a3d, #6e7848) !important; border-radius: 6px; color: #fff;"
                    >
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
                    <div class="col ps-5 fw-bold text-start" id="title" role="heading" aria-level="1">Dashboard</div>

                    <div class="col d-flex justify-content-end pe-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="d-flex flex-column align-items-end">
                                <div class="username fw-bold text-end pb-1"><?php echo $_SESSION['full_name'] ?></div>
                                <div class="username-bg d-inline-flex align-items-center px-3">
                                    <span class="user-position d-flex align-items-center">
                                        <i class="fa fa-user text-white me-2"></i>
                                        <?php echo $_SESSION['role'] ?>
                                    </span>
                                </div>
                            </div>

                            <img src="../<?php echo $_SESSION['img_path'] ?>" alt="Edit your profile" class="user-picture">
                        </div>
                    </div>
                </div>

                <hr id="hr">

                <!-- main content -->
                <div class="row">
                    <div class="col px-4">
                        <!-- Key Statistics -->
                        <div class="col-12">
                            <h3 class="section-title">Key Statistics</h3>
                        </div>

                        <div class="row g-3">
                            <div class="col-lg-3 col-md-6">
                                <div class="stat-card">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <div class="stat-value">₱<?php echo number_format($todaySales, 2); ?></div>
                                            <div class="stat-label">Today's Sales</div>
                                        </div>
                                        <i class="fa fa-calendar stat-icon"></i>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-3 col-md-6">
                                <div class="stat-card">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <div class="stat-value">₱<?php echo number_format($weeklySales, 2); ?></div>
                                            <div class="stat-label">Weekly Sales</div>
                                        </div>
                                        <i class="fa fa-calendar-week stat-icon"></i>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-3 col-md-6">
                                <div class="stat-card">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <div class="stat-value">₱<?php echo number_format($monthlySales, 2); ?></div>
                                            <div class="stat-label">Monthly Sales</div>
                                        </div>
                                        <i class="fa fa-money-bill-wave stat-icon"></i>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-3 col-md-6">
                                <div class="stat-card">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <div class="stat-value"><?php echo number_format($totalInventoryQty); ?></div>
                                            <div class="stat-label">Total Inventory</div>
                                        </div>
                                        <i class="fa fa-boxes-stacked stat-icon"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Charts -->
                        <div class="col-12">
                            <h3 class="section-title">Sales & Inventory Analytics</h3>
                        </div>

                        <div class="row g-3">
                            <div class="col-lg-6">
                                <div class="dashboard-card">
                                    <h5 style="color: #e8e8e8; margin-bottom: 1rem;">Sales Trend (7 Days)</h5>
                                    <div class="chart-container">
                                        <canvas id="salesTrendChart"></canvas>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="dashboard-card">
                                    <h5 style="color: #e8e8e8; margin-bottom: 1rem;">Inventory Status</h5>
                                    <div class="chart-container">
                                        <canvas id="inventoryStatusChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Low Stock Alerts -->
                        <div class="col-12">
                            <h3 class="section-title">Low Stock Alerts</h3>
                        </div>

                        <div class="col-12">
                            <div class="dashboard-card">
                                <div class="alert-box">
                                    <?php foreach ($lowStockItems as $item): ?>
                                    <div class="alert-item">
                                        <span><?php echo htmlspecialchars($item['product_name']); ?> (<?php echo (int)$item['quantity_available']; ?>)</span>
                                        <span class="alert-item-stock"><?php echo (int)$item['quantity_available']; ?> unit<?php echo ((int)$item['quantity_available'] !== 1) ? 's' : ''; ?> left</span>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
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
    //sales chart
    const salesTrendCtx = document.getElementById('salesTrendChart').getContext('2d');
    const salesTrendChart = new Chart(salesTrendCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($trendLabels); ?>,
            datasets: [{
                label: 'Daily Sales (₱)',
                data: <?php echo json_encode($trendValues); ?>,
                borderColor: '#b6c58c',
                backgroundColor: 'rgba(182, 197, 140, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#b6c58c',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: {
                        color: '#e8e8e8',
                        font: { size: 12 }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { color: '#b8d4a8' },
                    grid: { color: 'rgba(255, 255, 255, 0.1)' }
                },
                x: {
                    ticks: { color: '#b8d4a8' },
                    grid: { color: 'rgba(255, 255, 255, 0.1)' }
                }
            }
        }
    });

    //inventory chart
    const inventoryStatusCtx = document.getElementById('inventoryStatusChart').getContext('2d');
    const inventoryStatusChart = new Chart(inventoryStatusCtx, {
        type: 'doughnut',
        data: {
            labels: ['In Stock', 'Low Stock', 'Out of Stock'],
            datasets: [{
                data: [<?php echo $inStockCount; ?>, <?php echo $lowStockCount; ?>, <?php echo $outOfStockCount; ?>],
                backgroundColor: ['#b6c58c', '#ffc107', '#ff4757'],
                borderColor: '#16252b',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: {
                        color: '#e8e8e8',
                        font: { size: 12 },
                        padding: 15
                    }
                }
            }
        }
    });

    //logout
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
<!-- saved/deleted messages -->
<?php flash_render(); ?>
<script src="../mobileNav.js?v=4"></script>
</body>
</html>
