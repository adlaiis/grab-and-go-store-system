<?php
/*
 * Grab&Go configuration
 *
 * Copy this file to config.php and fill in your own values.
 * config.php is listed in .gitignore, so your real passwords never get uploaded.
 */

// timezone used for sale dates and "today" on the dashboard
define('APP_TIMEZONE', 'Asia/Manila');

// database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'finalproject');

// Gmail account used to send OTP and account emails.
// MAIL_PASSWORD must be a Gmail "App Password", not your normal password:
// https://myaccount.google.com/apppasswords
define('MAIL_USERNAME', 'your.email@gmail.com');
define('MAIL_PASSWORD', 'your-16-character-app-password');
define('MAIL_FROM_NAME', 'Grab&Go');
