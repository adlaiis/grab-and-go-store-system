<?php
session_start();

require_once "databaseConnection.php";
require_once "helpers.php";

if (isset($_SESSION['user_id'])) {
    log_activity($conn, 'Logged Out', (int)$_SESSION['user_id']);
}

session_unset();
session_destroy();

//logout success message
session_start();
$_SESSION['logout_success_flash'] = true;

header("Location: login.php");
exit;
?>
