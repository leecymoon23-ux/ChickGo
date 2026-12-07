<?php

require_once __DIR__ . "/bootstrap.php";
chickgo_start_session();

$dataFile = chickgo_data_path("users.json");

if (!file_exists($dataFile)) {
    file_put_contents($dataFile, "[]");
}

$users = json_decode(file_get_contents($dataFile), true);

if (!is_array($users)) {
    $users = [];
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");

    $password = $_POST["password"] ?? "";

    $foundUser = null;


    foreach ($users as $user) {

        if (
            strtolower($user["username"]) === strtolower($username)
        ) {

            $foundUser = $user;

            break;
        }
    }


    if (
        $foundUser &&
        password_verify(
            $password,
            $foundUser["password"]
        )
    ) {

        $_SESSION["user_logged_in"] = true;

        $_SESSION["user_id"] = $foundUser["id"];

        $_SESSION["user_name"] = $foundUser["fullname"];

        $_SESSION["user_username"] = $foundUser["username"];

        $_SESSION["user_email"] = $foundUser["email"];


        header("Location: user-dashboard.php");

        exit;

    } else {

        $error = "Invalid username or password.";

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Chick Go | User Login</title>

    <link rel="stylesheet" href="chick go.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background: #fff8ef;
        }

        .login-container {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px;
        }

        .login-box {
            background: white;
            width: 100%;
            max-width: 450px;
            padding: 45px;
            border-radius: 20px;
            box-shadow: 0 10px 35px rgba(0,0,0,0.15);
        }

        .logo {
            text-align: center;
            font-size: 34px;
            font-weight: bold;
            color: #910202;
            margin-bottom: 10px;
        }

        .logo span {
            color: #dc560e;
        }

        h1 {
            text-align: center;
            margin-bottom: 8px;
        }

        .subtitle {
            text-align: center;
            color: #777;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 14px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }

        .login-btn {
            width: 100%;
            padding: 14px;
            border: none;
            background: #910202;
            color: white;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .login-btn:hover {
            background: #6e0101;
        }

        .error {
            background: #ffe1e1;
            color: #a00000;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }

        .links {
            text-align: center;
            margin-top: 22px;
        }

        .links a {
            color: #910202;
            text-decoration: none;
            font-weight: bold;
        }

    </style>

</head>

<body>

<div class="login-container">

    <div class="login-box">

        <div class="logo">
            CHICK <span>GO</span>
        </div>

        <h1>User Login</h1>

        <p class="subtitle">
            Login to your Chick Go account
        </p>


        <?php if (!empty($error)): ?>

            <div class="error">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>


        <form method="POST">

            <div class="form-group">

                <label>
                    Username
                </label>

                <input
                    type="text"
                    name="username"
                    placeholder="Enter your username"
                    required
                >

            </div>


            <div class="form-group">

                <label>
                    Password
                </label>

                <input
                    type="password"
                    name="password"
                    placeholder="Enter your password"
                    required
                >

            </div>


            <button type="submit" class="login-btn">

                <i class="fas fa-right-to-bracket"></i>

                Login

            </button>

        </form>


        <div class="links">

            Don't have an account?

            <a href="user-register.php">
                Register
            </a>

            <br><br>

            <a href="register.php">
                Back to Login Portal
            </a>

        </div>

    </div>

</div>

</body>

</html>