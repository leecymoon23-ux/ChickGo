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
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $fullname = trim($_POST["fullname"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";


    /* VALIDATION */

    if (
        empty($fullname) ||
        empty($email) ||
        empty($username) ||
        empty($password) ||
        empty($confirmPassword)
    ) {

        $error = "Please fill in all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif (strlen($password) < 6) {

        $error = "Password must contain at least 6 characters.";

    } elseif ($password !== $confirmPassword) {

        $error = "Passwords do not match.";

    } else {

        /* CHECK EXISTING USER */

        $userExists = false;

        foreach ($users as $user) {

            if (
                strtolower($user["email"]) === strtolower($email) ||
                strtolower($user["username"]) === strtolower($username)
            ) {

                $userExists = true;
                break;
            }
        }


        if ($userExists) {

            $error = "Username or email already exists.";

        } else {

            /* CREATE USER */

            $newUser = [

                "id" => uniqid("user_"),

                "fullname" => $fullname,

                "email" => $email,

                "username" => $username,

                "password" => password_hash(
                    $password,
                    PASSWORD_DEFAULT
                ),

                "created_at" => date("Y-m-d H:i:s")

            ];


            $users[] = $newUser;


            file_put_contents(
                $dataFile,
                json_encode($users, JSON_PRETTY_PRINT)
            );


            $success =
                "Registration successful! You can now log in.";

        }

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Chick Go | User Registration</title>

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

        .register-container {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px;
        }

        .register-box {
            background: white;
            width: 100%;
            max-width: 500px;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 35px rgba(0,0,0,0.15);
        }

        .logo {
            text-align: center;
            font-size: 32px;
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
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 15px;
        }

        input:focus {
            outline: none;
            border-color: #dc560e;
        }

        .submit-btn {
            width: 100%;
            padding: 14px;
            background: #dc560e;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .submit-btn:hover {
            background: #b94408;
        }

        .error {
            background: #ffe1e1;
            color: #a00000;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }

        .success {
            background: #e1f7e1;
            color: #176b17;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }

        .links {
            text-align: center;
            margin-top: 20px;
        }

        .links a {
            color: #910202;
            text-decoration: none;
            font-weight: bold;
        }

    </style>

</head>

<body>

<div class="register-container">

    <div class="register-box">

        <div class="logo">
            CHICK <span>GO</span>
        </div>

        <h1>Create Account</h1>

        <p class="subtitle">
            Register as a Chick Go customer
        </p>


        <?php if (!empty($error)): ?>

            <div class="error">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>


        <?php if (!empty($success)): ?>

            <div class="success">
                <?= htmlspecialchars($success) ?>
            </div>

        <?php endif; ?>


        <form method="POST" action="">

            <div class="form-group">

                <label for="fullname">
                    Full Name
                </label>

                <input
                    type="text"
                    id="fullname"
                    name="fullname"
                    placeholder="Enter your full name"
                    required
                >

            </div>


            <div class="form-group">

                <label for="email">
                    Email Address
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    required
                >

            </div>


            <div class="form-group">

                <label for="username">
                    Username
                </label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Create a username"
                    required
                >

            </div>


            <div class="form-group">

                <label for="password">
                    Password
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="At least 6 characters"
                    required
                >

            </div>


            <div class="form-group">

                <label for="confirm_password">
                    Confirm Password
                </label>

                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Re-enter your password"
                    required
                >

            </div>


            <button type="submit" class="submit-btn">

                <i class="fas fa-user-plus"></i>

                Create Account

            </button>

        </form>


        <div class="links">

            Already have an account?

            <a href="user-login.php">
                Login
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