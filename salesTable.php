<?php
/*
 * The Sales list, shared by the admin, employee and cashier Sales pages.
 * Each row is one sale: which product, how many, the total, payment and date.
 * (Sales and Transactions used to be two separate pages showing halves of this.)
 */

// sortable columns: key => [SQL expression, label]
const SALES_SORT_FIELDS = [
    "sale_date"      => ["sale_date", "Date"],
    "sales_id"       => ["s.sales_id", "Sale #"],
    "product_name"   => ["p.product_name", "Product"],
    "quantity_sold"  => ["t.quantity_sold", "Quantity"],
    "total_amount"   => ["s.total_amount", "Total"],
    "payment_method" => ["s.payment_method", "Payment"],
];

// current sort, from the Sort By form (unknown values fall back to newest first)
function sales_list_sort()
{
    $field = $_POST['sort_field'] ?? 'sale_date';
    $order = $_POST['sort_order'] ?? 'DESC';
    if (!isset($_POST['apply-sort-btn']) || !isset(SALES_SORT_FIELDS[$field])) {
        $field = 'sale_date';
    }
    if (!isset($_POST['apply-sort-btn']) || !in_array($order, ['ASC', 'DESC'], true)) {
        $order = 'DESC';
    }
    return [$field, $order];
}

// radio buttons for the Sort By dropdown
function sales_sort_options_html()
{
    [$current] = sales_list_sort();
    $html = '<div class="field">';
    foreach (SALES_SORT_FIELDS as $key => [$sql, $label]) {
        $html .= '<div class="form-check"><label class="form-check-label sort-option">'
            . '<input type="radio" name="sort_field" value="' . $key . '" class="form-check-input sort-option" required'
            . ($key === $current ? ' checked' : '') . '> ' . $label . '</label></div>';
    }
    return $html . '</div>';
}

/**
 * Prints the Sales table.
 * $opts: page => this page (for the delete form), edit => edit page or null, delete => bool
 */
function sales_list_render($conn, array $opts)
{
    [$field, $order] = sales_list_sort();
    $orderBy = SALES_SORT_FIELDS[$field][0] . " " . $order . ", t.transaction_id DESC";

    $select = "SELECT s.sales_id, t.transaction_id, t.product_id, t.quantity_sold, s.total_amount, s.payment_method,
                      COALESCE(s.sales_date, t.transaction_date) AS sale_date,
                      p.product_name, p.product_code, p.is_archived
               FROM transactions t
               LEFT JOIN sales s ON s.transaction_id = t.transaction_id
               LEFT JOIN products p ON p.product_id = t.product_id";

    $search = trim($_POST['searchinput'] ?? '');
    if (isset($_POST['btnsearch']) && $search !== '') {
        // search text is bound as a parameter (prepared statement), never pasted into the SQL
        $like = "%" . $search . "%";
        $result = db_query($conn, $select . " WHERE s.sales_id LIKE ? OR t.transaction_id LIKE ? OR p.product_name LIKE ?
                OR p.product_code LIKE ? OR s.payment_method LIKE ? OR s.total_amount LIKE ? OR COALESCE(s.sales_date, t.transaction_date) LIKE ?
                ORDER BY " . $orderBy, "sssssss", $like, $like, $like, $like, $like, $like, $like);
    } else {
        $result = $conn->query($select . " ORDER BY " . $orderBy);
    }

    if (!$result || $result->num_rows === 0) {
        echo '<div class="text-center fw-bold mt-3 text-white">No record found.</div>';
        return;
    }

    $hasActions = !empty($opts['edit']) || !empty($opts['delete']);
    echo '<table class="table text-center custom-table" id="salesTable">';
    echo '<thead><tr><th scope="col">SALE #</th><th scope="col">PRODUCT</th><th scope="col">QTY</th><th scope="col">TOTAL</th>'
        . '<th scope="col">PAYMENT</th><th scope="col">DATE</th>' . ($hasActions ? '<th scope="col">ACTION</th>' : '') . '</tr></thead><tbody>';

    foreach ($result as $row) {
        $saleNo = $row['sales_id'] !== null ? htmlspecialchars($row['sales_id']) : '—';

        if ($row['product_name'] !== null) {
            $product = htmlspecialchars($row['product_name'])
                . ((int)$row['is_archived'] === 1 ? '<span class="archived-badge">archived</span>' : '')
                . '<span class="sale-product-code">' . htmlspecialchars($row['product_code'] ?: product_code($row['product_id'])) . '</span>';
        } else {
            $product = 'Unknown product<span class="sale-product-code">#' . htmlspecialchars($row['product_id']) . '</span>';
        }

        $total = $row['total_amount'] !== null ? '₱' . number_format((float)$row['total_amount'], 2) : '—';
        $date = $row['sale_date'] ? date('M j, Y g:i A', strtotime($row['sale_date'])) : '—';

        echo '<tr>';
        echo '<td>' . $saleNo . '</td>';
        echo '<td class="text-start">' . $product . '</td>';
        echo '<td>' . htmlspecialchars($row['quantity_sold']) . '</td>';
        echo '<td>' . $total . '</td>';
        echo '<td>' . htmlspecialchars($row['payment_method'] ?? '—') . '</td>';
        echo '<td>' . htmlspecialchars($date) . '</td>';

        if ($hasActions) {
            echo "<td><span class='action-icons'>";
            if (!empty($opts['edit']) && $row['sales_id'] !== null) {
                echo "<a class='action-icon edit' href='" . htmlspecialchars($opts['edit']) . "?id=" . urlencode($row['sales_id']) . "' title='Edit sale' aria-label='Edit sale " . $saleNo . "'>"
                    . "<i class='fa-solid fa-pen-to-square' aria-hidden='true'></i></a> ";
            }
            if (!empty($opts['delete'])) {
                echo "<form method='POST' action='" . htmlspecialchars($opts['page']) . "' style='display:inline; margin:0;' onsubmit='return confirmDelete(event)'>"
                    . "<input type='hidden' name='transaction_id' value='" . (int)$row['transaction_id'] . "'>"
                    . "<input type='hidden' name='delete' value='1'>"
                    . "<button type='submit' name='delete' class='btn p-0 action-icon delete' title='Delete sale' aria-label='Delete sale " . $saleNo . "' style='background:none;border:none;'>"
                    . "<i class='fa-solid fa-trash' aria-hidden='true'></i></button></form>";
            }
            echo '</span></td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table>';
}
