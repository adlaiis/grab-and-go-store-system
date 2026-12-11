<?php
// load settings: config.php holds your real values (not uploaded to GitHub);
// config.example.php is used if you haven't made one yet
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
} else {
    require_once __DIR__ . '/config.example.php';
}

// one timezone for PHP and MySQL, so "today" means the same thing everywhere
date_default_timezone_set(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Manila');

// DATABASE CONNECTION
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");
$conn->query("SET time_zone = '" . date('P') . "'");

/**
 * Run a query with prepared-statement parameters.
 * User input is always passed separately from the SQL, so it can't change the query.
 *
 *   db_query($conn, "SELECT * FROM users WHERE user_id = ?", "i", $id);
 *
 * Returns a mysqli_result for SELECT queries, or true/false for INSERT/UPDATE/DELETE.
 */
if (!function_exists('db_query')) {
    function db_query($conn, $sql, $types = "", ...$params)
    {
        $stmt = $conn->prepare($sql);
        if ($types !== "") {
            $stmt->bind_param($types, ...$params);
        }
        $ok = $stmt->execute();
        $result = $stmt->get_result();
        return $result !== false ? $result : $ok;
    }
}
?>
