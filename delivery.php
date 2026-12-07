<?php

require_once __DIR__ . "/bootstrap.php";
chickgo_start_session();

// =====================================
// CHECK ORDER INFORMATION
// =====================================

$requiredSessions = [
    "chicken",
    "quantity",
    "drink",
    "add_on",
    "payment_method",
    "total"
];

foreach ($requiredSessions as $sessionKey) {
    if (!isset($_SESSION[$sessionKey])) {
        header("Location: product.html");
        exit();
    }
}

// Validate the saved order structure
if (
    !is_array($_SESSION["chicken"]) ||
    !is_array($_SESSION["drink"]) ||
    !is_array($_SESSION["add_on"]) ||
    !is_numeric($_SESSION["quantity"]) ||
    !is_numeric($_SESSION["total"]) ||
    empty($_SESSION["chicken"]) ||
    (int) $_SESSION["quantity"] < 1 ||
    (float) $_SESSION["total"] <= 0 ||
    !is_string($_SESSION["payment_method"])
) {
    header("Location: product.html");
    exit();
}

// =====================================
// VARIABLES
// =====================================

$error = "";

$deliveryLocation = $_SESSION["delivery_location"] ?? "";

// =====================================
// PROCESS DELIVERY INFORMATION
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $deliveryLocation = trim($_POST["delivery_location"] ?? "");

    // EMPTY ADDRESS
    if ($deliveryLocation === "") {

        $error = "Please enter your delivery location.";

    }

    // MINIMUM LENGTH
    elseif (strlen($deliveryLocation) < 10) {

        $error = "Please enter a complete delivery address.";

    }

    // MUST HAVE MORE THAN ONE WORD
    elseif (!preg_match("/\s/", $deliveryLocation)) {

        $error = "Please enter a complete address with more than one word.";

    }

    // MUST CONTAIN LETTERS
    elseif (!preg_match("/[A-Za-zÀ-ÿ]{2,}/", $deliveryLocation)) {

        $error = "Please enter a valid delivery address.";

    }

    // REJECT ONLY NUMBERS AND SYMBOLS
    elseif (preg_match("/^[0-9\s,.#-]+$/", $deliveryLocation)) {

        $error = "Please enter an address containing actual location details.";

    }

    // REJECT OBVIOUS RANDOM LETTERS
    else {

        $lettersOnly = preg_replace(
            "/[^A-Za-zÀ-ÿ]/",
            "",
            $deliveryLocation
        );

        $vowels = preg_match_all(
            "/[aeiouAEIOU]/",
            $lettersOnly
        );

        if (
            strlen($lettersOnly) >= 15 &&
            $vowels / strlen($lettersOnly) < 0.15
        ) {

            $error = "The delivery address does not appear to be valid. Please enter your actual complete address.";

        }

    }

    // =====================================
    // SAVE VALID ADDRESS
    // =====================================

    if ($error === "") {

        $_SESSION["delivery_location"] = $deliveryLocation;

        header("Location: customer.php");
        exit();

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Delivery Information - Chick Go</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            min-height: 100vh;

            background: linear-gradient(
                135deg,
                #650000,
                #910202 50%,
                #dc560e
            );

            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px 20px;
        }

        .delivery-container {
            width: 100%;
            max-width: 600px;
        }

        .delivery-box {
            background: #ffffff;
            border-radius: 25px;
            padding: 45px 45px 40px;

            box-shadow:
                0 20px 50px rgba(0, 0, 0, 0.30);
        }

        .logo {
            text-align: center;
            font-size: 30px;
            font-weight: 900;
            color: #910202;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }

        .logo span {
            color: #dc560e;
        }

        .subtitle {
            text-align: center;
            color: #777;
            font-size: 15px;
            margin-bottom: 30px;
        }

        /* STEPS */

        .step-indicator {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin-bottom: 30px;
        }

        .step {
            width: 30px;
            height: 30px;
            border-radius: 50%;

            display: flex;
            justify-content: center;
            align-items: center;

            font-size: 13px;
            font-weight: bold;
            background: #eeeeee;
            color: #777;
        }

        .step.active {
            background: #910202;
            color: white;
        }

        .step.completed {
            background: #dc560e;
            color: white;
        }

        .step-line {
            width: 35px;
            height: 3px;
            background: #eeeeee;
        }

        .step-line.active {
            background: #dc560e;
        }

        /* TITLE */

        .title {
            text-align: center;
            color: #910202;
            font-size: 30px;
            font-weight: 800;
            margin-bottom: 10px;
        }

        .description {
            text-align: center;
            color: #666;
            font-size: 15px;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        /* FORM */

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            color: #333;
            font-size: 15px;
            font-weight: 700;
            margin-bottom: 9px;
        }

        .required {
            color: #dc560e;
        }

        .location-icon {
            color: #910202;
            margin-right: 5px;
        }

        .input-box {
            width: 100%;
            padding: 15px 17px;

            border: 2px solid #eeeeee;
            border-radius: 12px;

            font-size: 15px;
            outline: none;

            background: #fffaf7;
            color: #333;

            transition: 0.3s;

            font-family: Arial, Helvetica, sans-serif;
        }

        .input-box:focus {
            border-color: #dc560e;
            background: #ffffff;

            box-shadow:
                0 0 0 4px rgba(220, 86, 14, 0.10);
        }

        textarea.input-box {
            min-height: 120px;
            resize: vertical;
        }

        /* ERROR */

        .error-message {
            background: #ffe5e5;
            color: #a00000;
            border: 1px solid #ffb5b5;
            border-radius: 10px;
            padding: 12px 15px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 14px;
        }

        /* CONTINUE BUTTON */

        .continue-btn {
            width: 100%;
            border: none;
            padding: 16px;
            margin-top: 8px;

            background: linear-gradient(
                135deg,
                #910202,
                #dc560e
            );

            color: white;
            border-radius: 30px;

            font-size: 16px;
            font-weight: 800;

            cursor: pointer;
            transition: 0.3s;

            box-shadow:
                0 8px 20px rgba(145, 2, 2, 0.25);
        }

        .continue-btn:hover {
            transform: translateY(-3px);

            box-shadow:
                0 12px 25px rgba(145, 2, 2, 0.35);
        }

        /* BACK LINK */

        .back-link {
            display: block;
            text-align: center;
            margin-top: 18px;

            color: #910202;
            text-decoration: none;

            font-size: 14px;
            font-weight: 600;
        }

        .back-link:hover {
            color: #dc560e;
        }

        /* MOBILE */

        @media (max-width: 600px) {

            body {
                padding: 20px 15px;
            }

            .delivery-box {
                padding: 35px 25px 30px;
                border-radius: 20px;
            }

            .title {
                font-size: 26px;
            }

            .logo {
                font-size: 26px;
            }

        }

    </style>

</head>

<body>

<div class="delivery-container">

    <div class="delivery-box">

        <!-- LOGO -->

        <div class="logo">
            CHICK <span>GO</span>
        </div>

        <div class="subtitle">
            Crispy. Juicy. Flavorful.
        </div>

        <!-- STEPS -->

        <div class="step-indicator">

            <div class="step completed">✓</div>

            <div class="step-line active"></div>

            <div class="step active">2</div>

            <div class="step-line"></div>

            <div class="step">3</div>

            <div class="step-line"></div>

            <div class="step">4</div>

        </div>

        <!-- TITLE -->

        <h1 class="title">
            Delivery Information
        </h1>

        <p class="description">

            Where would you like your Chick Go order delivered?

            Please provide your complete delivery location.

        </p>

        <!-- ERROR -->

        <?php if ($error !== ""): ?>

            <div class="error-message">

                <?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?>

            </div>

        <?php endif; ?>

        <!-- FORM -->

        <form
            method="POST"
            action="delivery.php"
            id="deliveryForm"
        >

            <div class="form-group">

                <label for="delivery_location">

                    <span class="location-icon">📍</span>

                    Delivery Location

                    <span class="required">*</span>

                </label>

                <textarea
                    id="delivery_location"
                    name="delivery_location"
                    class="input-box"
                    placeholder="Example: Purok 3, Barangay San Isidro, Tagbilaran City, Bohol"
                    minlength="10"
                    maxlength="200"
                    required
                ><?php echo htmlspecialchars($deliveryLocation, ENT_QUOTES, "UTF-8"); ?></textarea>

            </div>

            <button
                type="submit"
                class="continue-btn"
            >
                CONTINUE →
            </button>

        </form>

        <a href="product.html" class="back-link">
            ← Back to Order
        </a>

    </div>

</div>

<script>

// =====================================
// DELIVERY ADDRESS VALIDATION
// =====================================

const deliveryForm =
    document.getElementById("deliveryForm");

const deliveryInput =
    document.getElementById("delivery_location");

deliveryForm.addEventListener("submit", function(event) {

    const address = deliveryInput.value.trim();

    if (address === "") {

        event.preventDefault();

        alert("Please enter your delivery location.");

        deliveryInput.focus();

        return;

    }

    if (address.length < 10) {

        event.preventDefault();

        alert("Please enter a complete delivery address.");

        deliveryInput.focus();

        return;

    }

    if (!/\s/.test(address)) {

        event.preventDefault();

        alert("Please enter a complete address with more than one word.");

        deliveryInput.focus();

        return;

    }

    if (!/[A-Za-zÀ-ÿ]{2,}/.test(address)) {

        event.preventDefault();

        alert("Please enter a valid delivery address.");

        deliveryInput.focus();

        return;

    }

    if (/^[0-9\s,.#-]+$/.test(address)) {

        event.preventDefault();

        alert("Please enter an address containing actual location details.");

        deliveryInput.focus();

        return;

    }

    const lettersOnly = address.replace(
        /[^A-Za-zÀ-ÿ]/g,
        ""
    );

    const vowels = lettersOnly.match(
        /[aeiouAEIOU]/g
    ) || [];

    if (
        lettersOnly.length >= 15 &&
        vowels.length / lettersOnly.length < 0.15
    ) {

        event.preventDefault();

        alert(
            "This does not appear to be a valid address. Please enter your actual complete delivery address."
        );

        deliveryInput.focus();

        return;

    }

});

</script>

</body>
</html>
