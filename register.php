<?php
require_once __DIR__ . "/bootstrap.php";
chickgo_start_session();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Chick Go | Login Portal</title>

    <link rel="stylesheet" href="chick go.css">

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
            background: #fff8ef;
            min-height: 100vh;
        }

        .portal-container {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px;
        }

        .portal-box {
            width: 100%;
            max-width: 500px;
            background: white;
            padding: 45px;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.15);
        }

        .portal-logo {
            font-size: 35px;
            font-weight: bold;
            color: #910202;
            margin-bottom: 10px;
        }

        .portal-logo span {
            color: #dc560e;
        }

        .portal-box h1 {
            margin-bottom: 10px;
            color: #333;
        }

        .portal-box p {
            color: #777;
            margin-bottom: 30px;
        }

        .portal-button {
            display: block;
            width: 100%;
            padding: 15px;
            margin: 15px 0;
            border-radius: 10px;
            text-decoration: none;
            font-weight: bold;
            font-size: 16px;
            transition: 0.3s;
        }

        .admin-button {
            background: #910202;
            color: white;
        }

        .admin-button:hover {
            background: #6e0101;
        }

        .customer-button {
            background: #dc560e;
            color: white;
        }

        .customer-button:hover {
            background: #b94408;
        }

        .register-button {
            background: #fff4ec;
            color: #910202;
            border: 2px solid #dc560e;
        }

        .register-button:hover {
            background: #ffe6d5;
        }

        .portal-button i {
            margin-right: 8px;
        }

        .back-home {
            display: inline-block;
            margin-top: 20px;
            color: #910202;
            text-decoration: none;
        }

    </style>

</head>

<body>

    <div class="portal-container">

        <div class="portal-box">

            <div class="portal-logo">
                CHICK <span>GO</span>
            </div>

            <h1>Login Portal</h1>

            <p>
                Choose how you want to access Chick Go.
            </p>

            <!-- CUSTOMER LOGIN -->

            <a href="user-login.php"
               class="portal-button customer-button">

                <i class="fas fa-user"></i>

                Customer Login

            </a>

            <!-- CUSTOMER REGISTER -->

            <a href="user-register.php"
               class="portal-button register-button">

                <i class="fas fa-user-plus"></i>

                Create Customer Account

            </a>

            <!-- ADMIN LOGIN -->

            <a href="Admin/login.php"
               class="portal-button admin-button">

                <i class="fas fa-user-shield"></i>

                Admin Login

            </a>

            <!-- BACK TO HOME -->

            <a href="index.html" class="back-home">

                <i class="fas fa-arrow-left"></i>

                Back to Home

            </a>

        </div>

    </div>

</body>

</html>
