<?php

require_once __DIR__ . "/bootstrap.php";
chickgo_start_session();

// =====================================
// PROCESS CUSTOMER ORDER
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // =====================================
    // CHECK REQUIRED FIELDS
    // =====================================

    $required = [
        "chicken",
        "quantity",
        "drink",
        "add_on",
        "payment_method"
    ];

    foreach ($required as $field) {
        if (!isset($_POST[$field])) {
            die("Please complete your order.");
        }
    }

    // =====================================
    // LOAD PRODUCTS FROM JSON
    // =====================================

    $productFile = chickgo_data_path("products.json");

    if (!file_exists($productFile)) {
        die("Products file not found.");
    }

    $products = json_decode(file_get_contents($productFile), true);

    if (!is_array($products)) {
        die("Invalid product information.");
    }

    // =====================================
    // ORGANIZE ACTIVE PRODUCT PRICES
    // =====================================

    $chickenPrices = [];
    $drinkPrices = [];
    $addOnPrices = [];

    foreach ($products as $product) {

        if (
            !is_array($product) ||
            !isset($product["name"], $product["category"], $product["price"])
        ) {
            continue;
        }

        // Products are active unless explicitly set to false.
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
            $price <= 0
        ) {
            continue;
        }

        if ($category === "Food") {
            $chickenPrices[$name] = (float)$price;
        } elseif ($category === "Drinks") {
            $drinkPrices[$name] = (float)$price;
        } elseif ($category === "Add-ons") {
            $addOnPrices[$name] = (float)$price;
        }
    }

    // =====================================
    // DECODE CHICKEN ORDERS
    // =====================================

    $chicken = json_decode($_POST["chicken"], true);

    if (!is_array($chicken) || empty($chicken)) {
        die("Please select at least one chicken flavor.");
    }

    $cleanChicken = [];
    $totalQuantity = 0;
    $total = 0;

    foreach ($chicken as $name => $qty) {

        if (!is_string($name) || !isset($chickenPrices[$name])) {
            die("Invalid or unavailable chicken product.");
        }

        $qty = filter_var($qty, FILTER_VALIDATE_INT);

        if ($qty === false || $qty < 1 || $qty > 99) {
            die("Invalid chicken quantity.");
        }

        $cleanChicken[$name] = $qty;
        $totalQuantity += $qty;
        $total += $chickenPrices[$name] * $qty;
    }

    // =====================================
    // VALIDATE TOTAL CHICKEN QUANTITY
    // =====================================

    $submittedQuantity = filter_var(
        $_POST["quantity"],
        FILTER_VALIDATE_INT
    );

    if (
        $submittedQuantity === false ||
        $submittedQuantity !== $totalQuantity
    ) {
        die("Invalid total chicken quantity.");
    }

    // =====================================
    // DECODE DRINK ORDERS
    // =====================================

    $drink = json_decode($_POST["drink"], true);

    if (!is_array($drink)) {
        die("Invalid drink selection.");
    }

    $cleanDrinks = [];

    foreach ($drink as $name => $qty) {

        if (!is_string($name) || !isset($drinkPrices[$name])) {
            die("Invalid or unavailable drink.");
        }

        $qty = filter_var($qty, FILTER_VALIDATE_INT);

        if ($qty === false || $qty < 0 || $qty > 99) {
            die("Invalid drink quantity.");
        }

        if ($qty > 0) {
            $cleanDrinks[$name] = $qty;
            $total += $drinkPrices[$name] * $qty;
        }
    }

    // =====================================
    // DECODE ADD-ON ORDERS
    // =====================================

    $addOn = json_decode($_POST["add_on"], true);

    if (!is_array($addOn)) {
        die("Invalid add-on selection.");
    }

    $cleanAddOns = [];

    foreach ($addOn as $name => $qty) {

        if (!is_string($name) || !isset($addOnPrices[$name])) {
            die("Invalid or unavailable add-on.");
        }

        $qty = filter_var($qty, FILTER_VALIDATE_INT);

        if ($qty === false || $qty < 0 || $qty > 99) {
            die("Invalid add-on quantity.");
        }

        if ($qty > 0) {
            $cleanAddOns[$name] = $qty;
            $total += $addOnPrices[$name] * $qty;
        }
    }

    // =====================================
    // VALIDATE PAYMENT METHOD
    // =====================================

    $paymentMethod = $_POST["payment_method"];

    $allowedPayments = [
        "Cash on Delivery",
        "GCash",
        "Cash on Pick-up"
    ];

    if (!in_array($paymentMethod, $allowedPayments, true)) {
        die("Invalid payment method.");
    }

    // =====================================
    // CLEAR PREVIOUS ORDER INFORMATION
    // =====================================

    unset(
        $_SESSION["order_id"],
        $_SESSION["order_completed"],
        $_SESSION["customer_name"],
        $_SESSION["phone"],
        $_SESSION["address"],
        $_SESSION["email"],
        $_SESSION["delivery_location"],
        $_SESSION["gcash_number"]
    );

    // =====================================
    // SAVE ORDER INFORMATION
    // =====================================

    $_SESSION["chicken"] = $cleanChicken;
    $_SESSION["quantity"] = $totalQuantity;
    $_SESSION["drink"] = $cleanDrinks;
    $_SESSION["add_on"] = $cleanAddOns;
    $_SESSION["payment_method"] = $paymentMethod;
    $_SESSION["total"] = $total;

    // =====================================
    // REDIRECT TO DELIVERY PAGE
    // =====================================

    header("Location: delivery.php");
    exit();
}

// =====================================
// DIRECT ACCESS REDIRECT
// =====================================

header("Location: product.html");
exit();

?>
