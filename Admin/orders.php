<?php
require_once __DIR__ . "/../bootstrap.php";
chickgo_start_session();

// =============================================
// ADMIN LOGIN CHECK
// =============================================

if (
    !isset($_SESSION["admin_logged_in"]) ||
    $_SESSION["admin_logged_in"] !== true
) {
    header("Location: login.php");
    exit();
}

// =============================================
// ORDER FILE
// =============================================

$orderFile = chickgo_data_path("orders.json");

if (!file_exists($orderFile)) {
    if (!is_dir(dirname($orderFile))) {
        mkdir(dirname($orderFile), 0775, true);
    }

    file_put_contents($orderFile, "[]", LOCK_EX);
}

// =============================================
// CSRF TOKEN
// =============================================

if (empty($_SESSION["orders_csrf"])) {
    $_SESSION["orders_csrf"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["orders_csrf"];

$allowedStatuses = [
    "Pending",
    "Preparing",
    "Out for Delivery",
    "Delivered",
    "Cancelled"
];

// =============================================
// HELPER FUNCTIONS
// =============================================

function safeDisplay($value, $fallback = "N/A") {
    if (is_string($value) || is_numeric($value)) {
        return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
    }

    return $fallback;
}

function readOrders($file) {
    if (!file_exists($file)) {
        return [];
    }

    $data = file_get_contents($file);
    $orders = json_decode($data, true);

    return is_array($orders) ? $orders : [];
}

function saveOrders($file, $orders) {
    $json = json_encode(
        array_values($orders),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    );

    if ($json === false) {
        return false;
    }

    return file_put_contents($file, $json, LOCK_EX) !== false;
}

function formatOrderItems($items) {
    if (empty($items)) {
        return "None";
    }

    if (is_string($items)) {
        return safeDisplay($items);
    }

    if (!is_array($items)) {
        return "None";
    }

    $formatted = [];

    foreach ($items as $key => $value) {

        if (is_array($value)) {
            $name = $value["name"]
                ?? $value["flavor"]
                ?? $value["product"]
                ?? "Unknown Product";

            $quantity = (int)($value["quantity"] ?? 0);

        } else {
            $name = $key;
            $quantity = (int)$value;

            $oldNames = [
                "iceTea" => "Ice Tea",
                "coke" => "Coke",
                "fries" => "Fries"
            ];

            $name = $oldNames[$key] ?? $key;
        }

        if ($quantity > 0) {
            $formatted[] = safeDisplay($name) . " × " . $quantity;
        }
    }

    return !empty($formatted)
        ? implode("<br>", $formatted)
        : "None";
}

function getChickenQuantity($order) {
    if (
        isset($order["quantity"]) &&
        is_numeric($order["quantity"])
    ) {
        return (int)$order["quantity"];
    }

    $items = $order["chicken_items"] ?? $order["chicken"] ?? [];
    $total = 0;

    if (is_array($items)) {
        foreach ($items as $item) {
            if (is_array($item)) {
                $total += (int)($item["quantity"] ?? 0);
            } elseif (is_numeric($item)) {
                $total += (int)$item;
            }
        }
    }

    return $total;
}

function getStatusClass($status) {
    switch ($status) {
        case "Preparing":
            return "preparing";

        case "Out for Delivery":
            return "delivery";

        case "Delivered":
        case "Completed":
            return "delivered";

        case "Cancelled":
            return "cancelled";

        default:
            return "pending";
    }
}

// =============================================
// PROCESS ORDER ACTIONS
// =============================================

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($csrfToken, $_POST["csrf_token"])
    ) {
        $error = "Invalid request. Please refresh the page.";

    } else {

        $orders = readOrders($orderFile);

        // =====================================
        // UPDATE ORDER STATUS
        // =====================================

        if (isset($_POST["update_status"])) {

            $orderID = trim($_POST["order_id"] ?? "");
            $newStatus = $_POST["status"] ?? "";
            $found = false;

            if (
                $orderID === "" ||
                !in_array($newStatus, $allowedStatuses, true)
            ) {
                $error = "Please select a valid order and status.";

            } else {

                foreach ($orders as &$order) {

                    if (
                        is_array($order) &&
                        (string)($order["order_id"] ?? "") === $orderID
                    ) {
                        $order["status"] = $newStatus;
                        $found = true;
                        break;
                    }
                }

                unset($order);

                if (!$found) {
                    $error = "Order not found.";

                } elseif (saveOrders($orderFile, $orders)) {
                    $message = "Order status updated successfully!";

                } else {
                    $error = "Unable to save the updated order.";
                }
            }
        }

        // =====================================
        // DELETE CUSTOMER ORDER
        // =====================================

        elseif (isset($_POST["delete_order"])) {

            $orderID = trim($_POST["order_id"] ?? "");

            $updatedOrders = [];
            $found = false;

            if ($orderID === "") {
                $error = "Invalid order ID.";

            } else {

                foreach ($orders as $order) {

                    if (
                        is_array($order) &&
                        (string)($order["order_id"] ?? "") === $orderID
                    ) {
                        $found = true;
                        continue;
                    }

                    $updatedOrders[] = $order;
                }

                if (!$found) {
                    $error = "Order not found.";

                } elseif (saveOrders($orderFile, $updatedOrders)) {
                    $message = "Order deleted successfully!";

                } else {
                    $error = "Unable to delete the order.";
                }
            }

        } else {
            $error = "Invalid action.";
        }
    }

    // =====================================
    // SAVE MESSAGE AND REDIRECT
    // =====================================

    if ($message !== "") {
        $_SESSION["orders_message"] = $message;
    }

    if ($error !== "") {
        $_SESSION["orders_error"] = $error;
    }

    header("Location: orders.php");
    exit();
}

// =============================================
// DISPLAY MESSAGES
// =============================================

$message = $_SESSION["orders_message"] ?? "";
$error = $_SESSION["orders_error"] ?? "";

unset(
    $_SESSION["orders_message"],
    $_SESSION["orders_error"]
);

// =============================================
// LOAD ORDERS
// =============================================

$orders = array_reverse(readOrders($orderFile));

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Chick Go - Orders</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    font-family: Arial, sans-serif;
}

body {
    background: #f5f5f5;
    color: #333;
}

/* =============================================
   SIDEBAR
============================================= */

.sidebar {
    position: fixed;
    left: 0;
    top: 0;
    width: 240px;
    height: 100vh;
    background: #910202;
    color: white;
    padding: 25px 15px;
    z-index: 10;
    display: flex;
    flex-direction: column;
}

.logo {
    text-align: center;
    font-size: 28px;
    font-weight: bold;
    margin-bottom: 40px;
}

.logo span {
    color: #ffb000;
}

.menu {
    list-style: none;
}

.menu li {
    margin-bottom: 12px;
}

.menu a {
    display: block;
    padding: 14px 18px;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    transition: 0.3s ease;
}

.menu a:hover,
.menu .active {
    background: #dc560e;
}

/* =============================================
   LOGOUT BUTTON
   MATCHES DASHBOARD STYLE
============================================= */

.logout {
    margin-top: auto;
    padding-top: 20px;
}

.logout a {
    display: block;
    width: 100%;
    text-align: center;
    padding: 12px;
    background: transparent;
    color: white;
    border: 1px solid rgba(255, 255, 255, 0.6);
    text-decoration: none;
    border-radius: 8px;
    font-weight: bold;
    transition: 0.3s ease;
}

.logout a:hover {
    background: #dc560e;
    border-color: #dc560e;
}

/* =============================================
   MAIN CONTENT
============================================= */

.main {
    margin-left: 240px;
    padding: 30px;
}

.header {
    margin-bottom: 25px;
}

.header h1 {
    color: #910202;
    font-size: 30px;
}

.header p {
    color: #777;
    margin-top: 5px;
}

/* =============================================
   MESSAGES
============================================= */

.message {
    background: #e0f5e5;
    color: #176b30;
    padding: 14px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.error {
    background: #ffe5e5;
    color: #910202;
    padding: 14px;
    border-radius: 8px;
    margin-bottom: 20px;
}

/* =============================================
   ORDERS CONTAINER
============================================= */

.orders-container {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.08);
}

.orders-container h2 {
    color: #910202;
    margin-bottom: 20px;
}

/* =============================================
   TABLE
============================================= */

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1500px;
}

th {
    background: #910202;
    color: white;
    padding: 13px;
    text-align: left;
    white-space: nowrap;
}

td {
    padding: 13px;
    border-bottom: 1px solid #eee;
    vertical-align: top;
}

tr:hover {
    background: #fff8f5;
}

.customer-name {
    font-weight: bold;
    margin-bottom: 5px;
}

.customer-detail {
    font-size: 13px;
    color: #777;
    margin-bottom: 5px;
    overflow-wrap: anywhere;
}

.product-info {
    line-height: 1.8;
    min-width: 130px;
    font-size: 13px;
}

/* =============================================
   STATUS
============================================= */

.status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: bold;
    white-space: nowrap;
    margin-bottom: 8px;
}

.pending {
    background: #fff0d6;
    color: #b66a00;
}

.preparing {
    background: #fff3cd;
    color: #856404;
}

.delivery {
    background: #d9edf7;
    color: #176b87;
}

.delivered {
    background: #dff5e3;
    color: #218838;
}

.cancelled {
    background: #ffe0e0;
    color: #c00000;
}

.status-form select {
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 6px;
    background: white;
    width: 150px;
}

.update-button,
.delete-button {
    padding: 8px 12px;
    border: none;
    border-radius: 6px;
    color: white;
    font-weight: bold;
    cursor: pointer;
    margin-top: 7px;
}

.update-button {
    background: #dc560e;
}

.delete-button {
    display: block;
    background: #910202;
    margin-top: 9px;
}

.update-button:hover {
    background: #b94409;
}

.delete-button:hover {
    background: #c00000;
}

.total {
    font-weight: bold;
    color: #910202;
    white-space: nowrap;
}

.no-orders {
    text-align: center;
    padding: 40px;
    color: #777;
    font-size: 17px;
}

/* =============================================
   RESPONSIVE
============================================= */

@media (max-width: 900px) {

    .sidebar {
        width: 200px;
    }

    .main {
        margin-left: 200px;
    }
}

@media (max-width: 650px) {

    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
        min-height: 350px;
    }

    .logout {
        margin-top: 20px;
    }

    .main {
        margin-left: 0;
        padding: 18px;
    }
}

</style>

</head>

<body>

<!-- =============================================
     SIDEBAR
============================================= -->

<div class="sidebar">

    <div class="logo">
        Chick <span>Go</span>
    </div>

    <ul class="menu">

        <li>
            <a href="dashboard.php">Dashboard</a>
        </li>

        <li>
            <a href="orders.php" class="active">Orders</a>
        </li>

        <li>
            <a href="products.php">Products</a>
        </li>

    </ul>

    <div class="logout">
        <a href="logout.php">Logout</a>
    </div>

</div>

<!-- =============================================
     MAIN CONTENT
============================================= -->

<div class="main">

    <div class="header">
        <h1>Customer Orders</h1>
        <p>View, update, and manage customer orders.</p>
    </div>

    <?php if ($message !== ""): ?>

        <div class="message">
            <?= safeDisplay($message) ?>
        </div>

    <?php endif; ?>

    <?php if ($error !== ""): ?>

        <div class="error">
            <?= safeDisplay($error) ?>
        </div>

    <?php endif; ?>

    <!-- ALL CUSTOMER ORDERS -->

    <div class="orders-container">

        <h2>All Customer Orders</h2>

        <?php if (empty($orders)): ?>

            <div class="no-orders">
                No customer orders yet.
            </div>

        <?php else: ?>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer Information</th>
                            <th>Delivery</th>
                            <th>Chicken</th>
                            <th>Quantity</th>
                            <th>Drinks</th>
                            <th>Add-ons</th>
                            <th>Payment</th>
                            <th>Total</th>
                            <th>Status / Actions</th>
                            <th>Date</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($orders as $order): ?>

                        <?php
                        if (!is_array($order)) {
                            continue;
                        }

                        $status = $order["status"] ?? "Pending";

                        if (!in_array($status, $allowedStatuses, true)) {
                            $status = "Pending";
                        }

                        $statusClass = getStatusClass($status);

                        $chicken = $order["chicken_items"]
                            ?? $order["chicken"] ?? [];

                        $drinks = $order["drink_items"]
                            ?? $order["drink"] ?? [];

                        $addOns = $order["add_on_items"]
                            ?? $order["add_on"] ?? [];

                        $quantity = getChickenQuantity($order);
                        $orderID = (string)($order["order_id"] ?? "");
                        ?>

                        <tr>

                            <td>
                                <?= safeDisplay($orderID) ?>
                            </td>

                            <td>

                                <div class="customer-name">
                                    <?= safeDisplay($order["customer_name"] ?? "N/A") ?>
                                </div>

                                <div class="customer-detail">
                                    Phone:
                                    <?= safeDisplay($order["phone"] ?? "N/A") ?>
                                </div>

                                <div class="customer-detail">
                                    Email:
                                    <?= safeDisplay($order["email"] ?? "N/A") ?>
                                </div>

                            </td>

                            <td>
                                <?= safeDisplay(
                                    $order["delivery_location"]
                                    ?? $order["address"] ?? "N/A"
                                ) ?>
                            </td>

                            <td class="product-info">
                                <?= formatOrderItems($chicken) ?>
                            </td>

                            <td>
                                <?= $quantity ?>
                            </td>

                            <td class="product-info">
                                <?= formatOrderItems($drinks) ?>
                            </td>

                            <td class="product-info">
                                <?= formatOrderItems($addOns) ?>
                            </td>

                            <td>

                                <?= safeDisplay(
                                    $order["payment_method"] ?? "N/A"
                                ) ?>

                                <?php if (!empty($order["gcash_number"])): ?>

                                    <br><br>

                                    <small>
                                        GCash:
                                        <?= safeDisplay($order["gcash_number"]) ?>
                                    </small>

                                <?php endif; ?>

                            </td>

                            <td class="total">
                                ₱<?= number_format(
                                    is_numeric($order["total"] ?? null)
                                        ? (float)$order["total"]
                                        : 0,
                                    2
                                ) ?>
                            </td>

                            <td>

                                <span class="status <?= $statusClass ?>">
                                    <?= safeDisplay($status) ?>
                                </span>

                                <!-- UPDATE STATUS -->

                                <form method="POST"
                                      action="orders.php"
                                      class="status-form">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= safeDisplay($csrfToken, "") ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="order_id"
                                        value="<?= safeDisplay($orderID, "") ?>"
                                    >

                                    <select name="status">

                                        <?php foreach ($allowedStatuses as $option): ?>

                                            <option
                                                value="<?= safeDisplay($option) ?>"
                                                <?= $status === $option ? "selected" : "" ?>
                                            >
                                                <?= safeDisplay($option) ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <br>

                                    <button
                                        type="submit"
                                        name="update_status"
                                        value="1"
                                        class="update-button"
                                    >
                                        Update Status
                                    </button>

                                </form>

                                <!-- DELETE ORDER -->

                                <form
                                    method="POST"
                                    action="orders.php"
                                    onsubmit="return confirm('Are you sure you want to permanently delete this order?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= safeDisplay($csrfToken, "") ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="order_id"
                                        value="<?= safeDisplay($orderID, "") ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="delete_order"
                                        value="1"
                                        class="delete-button"
                                    >
                                        Delete Order
                                    </button>

                                </form>

                            </td>

                            <td>
                                <?= safeDisplay($order["date"] ?? "N/A") ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
