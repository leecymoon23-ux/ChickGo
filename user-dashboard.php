<?php

require_once __DIR__ . "/bootstrap.php";
chickgo_start_session();

if (
    !isset($_SESSION["user_logged_in"]) ||
    $_SESSION["user_logged_in"] !== true
) {

    header("Location: user-login.php");

    exit;
}

$userName = $_SESSION["user_name"];

$userUsername = $_SESSION["user_username"];

$userEmail = $_SESSION["user_email"];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Chick Go | User Dashboard</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f7f7f7;
        }

        .header {
            background: #910202;
            color: white;
            padding: 20px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 28px;
            font-weight: bold;
        }

        .logo span {
            color: #ff9b52;
        }

        .logout {
            color: white;
            text-decoration: none;
            background: #dc560e;
            padding: 10px 18px;
            border-radius: 7px;
        }

        .dashboard {
            max-width: 1100px;
            margin: 40px auto;
            padding: 20px;
        }

        .welcome {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }

        .welcome h1 {
            color: #910202;
            margin-bottom: 10px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }

        .card i {
            font-size: 35px;
            color: #dc560e;
            margin-bottom: 15px;
        }

        .card h3 {
            margin-bottom: 8px;
        }

        .card a {
            display: inline-block;
            margin-top: 15px;
            background: #910202;
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 7px;
        }

        @media (max-width: 700px) {

            .cards {
                grid-template-columns: 1fr;
            }

            .header {
                padding: 20px;
            }

        }

    </style>

</head>

<body>


<header class="header">

    <div class="logo">
        CHICK <span>GO</span>
    </div>

    <a href="logout.php" class="logout">

        <i class="fas fa-sign-out-alt"></i>

        Logout

    </a>

</header>


<main class="dashboard">


    <div class="welcome">

        <h1>
            Welcome, <?= htmlspecialchars($userName) ?>!
        </h1>

        <p>
            You are successfully logged in to your Chick Go account.
        </p>

        <br>

        <p>
            <strong>Username:</strong>
            <?= htmlspecialchars($userUsername) ?>
        </p>

        <p>
            <strong>Email:</strong>
            <?= htmlspecialchars($userEmail) ?>
        </p>

    </div>


    <div class="cards">


        <div class="card">

            <i class="fas fa-utensils"></i>

            <h3>
                Browse Products
            </h3>

            <p>
                Explore our delicious Chick Go meals.
            </p>

            <a href="product.html">
                View Products
            </a>

        </div>


        <div class="card">

            <i class="fas fa-cart-shopping"></i>

            <h3>
                Order Now
            </h3>

            <p>
                Choose your favorite chicken meal.
            </p>

            <a href="product.html">
                Order Now
            </a>

        </div>


        <div class="card">

            <i class="fas fa-house"></i>

            <h3>
                Home
            </h3>

            <p>
                Return to the Chick Go homepage.
            </p>

            <a href="index.html">
                Go Home
            </a>

        </div>


    </div>

</main>

</body>

</html>