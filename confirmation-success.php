<?php

require_once __DIR__ . "/bootstrap.php";
chickgo_start_session();

// =============================================
// CHECK ORDER STATUS
// =============================================

if (
    !isset($_SESSION["order_completed"]) ||
    $_SESSION["order_completed"] !== true
) {
    header("Location: product.html");
    exit();
}


// =============================================
// GET CUSTOMER INFORMATION
// =============================================

$orderID = $_SESSION["order_id"] ?? "N/A";
$customerName = $_SESSION["customer_name"] ?? "";
$phone = $_SESSION["phone"] ?? "";
$email = $_SESSION["email"] ?? "";
$total = (float) ($_SESSION["total"] ?? 0);
$paymentMethod = $_SESSION["payment_method"] ?? "";
$deliveryLocation = $_SESSION["delivery_location"] ?? "";
$gcashNumber = $_SESSION["gcash_number"] ?? "";


// =============================================
// GET ORDER DETAILS
// =============================================

$chicken = $_SESSION["chicken"] ?? [];
$drink = $_SESSION["drink"] ?? [];
$addOn = $_SESSION["add_on"] ?? [];


// =============================================
// LOAD DYNAMIC PRODUCTS
// =============================================

$productFile = chickgo_data_path("products.json");

$products = [];

if (file_exists($productFile)) {
    $products = json_decode(
        file_get_contents($productFile),
        true
    ) ?? [];
}


// =============================================
// CREATE DYNAMIC PRICE LISTS
// =============================================

$productPrices = [
    "Food" => [],
    "Drinks" => [],
    "Add-ons" => []
];

foreach ($products as $product) {

    $name = $product["name"] ?? "";
    $category = $product["category"] ?? "";
    $price = $product["price"] ?? 0;

    if (
        $name !== "" &&
        isset($productPrices[$category]) &&
        is_numeric($price)
    ) {
        $productPrices[$category][$name] = (float) $price;
    }
}


// =============================================
// HELPER FUNCTION
// =============================================

function e($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}


// =============================================
// BUILD ORDER ITEMS
// =============================================

function buildOrderItems($orders, $prices) {

    $items = [];

    if (!is_array($orders)) {
        return $items;
    }

    foreach ($orders as $name => $quantity) {

        if (
            !is_numeric($quantity) ||
            (int) $quantity <= 0
        ) {
            continue;
        }

        $quantity = (int) $quantity;

        // Find product price
        $price = $prices[$name] ?? null;

        $subtotal = $price !== null
            ? $price * $quantity
            : null;

        $items[] = [
            "name" => $name,
            "quantity" => $quantity,
            "price" => $price,
            "subtotal" => $subtotal
        ];
    }

    return $items;
}


// =============================================
// PREPARE CHICKEN ITEMS
// =============================================

$chickenItems = buildOrderItems(
    $chicken,
    $productPrices["Food"]
);

$chickenQuantity = 0;
$chickenTotal = 0;

foreach ($chickenItems as $item) {

    $chickenQuantity += $item["quantity"];

    if ($item["subtotal"] !== null) {
        $chickenTotal += $item["subtotal"];
    }
}


// =============================================
// PREPARE DRINK ITEMS
// =============================================

$drinkItems = buildOrderItems(
    $drink,
    $productPrices["Drinks"]
);

$drinkTotal = 0;

foreach ($drinkItems as $item) {

    if ($item["subtotal"] !== null) {
        $drinkTotal += $item["subtotal"];
    }
}


// =============================================
// PREPARE ADD-ON ITEMS
// =============================================

$addOnItems = buildOrderItems(
    $addOn,
    $productPrices["Add-ons"]
);

$addOnTotal = 0;

foreach ($addOnItems as $item) {

    if ($item["subtotal"] !== null) {
        $addOnTotal += $item["subtotal"];
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Order Confirmed - Chick Go</title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            background: linear-gradient(
                135deg,
                #fff8f0,
                #ffe9d8
            );

            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 15px;
        }

        .container {
            width: 90%;
            max-width: 650px;
            background: white;
            padding: 40px;
            border-radius: 18px;
            text-align: center;

            box-shadow:
                0 5px 25px rgba(0, 0, 0, 0.12);
        }

        /* SUCCESS ICON */

        .check {
            width: 80px;
            height: 80px;
            background: #910202;
            color: white;
            border-radius: 50%;

            display: flex;
            align-items: center;
            justify-content: center;

            margin: 0 auto 20px;
            font-size: 45px;
        }

        /* TITLE */

        h1 {
            color: #910202;
            margin-bottom: 10px;
        }

        .message {
            color: #555;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        /* ORDER BOX */

        .order-box {
            background: #fff8f0;
            border-radius: 12px;
            padding: 20px;
            text-align: left;
            margin-bottom: 25px;
        }

        .order-box h3 {
            color: #910202;
            margin-bottom: 15px;
        }

        .order-box p {
            margin-bottom: 12px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .order-id {
            font-size: 20px;
            font-weight: bold;
            color: #910202;
        }

        .section-title {
            color: #910202;
            font-weight: bold;
            margin-top: 20px;
            margin-bottom: 12px;
            border-bottom: 1px solid #e6c9b8;
            padding-bottom: 8px;
        }

        .item {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 12px;
            font-size: 14px;
            line-height: 1.5;
        }

        .item-name {
            text-align: left;
            overflow-wrap: anywhere;
        }

        .item-price {
            font-weight: bold;
            text-align: right;
            white-space: nowrap;
        }

        .empty-item {
            color: #777;
            font-size: 14px;
            margin-bottom: 12px;
        }

        .total {
            font-size: 22px;
            font-weight: bold;
            color: #910202;
            border-top: 2px solid #dc560e;
            padding-top: 15px;
            margin-top: 20px;
        }

        /* GCASH INFORMATION */

        .gcash-info {
            background: #eaf3ff;
            border-left: 4px solid #0875d1;
            padding: 12px;
            border-radius: 6px;
            margin-top: 12px;
            margin-bottom: 15px;
        }

        .gcash-info strong {
            color: #0755a5;
        }

        /* HOME BUTTON */

        .home-btn {
            display: inline-block;
            background: #910202;
            color: white;
            text-decoration: none;
            padding: 14px 30px;
            border-radius: 8px;
            font-weight: bold;
            transition: 0.3s;
        }

        .home-btn:hover {
            background: #dc560e;
            transform: translateY(-2px);
        }

        /* MOBILE */

        @media (max-width: 600px) {

            .container {
                width: 100%;
                padding: 30px 20px;
            }

            h1 {
                font-size: 25px;
            }

            .total {
                font-size: 20px;
            }

        }

    </style>

</head>

<body>

<div class="container">

    <!-- SUCCESS ICON -->

    <div class="check">
        ✓
    </div>


    <!-- SUCCESS MESSAGE -->

    <h1>Order Confirmed!</h1>

    <p class="message">

        Thank you,

        <strong>
            <?php echo e($customerName); ?>
        </strong>!

        Your Chick Go order has been successfully placed.

    </p>


    <!-- ORDER INFORMATION -->

    <div class="order-box">

        <h3>Order Details</h3>


        <!-- ORDER ID -->

        <p>

            <strong>Order ID:</strong><br>

            <span class="order-id">
                <?php echo e($orderID); ?>
            </span>

        </p>


        <!-- CUSTOMER DETAILS -->

        <p>

            <strong>Phone Number:</strong><br>

            <?php echo e($phone); ?>

        </p>


        <?php if ($email !== ""): ?>

            <p>

                <strong>Email Address:</strong><br>

                <?php echo e($email); ?>

            </p>

        <?php endif; ?>


        <!-- DELIVERY LOCATION -->

        <p>

            <strong>Delivery Location:</strong><br>

            📍 <?php echo e($deliveryLocation); ?>

        </p>


        <!-- CHICKEN ORDERS -->

        <div class="section-title">
            Chicken Orders
        </div>

        <?php if (!empty($chickenItems)): ?>

            <?php foreach ($chickenItems as $item): ?>

                <div class="item">

                    <div class="item-name">

                        <?php echo e($item["name"]); ?>

                        <br>

                        <small>

                            <?php echo $item["quantity"]; ?>

                            ×

                            <?php if ($item["price"] !== null): ?>

                                ₱<?php echo number_format($item["price"], 2); ?>

                            <?php else: ?>

                                Price unavailable

                            <?php endif; ?>

                        </small>

                    </div>

                    <div class="item-price">

                        <?php if ($item["subtotal"] !== null): ?>

                            ₱<?php echo number_format($item["subtotal"], 2); ?>

                        <?php else: ?>

                            --

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="empty-item">
                No chicken items found.
            </p>

        <?php endif; ?>


        <p>

            <strong>Total Chicken Quantity:</strong>

            <?php echo $chickenQuantity; ?>

        </p>


        <!-- DRINKS -->

        <div class="section-title">
            Drinks
        </div>

        <?php if (!empty($drinkItems)): ?>

            <?php foreach ($drinkItems as $item): ?>

                <div class="item">

                    <div class="item-name">

                        <?php echo e($item["name"]); ?>

                        (<?php echo $item["quantity"]; ?>)

                    </div>

                    <div class="item-price">

                        <?php if ($item["subtotal"] !== null): ?>

                            ₱<?php echo number_format($item["subtotal"], 2); ?>

                        <?php else: ?>

                            --

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="empty-item">
                No drinks selected.
            </p>

        <?php endif; ?>


        <!-- ADD-ONS -->

        <div class="section-title">
            Add-ons
        </div>

        <?php if (!empty($addOnItems)): ?>

            <?php foreach ($addOnItems as $item): ?>

                <div class="item">

                    <div class="item-name">

                        <?php echo e($item["name"]); ?>

                        (<?php echo $item["quantity"]; ?>)

                    </div>

                    <div class="item-price">

                        <?php if ($item["subtotal"] !== null): ?>

                            ₱<?php echo number_format($item["subtotal"], 2); ?>

                        <?php else: ?>

                            --

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="empty-item">
                No add-ons selected.
            </p>

        <?php endif; ?>


        <!-- PAYMENT -->

        <div class="section-title">
            Payment Information
        </div>

        <p>

            <strong>Payment Method:</strong><br>

            <?php echo e($paymentMethod); ?>

        </p>


        <!-- SHOW GCASH NUMBER ONLY FOR GCASH -->

        <?php if ($paymentMethod === "GCash" && $gcashNumber !== ""): ?>

            <div class="gcash-info">

                <p>

                    <strong>GCash Number:</strong><br>

                    <?php echo e($gcashNumber); ?>

                </p>

            </div>

        <?php endif; ?>


        <!-- TOTAL -->

        <div class="total">

            Total:

            ₱<?php echo number_format($total, 2); ?>

        </div>

    </div>


    <!-- BACK TO HOME -->

    <a href="index.html" class="home-btn">
        Back to Home
    </a>

</div>

<script>
try {
    localStorage.removeItem("chickgo_cart");
} catch (err) {}
</script>

</body>

</html>
