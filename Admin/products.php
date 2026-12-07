<?php

require_once __DIR__ . "/../bootstrap.php";
chickgo_start_session();

// =====================================
// ADMIN LOGIN CHECK
// =====================================

if (
    !isset($_SESSION["admin_logged_in"]) ||
    $_SESSION["admin_logged_in"] !== true
) {
    header("Location: login.php");
    exit();
}

// =====================================
// PRODUCT FILE
// =====================================

$productFile = chickgo_data_path("products.json");

if (!file_exists($productFile)) {
    die("Products file not found. Please create data/products.json first.");
}

// =====================================
// HELPER FUNCTIONS
// =====================================

function getProducts($file) {
    $data = file_get_contents($file);
    $products = json_decode($data, true);

    return is_array($products) ? $products : [];
}

function saveProducts($file, $products) {
    $json = json_encode(
        array_values($products),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    );

    if ($json === false) {
        return false;
    }

    return file_put_contents($file, $json, LOCK_EX) !== false;
}

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function findProductIndex($products, $id) {
    foreach ($products as $index => $product) {
        if ((string)($product["id"] ?? "") === (string)$id) {
            return $index;
        }
    }

    return -1;
}

// =====================================
// CSRF TOKEN
// =====================================

if (empty($_SESSION["product_csrf"])) {
    $_SESSION["product_csrf"] = bin2hex(random_bytes(32));
}

// =====================================
// LOAD PRODUCTS
// =====================================

$products = getProducts($productFile);

$message = "";
$error = "";

// =====================================
// HANDLE PRODUCT ACTIONS
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["product_csrf"], $_POST["csrf_token"])
    ) {
        die("Invalid request. Please refresh the page.");
    }

    $action = $_POST["action"] ?? "";

    // =================================
    // ADD OR EDIT PRODUCT
    // =================================

    if ($action === "save") {

        $id = trim($_POST["id"] ?? "");
        $name = trim($_POST["name"] ?? "");
        $category = $_POST["category"] ?? "";
        $price = $_POST["price"] ?? "";
        $image = trim($_POST["image"] ?? "");
        $active = isset($_POST["active"]);

        $allowedCategories = ["Food", "Drinks", "Add-ons"];

        if ($name === "") {

            $error = "Please enter a product name.";

        } elseif (mb_strlen($name) > 100) {

            $error = "Product name must not exceed 100 characters.";

        } elseif (!in_array($category, $allowedCategories, true)) {

            $error = "Invalid product category.";

        } elseif (!is_numeric($price) || (float)$price <= 0) {

            $error = "Please enter a valid price.";

        } elseif ((float)$price > 1000000) {

            $error = "Product price is too high.";

        } elseif (
            $image !== "" &&
            (
                str_contains($image, "..") ||
                str_contains($image, "\\") ||
                preg_match('/^(https?:\/\/|data:|javascript:)/i', $image)
            )
        ) {

            $error = "Please enter a valid relative image path, such as images/chicken.jpg.";

        } else {

            $duplicate = false;

            foreach ($products as $product) {

                if (
                    strcasecmp(
                        trim((string)($product["name"] ?? "")),
                        $name
                    ) === 0 &&
                    (string)($product["id"] ?? "") !== $id
                ) {
                    $duplicate = true;
                    break;
                }
            }

            if ($duplicate) {

                $error = "A product with this name already exists.";

            } else {

                $price = round((float)$price, 2);

                // EDIT EXISTING PRODUCT
                if ($id !== "") {

                    $index = findProductIndex($products, $id);

                    if ($index === -1) {

                        $error = "Product not found.";

                    } else {

                        $products[$index]["name"] = $name;
                        $products[$index]["category"] = $category;
                        $products[$index]["price"] = $price;
                        $products[$index]["image"] = $image;
                        $products[$index]["active"] = $active;
                    }

                } else {

                    // ADD NEW PRODUCT
                    $products[] = [
                        "id" => uniqid("P"),
                        "name" => $name,
                        "category" => $category,
                        "price" => $price,
                        "image" => $image,
                        "active" => $active
                    ];
                }

                // SAVE PRODUCTS
                if ($error === "") {

                    if (saveProducts($productFile, $products)) {

                        header("Location: products.php?saved=1");
                        exit();

                    } else {

                        $error = "Unable to save products. Check your data folder permissions.";
                    }
                }
            }
        }
    }

    // =================================
    // DELETE PRODUCT
    // =================================

    elseif ($action === "delete") {

        $id = trim($_POST["id"] ?? "");

        $index = findProductIndex($products, $id);

        if ($id === "" || $index === -1) {

            $error = "Product not found.";

        } else {

            unset($products[$index]);

            if (saveProducts($productFile, $products)) {

                header("Location: products.php?deleted=1");
                exit();

            } else {

                $error = "Unable to delete product.";
            }
        }
    }
}

// =====================================
// SUCCESS MESSAGES
// =====================================

if (isset($_GET["saved"])) {
    $message = "Product saved successfully!";
}

if (isset($_GET["deleted"])) {
    $message = "Product deleted successfully!";
}

// RELOAD PRODUCTS
$products = getProducts($productFile);

// =====================================
// EDIT PRODUCT
// =====================================

$editingProduct = null;

if (isset($_GET["edit"])) {

    $editIndex = findProductIndex($products, $_GET["edit"]);

    if ($editIndex !== -1) {
        $editingProduct = $products[$editIndex];
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Products | Chick Go Admin</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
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

        .topbar {
            margin-bottom: 25px;
        }

        .topbar h1 {
            color: #910202;
            margin-bottom: 5px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .card h2 {
            color: #910202;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 7px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        .active-option {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 18px;
        }

        .active-option input {
            width: auto;
        }

        button,
        .edit-btn {
            border: none;
            padding: 10px 16px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-weight: bold;
        }

        .save-btn {
            background: #910202;
            color: white;
        }

        .save-btn:hover {
            background: #dc560e;
        }

        .cancel-btn {
            background: #777;
            color: white;
            text-decoration: none;
            padding: 10px 16px;
            border-radius: 5px;
            display: inline-block;
        }

        .edit-btn {
            background: #dc560e;
            color: white;
        }

        .delete-btn {
            background: #910202;
            color: white;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        th,
        td {
            padding: 13px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #910202;
            color: white;
        }

        .status-active {
            color: green;
            font-weight: bold;
        }

        .status-inactive {
            color: #910202;
            font-weight: bold;
        }

        .message {
            background: #e5f5e8;
            color: #176b2c;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .error {
            background: #ffe5e5;
            color: #910202;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .table-container {
            overflow-x: auto;
        }

        .action-buttons {
            display: flex;
            gap: 7px;
            align-items: center;
        }

        /* RESPONSIVE */

        @media (max-width: 900px) {

            .main {
                margin-left: 200px;
            }
        }

        @media (max-width: 600px) {

            .main {
                margin-left: 0;
                padding: 15px;
            }
        }

    </style>

</head>

<body>

    <!-- SHARED SIDEBAR -->

    <?php
    $activePage = "products";
    include __DIR__ . "/sidebar.php";
    ?>

    <!-- MAIN CONTENT -->

    <main class="main">

        <div class="topbar">

            <h1>Product Management</h1>

            <p>Add, edit, and manage Chick Go products.</p>

        </div>

        <?php if ($message !== ""): ?>

            <div class="message">
                <?= clean($message) ?>
            </div>

        <?php endif; ?>

        <?php if ($error !== ""): ?>

            <div class="error">
                <?= clean($error) ?>
            </div>

        <?php endif; ?>

        <!-- ADD / EDIT PRODUCT FORM -->

        <section class="card">

            <h2>
                <?= $editingProduct ? "Edit Product" : "Add New Product" ?>
            </h2>

            <form method="POST" action="products.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= clean($_SESSION["product_csrf"]) ?>"
                >

                <input type="hidden" name="action" value="save">

                <input
                    type="hidden"
                    name="id"
                    value="<?= clean($editingProduct["id"] ?? "") ?>"
                >

                <div class="form-group">

                    <label>Product Name</label>

                    <input
                        type="text"
                        name="name"
                        maxlength="100"
                        placeholder="Enter product name"
                        value="<?= clean($editingProduct["name"] ?? "") ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Category</label>

                    <?php
                    $selectedCategory = $editingProduct["category"] ?? "Food";
                    ?>

                    <select name="category" required>

                        <option value="Food" <?= $selectedCategory === "Food" ? "selected" : "" ?>>
                            Food
                        </option>

                        <option value="Drinks" <?= $selectedCategory === "Drinks" ? "selected" : "" ?>>
                            Drinks
                        </option>

                        <option value="Add-ons" <?= $selectedCategory === "Add-ons" ? "selected" : "" ?>>
                            Add-ons
                        </option>

                    </select>

                </div>

                <div class="form-group">

                    <label>Price (₱)</label>

                    <input
                        type="number"
                        name="price"
                        min="0.01"
                        max="1000000"
                        step="0.01"
                        placeholder="Enter price"
                        value="<?= clean($editingProduct["price"] ?? "") ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Image Path</label>

                    <input
                        type="text"
                        name="image"
                        placeholder="Example: images/fried_chicken.jpg"
                        value="<?= clean($editingProduct["image"] ?? "") ?>"
                    >

                    <small>Use a relative path inside your ChickGo folder.</small>

                </div>

                <label class="active-option">

                    <input
                        type="checkbox"
                        name="active"
                        value="1"
                        <?= (
                            $editingProduct === null ||
                            ($editingProduct["active"] ?? true)
                        ) ? "checked" : "" ?>
                    >

                    Active Product

                </label>

                <button type="submit" class="save-btn">
                    <?= $editingProduct ? "Update Product" : "Add Product" ?>
                </button>

                <?php if ($editingProduct): ?>

                    <a href="products.php" class="cancel-btn">
                        Cancel
                    </a>

                <?php endif; ?>

            </form>

        </section>

        <!-- PRODUCT LIST -->

        <section class="card">

            <h2>All Products</h2>

            <div class="table-container">

                <table>

                    <thead>

                        <tr>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (empty($products)): ?>

                            <tr>
                                <td colspan="5">No products available.</td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($products as $product): ?>

                                <tr>

                                    <td>
                                        <?= clean($product["name"] ?? "") ?>
                                    </td>

                                    <td>
                                        <?= clean($product["category"] ?? "") ?>
                                    </td>

                                    <td>
                                        ₱<?= number_format((float)($product["price"] ?? 0), 2) ?>
                                    </td>

                                    <td>

                                        <?php if ($product["active"] ?? true): ?>

                                            <span class="status-active">
                                                Active
                                            </span>

                                        <?php else: ?>

                                            <span class="status-inactive">
                                                Inactive
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <div class="action-buttons">

                                            <a
                                                href="products.php?edit=<?= urlencode((string)($product["id"] ?? "")) ?>"
                                                class="edit-btn"
                                            >
                                                Edit
                                            </a>

                                            <form
                                                method="POST"
                                                action="products.php"
                                                onsubmit="return confirm('Are you sure you want to delete this product?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= clean($_SESSION["product_csrf"]) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="delete"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= clean($product["id"] ?? "") ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="delete-btn"
                                                >
                                                    Delete
                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</body>
</html>
