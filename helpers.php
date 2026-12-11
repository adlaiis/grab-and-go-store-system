<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . "/vendor/autoload.php";
require_once __DIR__ . "/databaseConnection.php";

function log_activity($conn, $action, $userid = "")
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }

    if ($userid == "" && isset($_SESSION['user_id'])) {
        $userid = $_SESSION['user_id'];
    }

    if ($userid != "") {
        db_query($conn, "INSERT INTO logs (user_id, action, action_time) VALUES (?, ?, NOW())", "is", (int)$userid, $action);
    } else {
        db_query($conn, "INSERT INTO logs (user_id, action, action_time) VALUES (NULL, ?, NOW())", "s", $action);
    }
}

function product_code($product_id)
{
    return "P-".(int)$product_id;
}

function product_id_from_code($product_code)
{
    $product_code = trim($product_code);
    $product_code = preg_replace('/^P-/i', '', $product_code);

    return (int)$product_code;
}

function inventory_products($conn, $include_product_id = 0)
{
    $products = [];
    // archived products are hidden, except the one an old sale being edited points to
    $result = db_query($conn, "SELECT product_id, product_code, product_name, price, quantity_available FROM products
        WHERE is_archived = 0 OR product_id = ? ORDER BY product_id DESC", "i", (int)$include_product_id);

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $products[] = [
                "product_id" => (int)$row['product_id'],
                "product_code" => $row['product_code'] ?: product_code($row['product_id']),
                "product_name" => $row['product_name'],
                "price" => (float)$row['price'],
                "quantity_available" => (int)$row['quantity_available']
            ];
        }
    }

    return $products;
}

//save sale and transaction
function save_product_sale($conn, $product_id, $quantity_sold, $transaction_date, $payment_method)
{
    // any unexpected database error is rolled back and reported, never a crash
    try {
        return save_product_sale_unsafe($conn, $product_id, $quantity_sold, $transaction_date, $payment_method);
    } catch (mysqli_sql_exception $e) {
        try { $conn->rollback(); } catch (Throwable $ignored) {}
        return ["success" => false, "message" => "Something went wrong while saving. Nothing was changed."];
    }
}

function save_product_sale_unsafe($conn, $product_id, $quantity_sold, $transaction_date, $payment_method)
{
    $product_id = (int)$product_id;
    $quantity_sold = (int)$quantity_sold;
    $payment_method = trim($payment_method);

    if ($product_id <= 0) {
        return ["success" => false, "message" => "Please select a product."];
    }

    if ($quantity_sold <= 0) {
        return ["success" => false, "message" => "Please enter a valid quantity."];
    }

    if (!in_array($payment_method, PAYMENT_METHODS, true)) {
        return ["success" => false, "message" => "Please choose Cash, GCash or Card."];
    }

    //check product (archived products can't be sold)
    $productResult = db_query($conn, "SELECT product_id, price, quantity_available FROM products WHERE product_id = ? AND is_archived = 0", "i", $product_id);
    if (!$productResult || $productResult->num_rows == 0) {
        return ["success" => false, "message" => "No product ID found. Please try again."];
    }

    $product = $productResult->fetch_assoc();

    if ((int)$product['quantity_available'] < $quantity_sold) {
        return ["success" => false, "message" => "Not enough available stock."];
    }

    $total_amount = (float)$product['price'] * $quantity_sold;

    $conn->begin_transaction();

    //update inventory
    $update = db_query($conn, "UPDATE products SET quantity_available = quantity_available - ? WHERE product_id = ? AND quantity_available >= ?", "iii", $quantity_sold, $product_id, $quantity_sold);

    if (!$update || $conn->affected_rows == 0) {
        $conn->rollback();
        return ["success" => false, "message" => "Not enough available stock."];
    }

    //add transaction
    $transactionResult = db_query($conn, "INSERT INTO transactions (product_id, quantity_sold, transaction_date) VALUES (?, ?, ?)", "iis", $product_id, $quantity_sold, $transaction_date);

    if (!$transactionResult) {
        $conn->rollback();
        return ["success" => false, "message" => "Failed to add transaction. Please try again."];
    }

    $transaction_id = $conn->insert_id;

    //add sale
    $saleResult = db_query($conn, "INSERT INTO sales (transaction_id, total_amount, payment_method, sales_date) VALUES (?, ?, ?, ?)", "idss", $transaction_id, $total_amount, $payment_method, $transaction_date);

    if (!$saleResult) {
        $conn->rollback();
        return ["success" => false, "message" => "Failed to add sale. Please try again."];
    }

    $sale_id = $conn->insert_id;
    $conn->commit();

    return [
        "success" => true,
        "message" => "Saved successfully.",
        "transaction_id" => $transaction_id,
        "sale_id" => $sale_id,
        "total_amount" => $total_amount
    ];
}

//update sale and transaction
function update_product_sale($conn, $transaction_id, $sales_id, $product_id, $quantity_sold, $transaction_date, $payment_method)
{
    // any unexpected database error is rolled back and reported, never a crash
    try {
        return update_product_sale_unsafe($conn, $transaction_id, $sales_id, $product_id, $quantity_sold, $transaction_date, $payment_method);
    } catch (mysqli_sql_exception $e) {
        try { $conn->rollback(); } catch (Throwable $ignored) {}
        return ["success" => false, "message" => "Something went wrong while saving. Nothing was changed."];
    }
}

function update_product_sale_unsafe($conn, $transaction_id, $sales_id, $product_id, $quantity_sold, $transaction_date, $payment_method)
{
    $transaction_id = (int)$transaction_id;
    $sales_id = (int)$sales_id;
    $product_id = (int)$product_id;
    $quantity_sold = (int)$quantity_sold;
    $payment_method = trim($payment_method);

    if ($product_id <= 0) {
        return ["success" => false, "message" => "Please select a product."];
    }

    if ($quantity_sold <= 0) {
        return ["success" => false, "message" => "Please enter a valid quantity."];
    }

    if (!in_array($payment_method, PAYMENT_METHODS, true)) {
        return ["success" => false, "message" => "Please choose Cash, GCash or Card."];
    }

    //check old transaction
    $oldResult = db_query($conn, "SELECT product_id, quantity_sold FROM transactions WHERE transaction_id = ?", "i", $transaction_id);
    if (!$oldResult || $oldResult->num_rows == 0) {
        return ["success" => false, "message" => "No transaction found."];
    }

    $old = $oldResult->fetch_assoc();
    $old_product_id = (int)$old['product_id'];
    $old_quantity = (int)$old['quantity_sold'];

    //check product (switching an old sale to an archived product isn't allowed)
    $productResult = db_query($conn, "SELECT price, quantity_available FROM products WHERE product_id = ? AND (is_archived = 0 OR product_id = ?)", "ii", $product_id, $old_product_id);
    if (!$productResult || $productResult->num_rows == 0) {
        return ["success" => false, "message" => "No product ID found. Please try again."];
    }

    $product = $productResult->fetch_assoc();
    $available = (int)$product['quantity_available'];

    if ($old_product_id == $product_id) {
        $quantity_change = $quantity_sold - $old_quantity;
        $needed_stock = ($quantity_change > 0) ? $quantity_change : 0;
    } else {
        $needed_stock = $quantity_sold;
    }

    if ($available < $needed_stock) {
        return ["success" => false, "message" => "Not enough available stock."];
    }

    $total_amount = (float)$product['price'] * $quantity_sold;

    $conn->begin_transaction();

    if ($old_product_id == $product_id) {
        //update stock difference
        if ($quantity_change > 0) {
            $update = db_query($conn, "UPDATE products SET quantity_available = quantity_available - ? WHERE product_id = ? AND quantity_available >= ?", "iii", $quantity_change, $product_id, $quantity_change);

            if (!$update || $conn->affected_rows == 0) {
                $conn->rollback();
                return ["success" => false, "message" => "Not enough available stock."];
            }
        } elseif ($quantity_change < 0) {
            $return_quantity = abs($quantity_change);
            $update = db_query($conn, "UPDATE products SET quantity_available = quantity_available + ? WHERE product_id = ?", "ii", $return_quantity, $product_id);

            if (!$update) {
                $conn->rollback();
                return ["success" => false, "message" => "Failed to update inventory. Please try again."];
            }
        }
    } else {
        //return old stock
        $return = db_query($conn, "UPDATE products SET quantity_available = quantity_available + ? WHERE product_id = ?", "ii", $old_quantity, $old_product_id);

        if (!$return) {
            $conn->rollback();
            return ["success" => false, "message" => "Failed to update inventory. Please try again."];
        }

        //update new stock
        $update = db_query($conn, "UPDATE products SET quantity_available = quantity_available - ? WHERE product_id = ? AND quantity_available >= ?", "iii", $quantity_sold, $product_id, $quantity_sold);

        if (!$update || $conn->affected_rows == 0) {
            $conn->rollback();
            return ["success" => false, "message" => "Not enough available stock."];
        }
    }

    //update transaction
    $transactionResult = db_query($conn, "UPDATE transactions SET product_id = ?, quantity_sold = ?, transaction_date = ? WHERE transaction_id = ?", "iisi", $product_id, $quantity_sold, $transaction_date, $transaction_id);

    if (!$transactionResult) {
        $conn->rollback();
        return ["success" => false, "message" => "Failed to update transaction. Please try again."];
    }

    //update sale
    $saleResult = db_query($conn, "UPDATE sales SET total_amount = ?, payment_method = ?, sales_date = ? WHERE sales_id = ?", "dssi", $total_amount, $payment_method, $transaction_date, $sales_id);

    if (!$saleResult) {
        $conn->rollback();
        return ["success" => false, "message" => "Failed to update sale. Please try again."];
    }

    $conn->commit();

    return [
        "success" => true,
        "message" => "Saved successfully.",
        "total_amount" => $total_amount
    ];
}

/* ------------------------------------------------------------------
 * Flash messages + Post/Redirect/Get
 * After a form is saved the page redirects, and the message is shown
 * on the next page. Refreshing or pressing Back can't re-send the form.
 * ------------------------------------------------------------------ */

function flash($type, $title, $text)
{
    $_SESSION['flash'] = ["type" => $type, "title" => $title, "text" => $text];
}

function redirect_to($url)
{
    header("Location: " . $url);
    exit;
}

// prints the pending flash message (if any) as a SweetAlert popup
function flash_render()
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);

    $options = [
        "title" => $f['title'],
        "text" => $f['text'],
        "icon" => $f['type'],
        "background" => "#16252b",
        "color" => "#e8e8e8",
        "confirmButtonColor" => "#335561",
    ];
    // a quick toast for success, a normal popup for everything else
    if ($f['type'] === "success") {
        $options += ["toast" => true, "position" => "top-end", "showConfirmButton" => false, "timer" => 2500, "timerProgressBar" => true];
    }
    echo "<script>window.addEventListener('load', function () { if (window.Swal) { Swal.fire(" .
        json_encode($options, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . "); } });</script>\n";
}

/* ------------------------------------------------------------------
 * One-time form tokens
 * Each form gets a random token that can only be used once, so a
 * double click or a re-sent request can't save the same sale twice.
 * (They also stop other websites from submitting forms for the user.)
 * ------------------------------------------------------------------ */

function form_token_field()
{
    if (empty($_SESSION['form_tokens']) || !is_array($_SESSION['form_tokens'])) {
        $_SESSION['form_tokens'] = [];
    }
    $token = bin2hex(random_bytes(16));
    $_SESSION['form_tokens'][$token] = time();
    // keep only the 50 newest (several tabs can be open at once)
    if (count($_SESSION['form_tokens']) > 50) {
        $_SESSION['form_tokens'] = array_slice($_SESSION['form_tokens'], -50, null, true);
    }
    return '<input type="hidden" name="form_token" value="' . $token . '">';
}

// true the first time a token is used, false for a repeat or a missing token
function form_token_use()
{
    $token = $_POST['form_token'] ?? '';
    if ($token === '' || !isset($_SESSION['form_tokens'][$token])) {
        return false;
    }
    unset($_SESSION['form_tokens'][$token]);
    return true;
}

/* ------------------------------------------------------------------
 * Sale validation
 * ------------------------------------------------------------------ */

const PAYMENT_METHODS = ["Cash", "GCash", "Card"];

// current time in the format of an <input type="datetime-local">
function now_for_input()
{
    return date('Y-m-d\TH:i');
}

/**
 * Checks the fields of a sale form.
 * Blank date = now. Rejects bad or future dates, decimal or non-numeric
 * quantities and unknown payment methods.
 * Returns ["success" => bool, "message" => ..., "product_id", "quantity", "date", "payment"].
 */
function validate_sale_input($product_raw, $quantity_raw, $date_raw, $payment_raw)
{
    $product_raw = trim((string)$product_raw);
    $quantity_raw = trim((string)$quantity_raw);
    $date_raw = trim((string)$date_raw);
    $payment = trim((string)$payment_raw);

    if (!ctype_digit($product_raw) || (int)$product_raw <= 0) {
        return ["success" => false, "message" => "Please select a product from the list."];
    }
    if (!ctype_digit($quantity_raw) || (int)$quantity_raw <= 0) {
        return ["success" => false, "message" => "Quantity must be a whole number of 1 or more."];
    }
    if ((int)$quantity_raw > 100000) {
        return ["success" => false, "message" => "Quantity is too large."];
    }
    if (!in_array($payment, PAYMENT_METHODS, true)) {
        return ["success" => false, "message" => "Please choose Cash, GCash or Card."];
    }

    if ($date_raw === '') {
        $date = date('Y-m-d H:i:s');
    } else {
        $date = null;
        foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s'] as $format) {
            $d = DateTime::createFromFormat('!' . $format, $date_raw);
            if ($d && $d->format($format) === $date_raw) {
                $date = $d;
                break;
            }
        }
        if ($date === null) {
            return ["success" => false, "message" => "Please enter a valid date and time."];
        }
        // allow a minute of clock difference between the browser and the server
        if ($date->getTimestamp() > time() + 60) {
            return ["success" => false, "message" => "The sale date can't be in the future."];
        }
        if ((int)$date->format('Y') < 2000) {
            return ["success" => false, "message" => "Please enter a valid date and time."];
        }
        $date = $date->format('Y-m-d H:i:s');
    }

    return [
        "success" => true,
        "message" => "",
        "product_id" => (int)$product_raw,
        "quantity" => (int)$quantity_raw,
        "date" => $date,
        "payment" => $payment,
    ];
}

/* ------------------------------------------------------------------
 * Deleting sales: put the stock back
 * ------------------------------------------------------------------ */

/**
 * Deletes a transaction and its sale, and returns the sold quantity to stock,
 * all in one database transaction.
 * Returns ["success" => bool, "message", "transaction_id", "sale_id"].
 */
function delete_sale_and_restore_stock($conn, $transaction_id)
{
    $transaction_id = (int)$transaction_id;
    $conn->begin_transaction();
    try {
        $tx = db_query($conn, "SELECT product_id, quantity_sold FROM transactions WHERE transaction_id = ? FOR UPDATE", "i", $transaction_id);
        if (!$tx || $tx->num_rows == 0) {
            $conn->rollback();
            return ["success" => false, "message" => "That sale no longer exists."];
        }
        $t = $tx->fetch_assoc();

        $saleResult = db_query($conn, "SELECT sales_id FROM sales WHERE transaction_id = ?", "i", $transaction_id);
        $sale_id = ($saleResult && $saleResult->num_rows) ? (int)$saleResult->fetch_assoc()['sales_id'] : 0;

        // return the items to stock (skipped if the product row is gone)
        db_query($conn, "UPDATE products SET quantity_available = quantity_available + ? WHERE product_id = ?",
            "ii", (int)$t['quantity_sold'], (int)$t['product_id']);

        db_query($conn, "DELETE FROM sales WHERE transaction_id = ?", "i", $transaction_id);
        db_query($conn, "DELETE FROM transactions WHERE transaction_id = ?", "i", $transaction_id);

        $conn->commit();
        return ["success" => true, "message" => "", "transaction_id" => $transaction_id, "sale_id" => $sale_id,
                "quantity" => (int)$t['quantity_sold']];
    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        return ["success" => false, "message" => "Failed to delete. Please try again."];
    }
}

function transaction_id_for_sale($conn, $sales_id)
{
    $r = db_query($conn, "SELECT transaction_id FROM sales WHERE sales_id = ?", "i", (int)$sales_id);
    return ($r && $r->num_rows) ? (int)$r->fetch_assoc()['transaction_id'] : 0;
}

/* ------------------------------------------------------------------
 * Products: validation, and archive instead of delete
 * ------------------------------------------------------------------ */

/**
 * Checks the fields of a product form.
 * Returns ["success" => bool, "message", "name", "description", "price", "quantity"].
 */
function validate_product_input($name_raw, $description_raw, $price_raw, $quantity_raw)
{
    $name = trim(preg_replace('/\s+/', ' ', (string)$name_raw));
    $description = trim((string)$description_raw);
    $price_raw = trim((string)$price_raw);
    $quantity_raw = trim((string)$quantity_raw);

    if ($name === '') {
        return ["success" => false, "message" => "Please enter a product name."];
    }
    if (mb_strlen($name) > 100) {
        return ["success" => false, "message" => "Product name must be 100 characters or less."];
    }
    if (mb_strlen($description) > 1000) {
        return ["success" => false, "message" => "Description must be 1,000 characters or less."];
    }
    if (!preg_match('/^\d+(\.\d{1,2})?$/', $price_raw)) {
        return ["success" => false, "message" => "Price must be a number of 0 or more, with up to 2 decimal places."];
    }
    if ((float)$price_raw > 99999999.99) {
        return ["success" => false, "message" => "Price is too large."];
    }
    if (!ctype_digit($quantity_raw)) {
        return ["success" => false, "message" => "Stock must be a whole number of 0 or more."];
    }
    if ((int)$quantity_raw > 1000000) {
        return ["success" => false, "message" => "Stock is too large."];
    }

    return [
        "success" => true,
        "message" => "",
        "name" => ucwords($name),
        "description" => $description === '' ? null : $description,
        "price" => (float)$price_raw,
        "quantity" => (int)$quantity_raw,
    ];
}

/**
 * Deletes a product, or archives it if it has sales history
 * (so past sales still point to a real product).
 * Returns ["success" => bool, "action" => "deleted"|"archived", "name", "message"].
 */
function delete_or_archive_product($conn, $product_id)
{
    $product_id = (int)$product_id;
    $p = db_query($conn, "SELECT product_name FROM products WHERE product_id = ? AND is_archived = 0", "i", $product_id);
    if (!$p || $p->num_rows == 0) {
        return ["success" => false, "message" => "That product no longer exists."];
    }
    $name = $p->fetch_assoc()['product_name'];

    $used = db_query($conn, "SELECT COUNT(*) AS n FROM transactions WHERE product_id = ?", "i", $product_id)->fetch_assoc()['n'];
    if ((int)$used > 0) {
        db_query($conn, "UPDATE products SET is_archived = 1 WHERE product_id = ?", "i", $product_id);
        return ["success" => true, "action" => "archived", "name" => $name,
                "message" => "$name has sales history, so it was archived instead of deleted. Its past sales are kept."];
    }

    db_query($conn, "DELETE FROM products WHERE product_id = ?", "i", $product_id);
    return ["success" => true, "action" => "deleted", "name" => $name, "message" => "$name was deleted."];
}

/* ------------------------------------------------------------------
 * Users: never remove the last admin
 * ------------------------------------------------------------------ */

function active_admin_count($conn, $except_user_id = 0)
{
    $r = db_query($conn, "SELECT COUNT(*) AS n FROM users WHERE role = 'Admin' AND user_id <> ?", "i", (int)$except_user_id);
    return (int)$r->fetch_assoc()['n'];
}

/**
 * Checks the fields of a user form. Returns ["success", "message", "full_name", "email", "username", "role"].
 */
function validate_user_input($full_name_raw, $email_raw, $username_raw, $role_raw)
{
    $full_name = trim(preg_replace('/\s+/', ' ', (string)$full_name_raw));
    $email = trim((string)$email_raw);
    $username = trim((string)$username_raw);
    $role = (string)$role_raw;

    if ($full_name === '' || mb_strlen($full_name) > 100) {
        return ["success" => false, "message" => "Full name is required (100 characters or less)."];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
        return ["success" => false, "message" => "Please enter a valid email address."];
    }
    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
        return ["success" => false, "message" => "Username must be 3–50 characters: letters, numbers, dots, dashes or underscores."];
    }
    if (!in_array($role, ['Admin', 'Employee', 'Cashier'], true)) {
        return ["success" => false, "message" => "Please select a role."];
    }
    return ["success" => true, "message" => "", "full_name" => ucwords($full_name), "email" => $email,
            "username" => $username, "role" => $role];
}

/* ------------------------------------------------------------------
 * List pages: sorting keeps the current search, and searching keeps the current sort
 * ------------------------------------------------------------------ */

function keep_search_fields($field = 'searchinput')
{
    $q = trim((string)($_POST[$field] ?? ''));
    if ($q === '') {
        return '';
    }
    return '<input type="hidden" name="' . htmlspecialchars($field) . '" value="' . htmlspecialchars($q) . '">'
         . '<input type="hidden" name="btnsearch" value="1">';
}

// (each page still checks these values against its own list of allowed columns)
function keep_sort_fields()
{
    if (!isset($_POST['apply-sort-btn'])) {
        return '';
    }
    return '<input type="hidden" name="sort_field" value="' . htmlspecialchars((string)($_POST['sort_field'] ?? '')) . '">'
         . '<input type="hidden" name="sort_order" value="' . htmlspecialchars((string)($_POST['sort_order'] ?? '')) . '">'
         . '<input type="hidden" name="apply-sort-btn" value="1">';
}

/**
 * Save an uploaded profile picture safely.
 * Only real images (JPG, PNG, GIF, WEBP) up to 2 MB are accepted, and the file gets
 * a random name, so nobody can upload a .php file and run it on the server.
 * Returns the path to store in the database, or null if the upload was rejected.
 */
function save_profile_photo($file)
{
    if (empty($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        return null;
    }

    $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || !isset($allowed[$info[2]])) {
        return null;
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$info[2]];
    $relativePath = 'user_photos/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/' . $relativePath)) {
        return null;
    }
    return $relativePath;
}

function send_account_credentials($fullname, $email, $username, $password)
{
    $fullname = htmlspecialchars($fullname);
    $username = htmlspecialchars($username);
    $password = htmlspecialchars($password);

    $body = '<h3 style="color:#335561; margin-bottom:20px;">Hello, '.$fullname.'</h3>
        <p>Your Grab&Go account has been created by the admin.</p>
        <p>Please use these default login details:</p>
        <div style="background:#f8f9fa; padding:15px; border-radius:5px; font-size:16px;">
            <p><strong>Username:</strong> '.$username.'</p>
            <p><strong>Password:</strong> '.$password.'</p>
        </div>
        <p>After logging in, verify your account using the OTP sent to your email.</p>
        <p style="margin-top:10px;font-size:14px;color:#6c757d;">- Grab&Go Team</p>';

    return send_grabgo_email($email, "Grab&Go Account Credentials", $body);
}

function send_otp_verification($fullname, $email, $otp)
{
    $otp = str_pad($otp, 6, "0", STR_PAD_LEFT);
    $fullname = htmlspecialchars($fullname);

    $body = '<h3 style="color:#335561; margin-bottom:20px;">Hello, '.$fullname.'</h3>
        <p>Use the code below to activate your Grab&Go account.</p>
        <p>Verification code:</p>
        <div style="background:#f8f9fa; padding:15px; border-radius:5px; text-align:center; font-size:24px; color:#335561; font-weight:bold;">
            '.$otp.'
        </div>
        <p style="margin-top:10px;font-size:14px;color:#6c757d;">- Grab&Go Team</p>';

    return send_grabgo_email($email, "OTP Verification", $body);
}

function send_grabgo_email($email, $subject, $body)
{
    $mail = new PHPMailer(true);

    try {
        //gmail setup
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        // credentials come from config.php (never stored in the code)
        $mail->Username = MAIL_USERNAME;
        $mail->Password = MAIL_PASSWORD;
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        //send email
        $mail->setFrom(MAIL_USERNAME, MAIL_FROM_NAME);
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->send();

        return true;
    } catch (Exception $e) {
        return false;
    }
}
?>
