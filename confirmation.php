
<?php

session_start();

// =============================================
// CHECK ORDER INFORMATION
// =============================================

$requiredSessions = [
    "chicken",
    "quantity",
    "drink",
    "add_on",
    "delivery_location",
    "payment_method"
];

foreach ($requiredSessions as $key) {
    if (!isset($_SESSION[$key])) {
        header("Location: product.html");
        exit();
    }
}

if (
    !is_array($_SESSION["chicken"]) ||
    !is_array($_SESSION["drink"]) ||
    !is_array($_SESSION["add_on"]) ||
    empty($_SESSION["chicken"]) ||
    !is_string($_SESSION["delivery_location"])
) {
    header("Location: product.html");
    exit();
}

// =============================================
// LOAD PRODUCTS FROM JSON
// =============================================

$productFile = __DIR__ . "/data/products.json";

if (!file_exists($productFile)) {
    die("Products file not found.");
}

$products = json_decode(file_get_contents($productFile), true);

if (!is_array($products)) {
    die("Invalid products.json file.");
}

// =============================================
// ORGANIZE ACTIVE PRODUCTS
// =============================================

$prices = [
    "Food" => [],
    "Drinks" => [],
    "Add-ons" => []
];

foreach ($products as $product) {

    if (
        !is_array($product) ||
        !isset($product["name"], $product["category"], $product["price"])
    ) {
        continue;
    }

    if (isset($product["active"]) && $product["active"] !== true) {
        continue;
    }

    $name = trim((string)$product["name"]);
    $category = $product["category"];
    $price = filter_var($product["price"], FILTER_VALIDATE_FLOAT);

    if (
        $name === "" ||
        $price === false ||
        !is_finite((float)$price) ||
        $price <= 0 ||
        !isset($prices[$category])
    ) {
        continue;
    }

    $prices[$category][$name] = (float)$price;
}

// =============================================
// GET ORDER INFORMATION
// =============================================

$chicken = $_SESSION["chicken"];
$drink = $_SESSION["drink"];
$addOn = $_SESSION["add_on"];

$quantity = filter_var($_SESSION["quantity"], FILTER_VALIDATE_INT);

$deliveryLocation = $_SESSION["delivery_location"];
$paymentMethod = $_SESSION["payment_method"];

$allowedPayments = [
    "Cash on Delivery",
    "GCash",
    "Cash on Pick-up"
];

if (
    $quantity === false ||
    $quantity < 1 ||
    $quantity > 495 ||
    !in_array($paymentMethod, $allowedPayments, true)
) {
    header("Location: product.html");
    exit();
}

// =============================================
// CALCULATE CHICKEN TOTAL
// =============================================

$foodTotal = 0;
$chickenQuantity = 0;
$chickenItems = [];

foreach ($chicken as $name => $qty) {

    $validatedQty = filter_var($qty, FILTER_VALIDATE_INT);

    if (
        !is_string($name) ||
        !isset($prices["Food"][$name]) ||
        $validatedQty === false ||
        $validatedQty < 1 ||
        $validatedQty > 99
    ) {
        header("Location: product.html");
        exit();
    }

    $price = $prices["Food"][$name];
    $subtotal = $price * $validatedQty;

    $foodTotal += $subtotal;
    $chickenQuantity += $validatedQty;

    $chickenItems[] = [
        "name" => $name,
        "flavor" => $name,
        "quantity" => $validatedQty,
        "price" => $price,
        "subtotal" => $subtotal
    ];
}

if ($chickenQuantity !== $quantity) {
    header("Location: product.html");
    exit();
}

// =============================================
// CALCULATE DRINK TOTAL
// =============================================

$drinkTotal = 0;
$drinkItems = [];
$cleanDrinks = [];

foreach ($drink as $name => $qty) {

    $validatedQty = filter_var($qty, FILTER_VALIDATE_INT);

    if (
        !is_string($name) ||
        !isset($prices["Drinks"][$name]) ||
        $validatedQty === false ||
        $validatedQty < 0 ||
        $validatedQty > 99
    ) {
        header("Location: product.html");
        exit();
    }

    if ($validatedQty > 0) {

        $price = $prices["Drinks"][$name];
        $subtotal = $price * $validatedQty;

        $cleanDrinks[$name] = $validatedQty;
        $drinkTotal += $subtotal;

        $drinkItems[] = [
            "name" => $name,
            "quantity" => $validatedQty,
            "price" => $price,
            "subtotal" => $subtotal
        ];
    }
}

// =============================================
// CALCULATE ADD-ON TOTAL
// =============================================

$addOnTotal = 0;
$addOnItems = [];
$cleanAddOns = [];

foreach ($addOn as $name => $qty) {

    $validatedQty = filter_var($qty, FILTER_VALIDATE_INT);

    if (
        !is_string($name) ||
        !isset($prices["Add-ons"][$name]) ||
        $validatedQty === false ||
        $validatedQty < 0 ||
        $validatedQty > 99
    ) {
        header("Location: product.html");
        exit();
    }

    if ($validatedQty > 0) {

        $price = $prices["Add-ons"][$name];
        $subtotal = $price * $validatedQty;

        $cleanAddOns[$name] = $validatedQty;
        $addOnTotal += $subtotal;

        $addOnItems[] = [
            "name" => $name,
            "quantity" => $validatedQty,
            "price" => $price,
            "subtotal" => $subtotal
        ];
    }
}

// =============================================
// FINAL TOTAL
// =============================================

$total = $foodTotal + $drinkTotal + $addOnTotal;

$_SESSION["total"] = $total;

// =============================================
// CUSTOMER INFORMATION
// =============================================

$error = "";

$customerName = $_POST["customer_name"] ?? "";
$phone = $_POST["phone"] ?? "";
$email = $_POST["email"] ?? "";

// =============================================
// PROCESS CUSTOMER FORM
// =============================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $customerName = trim($customerName);
    $phone = trim($phone);
    $email = trim($email);

    if ($customerName === "") {

        $error = "Please enter your full name.";

    } elseif (
        !preg_match(
            "/^[A-Za-zÀ-ÿ]+(?:[ '-][A-Za-zÀ-ÿ]+)+$/",
            $customerName
        )
    ) {

        $error = "Please enter a valid full name.";

    } elseif (!preg_match("/^09[0-9]{9}$/", $phone)) {

        $error = "Please enter a valid 11-digit Philippine mobile number starting with 09.";

    } elseif (
        $email !== "" &&
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        $error = "Please enter a valid email address.";

    } else {

        $_SESSION["customer_name"] = $customerName;
        $_SESSION["phone"] = $phone;
        $_SESSION["email"] = $email;
        $_SESSION["address"] = $deliveryLocation;

        // =============================================
        // ORDERS JSON FILE
        // =============================================

        $dataDirectory = __DIR__ . "/data";
        $orderFile = $dataDirectory . "/orders.json";

        if (!is_dir($dataDirectory)) {
            if (!mkdir($dataDirectory, 0775, true)) {
                $error = "Unable to create the orders folder.";
            }
        }

        if ($error === "" && !file_exists($orderFile)) {
            if (file_put_contents($orderFile, "[]", LOCK_EX) === false) {
                $error = "Unable to create the orders file.";
            }
        }

        // =============================================
        // READ EXISTING ORDERS
        // =============================================

        if ($error === "") {

            $ordersData = file_get_contents($orderFile);
            $orders = json_decode($ordersData, true);

            if (!is_array($orders)) {
                $error = "Unable to read existing orders. Please check orders.json.";
            }
        }

        // =============================================
        // CREATE AND SAVE ORDER
        // =============================================

        if ($error === "") {

            $orderID = "CG" . date("YmdHis") . random_int(100, 999);

            $newOrder = [

                "order_id" => $orderID,

                "customer_name" => $customerName,
                "phone" => $phone,
                "email" => $email,

                "address" => $deliveryLocation,
                "delivery_location" => $deliveryLocation,

                "chicken" => $chicken,
                "chicken_items" => $chickenItems,
                "quantity" => $quantity,
                "food_total" => $foodTotal,

                "drink" => $cleanDrinks,
                "drink_items" => $drinkItems,
                "drink_total" => $drinkTotal,

                "add_on" => $cleanAddOns,
                "add_on_items" => $addOnItems,
                "add_on_total" => $addOnTotal,

                "payment_method" => $paymentMethod,
                "total" => $total,

                "status" => "Pending",
                "date" => date("Y-m-d H:i:s")
            ];

            $orders[] = $newOrder;

            $saved = file_put_contents(
                $orderFile,
                json_encode(
                    $orders,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
                ),
                LOCK_EX
            );

            if ($saved === false) {

                $error = "Unable to save your order. Please try again.";

            } else {

                $_SESSION["order_id"] = $orderID;
                $_SESSION["order_completed"] = true;

                header("Location: confirmation-success.php");
                exit();
            }
        }
    }
}

// =============================================
// SAFE OUTPUT HELPER
// =============================================

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

?>
