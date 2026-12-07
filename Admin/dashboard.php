<?php

require_once __DIR__ . "/../bootstrap.php";

date_default_timezone_set("Asia/Manila");

chickgo_start_session();

// =============================================
// PREVENT BACK BUTTON CACHE
// =============================================

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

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
// SAFE DISPLAY FUNCTION
// =============================================

function safeDisplay($value, $fallback = "N/A") {

    if (is_string($value) || is_numeric($value)) {
        return htmlspecialchars(
            (string)$value,
            ENT_QUOTES,
            "UTF-8"
        );
    }

    if (is_bool($value)) {
        return $value ? "Yes" : "No";
    }

    return $fallback;
}

// =============================================
// FORMAT DYNAMIC ORDER ITEMS
// =============================================

function formatItems($items) {

    if (empty($items)) {
        return "";
    }

    if (is_string($items)) {
        return safeDisplay($items, "");
    }

    if (!is_array($items)) {
        return "";
    }

    $formatted = [];

    foreach ($items as $key => $value) {

        if (is_array($value)) {

            $name = $value["name"]
                ?? $value["flavor"]
                ?? $value["product"]
                ?? "Unknown Product";

            $quantity = $value["quantity"] ?? 0;

            if (!is_numeric($quantity) || (int)$quantity <= 0) {
                continue;
            }

            $formatted[] =
                safeDisplay($name) .
                " × " . (int)$quantity;

            continue;
        }

        if (!is_numeric($value) || (int)$value <= 0) {
            continue;
        }

        $oldNames = [
            "iceTea" => "Ice Tea",
            "coke" => "Coke",
            "fries" => "Fries"
        ];

        $itemName = $oldNames[$key] ?? $key;

        $formatted[] =
            safeDisplay($itemName) .
            " × " . (int)$value;
    }

    return implode("<br>", $formatted);
}

// =============================================
// FORMAT ALL ORDER PRODUCTS
// =============================================

function formatOrderProducts($order) {

    $products = [];

    $chicken = $order["chicken_items"]
        ?? $order["chicken"]
        ?? [];

    $drinks = $order["drink_items"]
        ?? $order["drink"]
        ?? [];

    $addOns = $order["add_on_items"]
        ?? $order["add_on"]
        ?? [];

    $chickenText = formatItems($chicken);

    if ($chickenText !== "") {
        $products[] = "<strong>Chicken:</strong><br>" . $chickenText;
    }

    $drinkText = formatItems($drinks);

    if ($drinkText !== "") {
        $products[] = "<strong>Drinks:</strong><br>" . $drinkText;
    }

    $addOnText = formatItems($addOns);

    if ($addOnText !== "") {
        $products[] = "<strong>Add-ons:</strong><br>" . $addOnText;
    }

    if (empty($products) && isset($order["product"])) {

        $oldProduct = formatItems($order["product"]);

        if ($oldProduct !== "") {
            $products[] = $oldProduct;
        }
    }

    return !empty($products)
        ? implode("<br><br>", $products)
        : "N/A";
}

// =============================================
// GET TOTAL CHICKEN QUANTITY
// =============================================

function getChickenQuantity($order) {

    if (
        isset($order["quantity"]) &&
        is_numeric($order["quantity"])
    ) {
        return (int)$order["quantity"];
    }

    $chicken = $order["chicken"] ?? [];
    $total = 0;

    if (is_array($chicken)) {

        foreach ($chicken as $item) {

            if (is_array($item)) {
                $total += (int)($item["quantity"] ?? 0);
            } elseif (is_numeric($item)) {
                $total += (int)$item;
            }
        }
    }

    return $total;
}

// =============================================
// ORDERS FILE
// =============================================

$orderFile = chickgo_data_path("orders.json");

if (!file_exists($orderFile)) {

    $dataFolder = dirname($orderFile);

    if (!is_dir($dataFolder)) {
        mkdir($dataFolder, 0775, true);
    }

    file_put_contents($orderFile, "[]", LOCK_EX);
}

$ordersData = file_get_contents($orderFile);
$orders = json_decode($ordersData, true);

if (!is_array($orders)) {
    $orders = [];
}

// =============================================
// DASHBOARD STATISTICS
// =============================================

$totalOrders = count($orders);

$totalSales = 0;
$pendingOrders = 0;
$completedOrders = 0;
$todaysOrders = 0;

$today = date("Y-m-d");

foreach ($orders as $order) {

    if (!is_array($order)) {
        continue;
    }

    $status = $order["status"] ?? "Pending";

    if (!is_string($status)) {
        $status = "Pending";
    }

    // COUNT TODAY'S ORDERS
    $orderDate = (string)($order["date"] ?? "");

    if (substr($orderDate, 0, 10) === $today) {
        $todaysOrders++;
    }

    // DO NOT INCLUDE CANCELLED ORDERS IN SALES
    if ($status !== "Cancelled") {

        $orderTotal = $order["total"] ?? 0;

        if (is_numeric($orderTotal)) {
            $totalSales += (float)$orderTotal;
        }
    }

    if ($status === "Pending") {
        $pendingOrders++;
    }

    if (
        $status === "Completed" ||
        $status === "Delivered"
    ) {
        $completedOrders++;
    }
}

// =============================================
// SHOW NEWEST ORDERS FIRST
// =============================================

$recentOrders = array_reverse($orders);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Chick Go Admin Dashboard</title>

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

        /* MAIN CONTENT */

        .main {
            margin-left: 240px;
            padding: 30px;
            min-height: 100vh;
        }

        .header {
            margin-bottom: 30px;
        }

        .header h1 {
            color: #910202;
            font-size: 30px;
        }

        .header p {
            color: #777;
            margin-top: 5px;
        }

        /* STAT CARDS */

        .cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
        }

        .card h3 {
            color: #777;
            font-size: 16px;
            margin-bottom: 12px;
        }

        .card .number {
            font-size: 32px;
            font-weight: bold;
            color: #910202;
        }

        .card.sales .number {
            color: #dc560e;
        }

        .card.today .number {
            color: #dc560e;
        }

        .card-description {
            color: #777;
            font-size: 13px;
            margin-top: 8px;
        }

        /* ORDERS TABLE */

        .orders-container {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
            overflow-x: auto;
        }

        .orders-container h2 {
            color: #910202;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th {
            background: #910202;
            color: white;
            padding: 13px;
            text-align: left;
        }

        td {
            padding: 13px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }

        tr:hover {
            background: #fff8f5;
        }

        .status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
        }

        .pending {
            background: #fff0d6;
            color: #b66a00;
        }

        .completed {
            background: #dff5e3;
            color: #218838;
        }

        .cancelled {
            background: #ffe0e0;
            color: #c00000;
        }

        .preparing {
            background: #e5eaff;
            color: #304caa;
        }

        .out-for-delivery {
            background: #e3f3ff;
            color: #0875d1;
        }

        .no-orders {
            text-align: center;
            padding: 30px;
            color: #777;
        }

        /* CUSTOMER INFO */

        .customer-info {
            line-height: 1.5;
        }

        .customer-name {
            font-weight: bold;
            color: #333;
        }

        .customer-contact {
            font-size: 13px;
            color: #777;
        }

        .product-info {
            line-height: 1.7;
            min-width: 180px;
            font-size: 13px;
        }

        /* RESPONSIVE */

        @media (max-width: 1100px) {

            .cards {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 900px) {

            .main {
                margin-left: 200px;
            }
        }

        @media (max-width: 600px) {

            .main {
                margin-left: 0;
                padding: 20px;
            }

            .cards {
                grid-template-columns: 1fr;
            }

            .header h1 {
                font-size: 25px;
            }
        }

    </style>

</head>

<body>

    <!-- SHARED SIDEBAR -->

    <?php
    $activePage = "dashboard";
    include __DIR__ . "/sidebar.php";
    ?>

    <!-- MAIN CONTENT -->

    <main class="main">

        <div class="header">

            <h1>Admin Dashboard</h1>

            <p>
                Welcome to the Chick Go management system.
            </p>

        </div>

        <!-- STATISTICS -->

        <div class="cards">

            <div class="card">

                <h3>Total Orders</h3>

                <div class="number">
                    <?php echo $totalOrders; ?>
                </div>

            </div>

            <div class="card today">

                <h3>Today's Orders</h3>

                <div class="number">
                    <?php echo $todaysOrders; ?>
                </div>

                <p class="card-description">
                    Orders placed today
                </p>

            </div>

            <div class="card sales">

                <h3>Total Sales</h3>

                <div class="number">
                    ₱<?php echo number_format($totalSales, 2); ?>
                </div>

            </div>

            <div class="card">

                <h3>Pending Orders</h3>

                <div class="number">
                    <?php echo $pendingOrders; ?>
                </div>

            </div>

        </div>

        <!-- RECENT ORDERS -->

        <div class="orders-container">

            <h2>Recent Orders</h2>

            <?php if (empty($recentOrders)): ?>

                <div class="no-orders">
                    No orders yet.
                </div>

            <?php else: ?>

                <table>

                    <thead>

                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach (array_slice($recentOrders, 0, 10) as $order): ?>

                            <?php

                            if (!is_array($order)) {
                                continue;
                            }

                            $status = $order["status"] ?? "Pending";

                            if (!is_string($status)) {
                                $status = "Pending";
                            }

                            $statusClass = "pending";

                            if ($status === "Completed" || $status === "Delivered") {
                                $statusClass = "completed";
                            } elseif ($status === "Cancelled") {
                                $statusClass = "cancelled";
                            } elseif ($status === "Preparing") {
                                $statusClass = "preparing";
                            } elseif ($status === "Out for Delivery") {
                                $statusClass = "out-for-delivery";
                            }

                            $orderTotal = $order["total"] ?? 0;

                            if (!is_numeric($orderTotal)) {
                                $orderTotal = 0;
                            }

                            $quantity = getChickenQuantity($order);

                            ?>

                            <tr>

                                <!-- ORDER ID -->

                                <td>
                                    <?php
                                    echo safeDisplay(
                                        $order["order_id"] ?? "N/A"
                                    );
                                    ?>
                                </td>

                                <!-- CUSTOMER -->

                                <td>

                                    <div class="customer-info">

                                        <div class="customer-name">
                                            <?php
                                            echo safeDisplay(
                                                $order["customer_name"] ?? "N/A"
                                            );
                                            ?>
                                        </div>

                                        <div class="customer-contact">
                                            <?php
                                            echo safeDisplay(
                                                $order["phone"] ?? "No phone"
                                            );
                                            ?>
                                        </div>

                                    </div>

                                </td>

                                <!-- PRODUCTS -->

                                <td class="product-info">
                                    <?php
                                    echo formatOrderProducts($order);
                                    ?>
                                </td>

                                <!-- QUANTITY -->

                                <td>
                                    <?php echo $quantity; ?>
                                </td>

                                <!-- TOTAL -->

                                <td>
                                    ₱<?php
                                    echo number_format((float)$orderTotal, 2);
                                    ?>
                                </td>

                                <!-- STATUS -->

                                <td>

                                    <span class="status <?php echo $statusClass; ?>">
                                        <?php echo safeDisplay($status); ?>
                                    </span>

                                </td>

                                <!-- DATE -->

                                <td>
                                    <?php
                                    echo safeDisplay(
                                        $order["date"] ?? "N/A"
                                    );
                                    ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            <?php endif; ?>

        </div>

    </main>

</body>
</html>
