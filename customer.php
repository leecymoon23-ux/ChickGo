<?php
require_once __DIR__ . "/bootstrap.php";
chickgo_start_session();

// =====================================
// HELPER
// =====================================

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// =====================================
// CHECK ORDER SESSION
// =====================================

$requiredSessions = [
    "chicken",
    "quantity",
    "drink",
    "add_on",
    "delivery_location",
    "payment_method",
    "total"
];

foreach ($requiredSessions as $key) {
    if (!isset($_SESSION[$key])) {
        header("Location: product.html");
        exit();
    }
}

$chicken = $_SESSION["chicken"];
$drinks = $_SESSION["drink"];
$addOns = $_SESSION["add_on"];

if (
    !is_array($chicken) ||
    !is_array($drinks) ||
    !is_array($addOns) ||
    empty($chicken)
) {
    header("Location: product.html");
    exit();
}

// =====================================
// LOAD PRODUCTS AND PRICES
// =====================================

$productFile = chickgo_data_path("products.json");

if (!file_exists($productFile)) {
    die("Products file not found. Please check data/products.json.");
}

$products = json_decode(file_get_contents($productFile), true);

if (!is_array($products)) {
    die("Unable to read products.json. Please check its contents.");
}

$foodPrices = [];
$drinkPrices = [];
$addOnPrices = [];

foreach ($products as $product) {

    if (!is_array($product)) {
        continue;
    }

    if (($product["active"] ?? true) === false) {
        continue;
    }

    $name = trim((string)($product["name"] ?? ""));
    $category = $product["category"] ?? "";
    $price = (float)($product["price"] ?? 0);

    if ($name === "" || $price < 0) {
        continue;
    }

    if ($category === "Food") {
        $foodPrices[$name] = $price;
    } elseif ($category === "Drinks") {
        $drinkPrices[$name] = $price;
    } elseif ($category === "Add-ons") {
        $addOnPrices[$name] = $price;
    }
}

// =====================================
// VALIDATE PAYMENT METHOD
// =====================================

$paymentMethod = $_SESSION["payment_method"];

$allowedPayments = [
    "Cash on Delivery",
    "GCash",
    "Cash on Pick-up"
];

if (!in_array($paymentMethod, $allowedPayments, true)) {
    header("Location: product.html");
    exit();
}

// =====================================
// BUILD ORDER SUMMARY
// =====================================

$chickenItems = [];
$drinkItems = [];
$addOnItems = [];

$foodTotal = 0;
$drinkTotal = 0;
$addOnTotal = 0;
$totalQuantity = 0;

foreach ($chicken as $name => $quantity) {

    $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

    if (
        $quantity === false ||
        $quantity < 1 ||
        !isset($foodPrices[$name])
    ) {
        header("Location: product.html");
        exit();
    }

    $price = $foodPrices[$name];
    $subtotal = $price * $quantity;

    $chickenItems[] = [
        "name" => $name,
        "quantity" => $quantity,
        "price" => $price,
        "subtotal" => $subtotal
    ];

    $foodTotal += $subtotal;
    $totalQuantity += $quantity;
}

foreach ($drinks as $name => $quantity) {

    $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

    if (
        $quantity === false ||
        $quantity < 0 ||
        !isset($drinkPrices[$name])
    ) {
        header("Location: product.html");
        exit();
    }

    if ($quantity === 0) {
        continue;
    }

    $price = $drinkPrices[$name];
    $subtotal = $price * $quantity;

    $drinkItems[] = [
        "name" => $name,
        "quantity" => $quantity,
        "price" => $price,
        "subtotal" => $subtotal
    ];

    $drinkTotal += $subtotal;
}

foreach ($addOns as $name => $quantity) {

    $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

    if (
        $quantity === false ||
        $quantity < 0 ||
        !isset($addOnPrices[$name])
    ) {
        header("Location: product.html");
        exit();
    }

    if ($quantity === 0) {
        continue;
    }

    $price = $addOnPrices[$name];
    $subtotal = $price * $quantity;

    $addOnItems[] = [
        "name" => $name,
        "quantity" => $quantity,
        "price" => $price,
        "subtotal" => $subtotal
    ];

    $addOnTotal += $subtotal;
}

if ($totalQuantity !== (int)$_SESSION["quantity"]) {
    header("Location: product.html");
    exit();
}

$total = $foodTotal + $drinkTotal + $addOnTotal;

$_SESSION["total"] = $total;

// =====================================
// CUSTOMER INFORMATION
// =====================================

$customerName = trim($_POST["customer_name"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$email = trim($_POST["email"] ?? "");
$gcashNumber = trim($_POST["gcash_number"] ?? "");

$error = "";

// =====================================
// PROCESS CUSTOMER FORM
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Customer name
    if (
        $customerName === "" ||
        !preg_match("/^[\p{L}][\p{L}\s.'-]*$/u", $customerName) ||
        !preg_match("/\s/u", $customerName)
    ) {
        $error = "Please enter your complete name.";
    }

    // Phone number
    elseif (!preg_match("/^09[0-9]{9}$/", $phone)) {
        $error = "Please enter a valid 11-digit phone number starting with 09.";
    }

    // Email
    elseif ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    }

    // GCash
    elseif (
        $paymentMethod === "GCash" &&
        !preg_match("/^09[0-9]{9}$/", $gcashNumber)
    ) {
        $error = "Please enter a valid GCash number.";
    }

    else {

        // =====================================
        // SAVE CUSTOMER INFORMATION
        // =====================================

        $_SESSION["customer_name"] = $customerName;
        $_SESSION["phone"] = $phone;
        $_SESSION["email"] = $email;
        $_SESSION["gcash_number"] = $paymentMethod === "GCash"
            ? $gcashNumber
            : "";

        $_SESSION["address"] = $_SESSION["delivery_location"];

        // =====================================
        // PREPARE ORDER
        // =====================================

        $ordersFile = chickgo_data_path("orders.json");
        $dataFolder = chickgo_data_dir();

        if (!is_dir($dataFolder)) {
            $error = "The data folder does not exist.";
        } else {

            $orders = [];

            if (file_exists($ordersFile)) {

                $existingData = file_get_contents($ordersFile);
                $decodedOrders = json_decode($existingData, true);

                if (is_array($decodedOrders)) {
                    $orders = $decodedOrders;
                } elseif (trim($existingData) !== "") {
                    $error = "Unable to read orders.json. Please check the file.";
                }
            }

            if ($error === "") {

                $orderID = "CG" . date("Ymd") . random_int(100, 999);

                $newOrder = [
                    "order_id" => $orderID,
                    "customer_name" => $customerName,
                    "phone" => $phone,
                    "email" => $email,
                    "address" => $_SESSION["delivery_location"],
                    "delivery_location" => $_SESSION["delivery_location"],
                    "gcash_number" => $_SESSION["gcash_number"],

                    "chicken" => $chicken,
                    "chicken_items" => $chickenItems,
                    "quantity" => $totalQuantity,
                    "food_total" => $foodTotal,

                    "drink" => $drinks,
                    "drink_items" => $drinkItems,
                    "drink_total" => $drinkTotal,

                    "add_on" => $addOns,
                    "add_on_items" => $addOnItems,
                    "add_on_total" => $addOnTotal,

                    "payment_method" => $paymentMethod,
                    "total" => $total,
                    "status" => "Pending",
                    "date" => date("Y-m-d H:i:s")
                ];

                $orders[] = $newOrder;

                $jsonData = json_encode(
                    $orders,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
                );

                if ($jsonData === false) {
                    $error = "Unable to prepare your order.";
                } else {

                    $saved = file_put_contents(
                        $ordersFile,
                        $jsonData,
                        LOCK_EX
                    );

                    if ($saved === false) {
                        $error = "Your order could not be saved. Please try again.";
                    } else {

                        $_SESSION["order_id"] = $orderID;
                        $_SESSION["order_completed"] = true;

                        header("Location: confirmation-success.php");
                        exit();
                    }
                }
            }
        }
    }
}

// =====================================
// DISPLAY CUSTOMER PAGE
// =====================================
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Information | Chick Go</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #fff8f0;
            color: #333;
            min-height: 100vh;
        }

        header {
            background: #910202;
            color: white;
            padding: 20px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 27px;
            font-weight: bold;
        }

        .logo span {
            color: #ff9a36;
        }

        header a {
            color: white;
            text-decoration: none;
            font-weight: bold;
        }

        .container {
            width: 90%;
            max-width: 1100px;
            margin: 40px auto;
        }

        .page-title {
            text-align: center;
            margin-bottom: 30px;
        }

        .page-title h1 {
            color: #910202;
            font-size: 32px;
            margin-bottom: 8px;
        }

        .page-title p {
            color: #777;
        }

        .content {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 25px;
            align-items: start;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.08);
        }

        .card h2 {
            color: #910202;
            margin-bottom: 22px;
            font-size: 22px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #ddd;
            border-radius: 7px;
            font-size: 15px;
            outline: none;
        }

        input:focus {
            border-color: #dc560e;
            box-shadow: 0 0 4px rgba(220,86,14,0.3);
        }

        .hint {
            display: block;
            color: #888;
            font-size: 12px;
            margin-top: 6px;
        }

        .error {
            background: #ffe5e5;
            color: #910202;
            border: 1px solid #f5baba;
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
            font-size: 14px;
        }

        .summary-item span:last-child {
            font-weight: bold;
            white-space: nowrap;
        }

        .section-label {
            color: #dc560e;
            font-weight: bold;
            margin-top: 20px;
            margin-bottom: 5px;
        }

        .details {
            margin-top: 20px;
            padding: 15px;
            background: #fff4e8;
            border-radius: 8px;
            line-height: 1.8;
            font-size: 14px;
        }

        .total {
            display: flex;
            justify-content: space-between;
            font-size: 21px;
            font-weight: bold;
            color: #910202;
            padding-top: 20px;
            margin-top: 10px;
        }

        .submit-btn {
            width: 100%;
            background: #910202;
            color: white;
            border: none;
            padding: 15px;
            border-radius: 7px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 12px;
            transition: 0.3s;
        }

        .submit-btn:hover {
            background: #dc560e;
        }

        footer {
            background: #910202;
            color: white;
            text-align: center;
            padding: 18px;
            margin-top: 50px;
        }

        @media (max-width: 750px) {
            .content {
                grid-template-columns: 1fr;
            }

            header {
                padding: 18px 5%;
            }

            .container {
                margin: 25px auto;
            }

            .card {
                padding: 22px;
            }
        }
    </style>
</head>

<body>

<header>
    <div class="logo">CHICK <span>GO</span></div>
    <a href="product.html">Back to Products</a>
</header>

<div class="container">

    <div class="page-title">
        <h1>Customer Information</h1>
        <p>Please provide your details to complete your Chick Go order.</p>
    </div>

    <div class="content">

        <!-- CUSTOMER FORM -->

        <div class="card">

            <h2>Delivery Information</h2>

            <?php if ($error !== ""): ?>
                <div class="error">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="customer.php">

                <div class="form-group">
                    <label for="customer_name">Complete Name</label>
                    <input
                        type="text"
                        id="customer_name"
                        name="customer_name"
                        placeholder="Enter your complete name"
                        value="<?= e($customerName) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        placeholder="09XXXXXXXXX"
                        maxlength="11"
                        pattern="09[0-9]{9}"
                        value="<?= e($phone) ?>"
                        required
                    >
                    <small class="hint">Example: 09123456789</small>
                </div>

                <div class="form-group">
                    <label for="email">Email Address (Optional)</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email address"
                        value="<?= e($email) ?>"
                    >
                </div>

                <?php if ($paymentMethod === "GCash"): ?>

                    <div class="form-group">
                        <label for="gcash_number">GCash Number</label>
                        <input
                            type="tel"
                            id="gcash_number"
                            name="gcash_number"
                            placeholder="09XXXXXXXXX"
                            maxlength="11"
                            pattern="09[0-9]{9}"
                            value="<?= e($gcashNumber) ?>"
                            required
                        >
                    </div>

                <?php endif; ?>

                <div class="details">
                    <strong>Delivery Location:</strong><br>
                    <?= e($_SESSION["delivery_location"]) ?>

                    <br><br>

                    <strong>Payment Method:</strong><br>
                    <?= e($paymentMethod) ?>
                </div>

                <button type="submit" class="submit-btn">
                    CONFIRM MY ORDER
                </button>

            </form>

        </div>

        <!-- ORDER SUMMARY -->

        <div class="card">

            <h2>Order Summary</h2>

            <div class="section-label">CHICKEN</div>

            <?php foreach ($chickenItems as $item): ?>
                <div class="summary-item">
                    <span>
                        <?= e($item["name"]) ?>
                        × <?= e($item["quantity"]) ?>
                    </span>

                    <span>
                        ₱<?= number_format($item["subtotal"], 2) ?>
                    </span>
                </div>
            <?php endforeach; ?>

            <?php if (!empty($drinkItems)): ?>

                <div class="section-label">DRINKS</div>

                <?php foreach ($drinkItems as $item): ?>
                    <div class="summary-item">
                        <span>
                            <?= e($item["name"]) ?>
                            × <?= e($item["quantity"]) ?>
                        </span>

                        <span>
                            ₱<?= number_format($item["subtotal"], 2) ?>
                        </span>
                    </div>
                <?php endforeach; ?>

            <?php endif; ?>

            <?php if (!empty($addOnItems)): ?>

                <div class="section-label">ADD-ONS</div>

                <?php foreach ($addOnItems as $item): ?>
                    <div class="summary-item">
                        <span>
                            <?= e($item["name"]) ?>
                            × <?= e($item["quantity"]) ?>
                        </span>

                        <span>
                            ₱<?= number_format($item["subtotal"], 2) ?>
                        </span>
                    </div>
                <?php endforeach; ?>

            <?php endif; ?>

            <div class="total">
                <span>TOTAL</span>
                <span>₱<?= number_format($total, 2) ?></span>
            </div>

            <small class="hint">
                Please review your order before confirming.
            </small>

        </div>

    </div>

</div>

<footer>
    <p>© <?= date("Y") ?> Chick Go. Crispy. Juicy. Flavorful.</p>
</footer>

</body>
</html>