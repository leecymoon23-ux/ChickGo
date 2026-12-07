<?php

require_once __DIR__ . "/bootstrap.php";
chickgo_start_session();

// =====================================
// HELPER FUNCTIONS
// =====================================

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Display dynamic product items
function formatItems($items, $fallbackQuantity = 0) {

    $output = [];

    if (is_array($items)) {

        foreach ($items as $key => $item) {

            if (is_array($item)) {

                $name = $item["name"]
                    ?? $item["product"]
                    ?? $item["flavor"]
                    ?? "Unknown Product";

                $quantity = (int)($item["quantity"] ?? 1);

            } elseif (is_numeric($item)) {

                $name = $key;
                $quantity = (int)$item;

            } else {

                $name = $item;
                $quantity = 1;
            }

            if ($quantity > 0) {
                $output[] = clean($name) . " × " . $quantity;
            }
        }
    }

    // Old-format orders
    elseif (is_string($items) && trim($items) !== "") {

        $output[] = clean($items);

        if ($fallbackQuantity > 0) {
            $output[0] .= " × " . (int)$fallbackQuantity;
        }
    }

    return !empty($output) ? implode("<br>", $output) : "None";
}

// =====================================
// FIND ORDER
// =====================================

$order = null;
$error = "";

$orderID = trim($_GET["order_id"] ?? "");

if ($orderID !== "") {

    $searchID = strtoupper($orderID);

    // Correct orders.json location
    $orderFile = chickgo_data_path("orders.json");

    if (!file_exists($orderFile)) {

        $error = "Orders file not found. Please check the data folder.";

    } else {

        $ordersData = file_get_contents($orderFile);

        // Remove possible UTF-8 BOM
        $ordersData = preg_replace('/^\xEF\xBB\xBF/', '', $ordersData);

        $orders = json_decode($ordersData, true);

        if (json_last_error() !== JSON_ERROR_NONE) {

            $error = "Unable to read orders. Please check your orders.json file.";

        } elseif (!is_array($orders)) {

            $error = "Invalid orders data.";

        } else {

            foreach ($orders as $item) {

                if (!is_array($item)) {
                    continue;
                }

                $savedID = strtoupper(
                    trim((string)($item["order_id"] ?? ""))
                );

                if (
                    $savedID !== "" &&
                    hash_equals($savedID, $searchID)
                ) {

                    $order = $item;
                    break;
                }
            }

            if ($order === null) {
                $error = "Order ID not found. Please check your Order ID and try again.";
            }
        }
    }
}

// =====================================
// ORDER INFORMATION
// =====================================

$status = $order["status"] ?? "Pending";

$statusLevel = 1;
$statusClass = "pending";

if ($status === "Preparing") {

    $statusLevel = 2;
    $statusClass = "preparing";

} elseif ($status === "Out for Delivery") {

    $statusLevel = 3;
    $statusClass = "delivery";

} elseif ($status === "Delivered" || $status === "Completed") {

    $statusLevel = 4;
    $statusClass = "delivered";

} elseif ($status === "Cancelled") {

    $statusLevel = 0;
    $statusClass = "cancelled";
}

// Dynamic product details
$chickenItems = $order["chicken_items"]
    ?? $order["chicken"]
    ?? [];

$drinkItems = $order["drink_items"]
    ?? $order["drink"]
    ?? [];

$addOnItems = $order["add_on_items"]
    ?? $order["add_on"]
    ?? [];

// Old-format drinks fallback
if (empty($drinkItems)) {

    $oldDrinks = [];

    if ((int)($order["ice_tea_quantity"] ?? 0) > 0) {
        $oldDrinks["Ice Tea"] = (int)$order["ice_tea_quantity"];
    }

    if ((int)($order["coke_quantity"] ?? 0) > 0) {
        $oldDrinks["Coke"] = (int)$order["coke_quantity"];
    }

    $drinkItems = $oldDrinks;
}

// Chicken quantity fallback
$chickenQuantity = (int)($order["quantity"] ?? 0);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Track Your Order - Chick Go</title>

    <link rel="stylesheet" href="site-ui.css">

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            background: #fff8f2;
            color: #333;
        }

        /* NAVBAR */

        nav {
            background: #910202;
            padding: 18px 50px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            color: white;
            font-size: 28px;
            font-weight: bold;
        }

        .logo span {
            color: #ffb000;
        }

        nav a {
            color: white;
            text-decoration: none;
            font-weight: bold;
            margin-left: 25px;
        }

        nav a:hover {
            color: #ffb000;
        }

        /* MAIN */

        .container {
            width: 90%;
            max-width: 1000px;
            margin: 50px auto;
        }

        .title {
            text-align: center;
            margin-bottom: 30px;
        }

        .title h1 {
            color: #910202;
            font-size: 36px;
            margin-bottom: 8px;
        }

        .title p {
            color: #777;
            font-size: 16px;
        }

        /* SEARCH BOX */

        .search-box {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            text-align: center;
            margin-bottom: 30px;
        }

        .search-box h2 {
            color: #910202;
            margin-bottom: 20px;
        }

        .search-form {
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .search-form input {
            width: 400px;
            padding: 14px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            outline: none;
        }

        .search-form input:focus {
            border-color: #dc560e;
        }

        .search-form button {
            padding: 14px 25px;
            background: #dc560e;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            font-size: 16px;
        }

        .search-form button:hover {
            background: #b94409;
        }

        /* ERROR */

        .error {
            background: #ffe0e0;
            color: #c00000;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            margin-top: 20px;
        }

        /* ORDER CARD */

        .order-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eee;
            padding-bottom: 20px;
            margin-bottom: 25px;
        }

        .order-header h2 {
            color: #910202;
        }

        .order-id {
            color: #777;
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        /* STATUS */

        .current-status {
            text-align: center;
            margin-bottom: 35px;
        }

        .current-status h3 {
            color: #910202;
            margin-bottom: 10px;
        }

        .status-badge {
            display: inline-block;
            padding: 12px 25px;
            border-radius: 30px;
            font-size: 18px;
            font-weight: bold;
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

        /* TRACKING */

        .tracking {
            display: flex;
            justify-content: space-between;
            position: relative;
            margin: 40px 20px;
        }

        .tracking::before {
            content: "";
            position: absolute;
            top: 20px;
            left: 8%;
            right: 8%;
            height: 5px;
            background: #ddd;
            z-index: 0;
        }

        .step {
            text-align: center;
            position: relative;
            z-index: 1;
            width: 25%;
        }

        .circle {
            width: 42px;
            height: 42px;
            background: #ddd;
            border-radius: 50%;
            margin: 0 auto 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .step.active .circle {
            background: #dc560e;
            color: white;
        }

        .step.completed .circle {
            background: #218838;
            color: white;
        }

        .step p {
            font-size: 13px;
            color: #777;
            font-weight: bold;
        }

        .step.active p,
        .step.completed p {
            color: #910202;
        }

        /* ORDER DETAILS */

        .details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-top: 35px;
        }

        .detail-box {
            background: #fff8f2;
            padding: 18px;
            border-radius: 10px;
            overflow-wrap: anywhere;
        }

        .detail-box h4 {
            color: #910202;
            margin-bottom: 8px;
        }

        .detail-box p {
            color: #555;
            line-height: 1.7;
        }

        .total-box {
            margin-top: 25px;
            padding: 20px;
            background: #910202;
            color: white;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .total-box strong {
            font-size: 24px;
        }

        /* REFRESH BUTTON */

        .refresh-button {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 22px;
            background: #dc560e;
            color: white;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
        }

        .refresh-button:hover {
            background: #b94409;
        }

        /* FOOTER */

        footer {
            text-align: center;
            padding: 25px;
            color: #777;
            margin-top: 40px;
        }

        /* MOBILE */

        @media (max-width: 700px) {

            nav {
                padding: 15px 20px;
            }

            nav a {
                margin-left: 10px;
                font-size: 13px;
            }

            .search-form {
                flex-direction: column;
            }

            .search-form input {
                width: 100%;
            }

            .tracking {
                flex-direction: column;
                gap: 20px;
            }

            .tracking::before {
                display: none;
            }

            .step {
                width: 100%;
                display: flex;
                align-items: center;
                gap: 15px;
                text-align: left;
            }

            .circle {
                margin: 0;
                flex-shrink: 0;
            }

            .details {
                grid-template-columns: 1fr;
            }

            .order-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }

        }

    </style>

</head>

<body>

<!-- NAVBAR -->

<nav>

    <div class="logo">
        Chick <span>Go</span>
    </div>

    <div>

        <a href="index.html">Home</a>

        <a href="product.html">Products</a>

        <a href="register.php">Register</a>

        <a href="track_order.php">Track Order</a>

        <a href="product.html?cart=open" class="nav-cart-btn" style="margin-left: 20px;">
            🛒 Cart <span class="cart-badge" data-cart-count>0</span>
        </a>

    </div>

</nav>

<!-- MAIN -->

<div class="container">

    <div class="title">

        <h1>Track Your Order</h1>

        <p>
            Enter your Chick Go Order ID to see your order status.
        </p>

    </div>

    <!-- SEARCH -->

    <div class="search-box">

        <h2>Where's My Order?</h2>

        <form
            method="GET"
            action="track_order.php"
            class="search-form"
        >

            <input
                type="text"
                name="order_id"
                placeholder="Enter your Order ID"
                required
                value="<?= clean($orderID) ?>"
            >

            <button type="submit">
                Track Order
            </button>

        </form>

        <?php if ($error !== ""): ?>

            <div class="error">
                <?= clean($error) ?>
            </div>

        <?php endif; ?>

    </div>

    <?php if ($order !== null): ?>

        <!-- ORDER CARD -->

        <div class="order-card">

            <div class="order-header">

                <h2>Your Chick Go Order</h2>

                <div class="order-id">

                    Order ID:

                    <strong>
                        <?= clean($order["order_id"] ?? "N/A") ?>
                    </strong>

                </div>

            </div>

            <!-- CURRENT STATUS -->

            <div class="current-status">

                <h3>Current Order Status</h3>

                <span class="status-badge <?= clean($statusClass) ?>">
                    <?= clean($status) ?>
                </span>

                <br>

                <a
                    href="track_order.php?order_id=<?= urlencode($orderID) ?>"
                    class="refresh-button"
                >
                    ↻ Refresh Status
                </a>

            </div>

            <?php if ($status !== "Cancelled"): ?>

                <!-- TRACKING STEPS -->

                <div class="tracking">

                    <div class="step <?= $statusLevel >= 1 ? "completed" : "" ?>">

                        <div class="circle">✓</div>

                        <p>Order Placed</p>

                    </div>

                    <div class="step <?= $statusLevel >= 3 ? "completed" : ($statusLevel === 2 ? "active" : "") ?>">

                        <div class="circle">
                            <?= $statusLevel >= 2 ? "✓" : "2" ?>
                        </div>

                        <p>Preparing</p>

                    </div>

                    <div class="step <?= $statusLevel >= 4 ? "completed" : ($statusLevel === 3 ? "active" : "") ?>">

                        <div class="circle">
                            <?= $statusLevel >= 3 ? "✓" : "3" ?>
                        </div>

                        <p>Out for Delivery</p>

                    </div>

                    <div class="step <?= $statusLevel >= 4 ? "completed" : "" ?>">

                        <div class="circle">
                            <?= $statusLevel >= 4 ? "✓" : "4" ?>
                        </div>

                        <p>Delivered</p>

                    </div>

                </div>

            <?php else: ?>

                <div class="error">
                    This order has been cancelled.
                </div>

            <?php endif; ?>

            <!-- ORDER DETAILS -->

            <div class="details">

                <div class="detail-box">

                    <h4>Customer</h4>

                    <p>
                        <?= clean($order["customer_name"] ?? "N/A") ?>
                    </p>

                </div>

                <div class="detail-box">

                    <h4>Phone</h4>

                    <p>
                        <?= clean($order["phone"] ?? "N/A") ?>
                    </p>

                </div>

                <div class="detail-box">

                    <h4>Chicken Orders</h4>

                    <p>
                        <?= formatItems($chickenItems, $chickenQuantity) ?>
                    </p>

                </div>

                <div class="detail-box">

                    <h4>Drinks</h4>

                    <p>
                        <?= formatItems($drinkItems) ?>
                    </p>

                </div>

                <div class="detail-box">

                    <h4>Add-ons</h4>

                    <p>
                        <?= formatItems($addOnItems) ?>
                    </p>

                </div>

                <div class="detail-box">

                    <h4>Payment</h4>

                    <p>
                        <?= clean($order["payment_method"] ?? "N/A") ?>
                    </p>

                </div>

                <div class="detail-box">

                    <h4>Delivery Location</h4>

                    <p>
                        <?= clean($order["delivery_location"] ?? "N/A") ?>
                    </p>

                </div>

                <div class="detail-box">

                    <h4>Address</h4>

                    <p>
                        <?= clean($order["address"] ?? "N/A") ?>
                    </p>

                </div>

            </div>

            <!-- TOTAL -->

            <div class="total-box">

                <span>Total Amount</span>

                <strong>
                    ₱<?= number_format((float)($order["total"] ?? 0), 2) ?>
                </strong>

            </div>

        </div>

    <?php endif; ?>

</div>

<footer>

    © <?= date("Y") ?> Chick Go. All Rights Reserved.

</footer>

<script src="site-ui.js"></script>

</body>
</html>
