<?php

require_once __DIR__ . "/bootstrap.php";

header("Content-Type: application/json; charset=UTF-8");

// =====================================
// PRODUCT FILE
// =====================================

$productFile = chickgo_data_path("products.json");

// =====================================
// CHECK IF FILE EXISTS
// =====================================

if (!file_exists($productFile)) {

    http_response_code(404);

    echo json_encode([
        "error" => "Products file not found."
    ]);

    exit();
}

// =====================================
// READ PRODUCTS
// =====================================

$fileContent = file_get_contents($productFile);

$products = json_decode($fileContent, true);

if (json_last_error() !== JSON_ERROR_NONE || !is_array($products)) {

    http_response_code(500);

    echo json_encode([
        "error" => "Invalid products file. Please check products.json."
    ]);

    exit();
}

// =====================================
// RETURN ACTIVE PRODUCTS
// =====================================

// Products remain visible unless explicitly inactive.

$activeProducts = array_values(array_filter(
    $products,
    function ($product) {

        return is_array($product)
            && ($product["active"] ?? true) !== false;
    }
));

// =====================================
// OUTPUT PRODUCTS
// =====================================

echo json_encode(
    $activeProducts,
    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
);

exit();

?>
