<?php
/* this refreshes each page whenever there are changes like:
   - user fullname and picture
   - accidentally deleted the account of the currently logged in user */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

//database path
$baseDbPath = __DIR__ . DIRECTORY_SEPARATOR . 'databaseConnection.php';
if (!file_exists($baseDbPath)) {
    $baseDbPath = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'databaseConnection.php';
}
require_once $baseDbPath;

if (isset($_SESSION['user_id'])) {

    $id = $_SESSION['user_id'];

    //refresh the name, role, and picture
    $result = db_query($conn, "SELECT full_name, role, img_path FROM users WHERE user_id = ?", "i", (int)$id);

    if ($result && $result->num_rows == 1) {

        $row = $result->fetch_assoc();

        $_SESSION['full_name'] = $row['full_name'];
        $_SESSION['role'] = $row['role'];

        //default image if no uploaded picture yet
        if ($row['img_path'] != "") {
            $_SESSION['img_path'] = $row['img_path'];
        } else {
            $_SESSION['img_path'] = 'default-photo.png';
        }

    } else {

        //save message before logout
        $_SESSION['account_deleted_flash'] = true;
        $flash = $_SESSION['account_deleted_flash'];

        session_unset();
        session_destroy();

        session_start();
        $_SESSION['account_deleted_flash'] = $flash;

        //login path
        $loginPath = "login.php";
        if (strpos($_SERVER['PHP_SELF'], "/admin/") !== false || strpos($_SERVER['PHP_SELF'], "/employee/") !== false || strpos($_SERVER['PHP_SELF'], "/cashier/") !== false) {
            $loginPath = "../login.php";
        }

        header("Location: ".$loginPath);
        exit;
    }
}
?>
