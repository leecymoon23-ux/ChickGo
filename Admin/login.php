<?php
require_once __DIR__ . "/../bootstrap.php";
chickgo_start_session();

// Redirect if admin is already logged in
if (isset($_SESSION["admin_logged_in"]) && $_SESSION["admin_logged_in"] === true) {
    header("Location: dashboard.php");
    exit();
}

// Admin credentials
$admin_username = "admin";
$admin_password = "ChickGo@2026!";

// Generate a valid password hash
$admin_password_hash = password_hash($admin_password, PASSWORD_DEFAULT);

$error = "";
$username_value = "";

// Password validation
function validatePassword($password) {
    $errors = [];

    if (strlen($password) < 12) {
        $errors[] = "At least 12 characters";
    }

    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "At least one uppercase letter";
    }

    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "At least one lowercase letter";
    }

    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "At least one number";
    }

    if (!preg_match('/[^a-zA-Z0-9]/', $password)) {
        $errors[] = "At least one special character";
    }

    return $errors;
}

// Handle login
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $username_value = $username;

    $password_errors = validatePassword($password);

    if (!empty($password_errors)) {

        $error = "Your password does not meet the security requirements.";

    } elseif (
        $username === $admin_username &&
        password_verify($password, $admin_password_hash)
    ) {

        session_regenerate_id(true);

        $_SESSION["admin_logged_in"] = true;
        $_SESSION["admin_username"] = $username;

        header("Location: dashboard.php");
        exit();

    } else {

        $error = "Invalid username or password. Please try again.";

    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login | Chick Go</title>

    <link rel="stylesheet" href="../chick go.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #fff8f0;
            font-family: Arial, sans-serif;
        }

        .login-container {
            width: 90%;
            max-width: 420px;
            padding: 40px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.12);
        }

        .login-container h2 {
            text-align: center;
            color: #910202;
            margin-bottom: 10px;
        }

        .login-description {
            text-align: center;
            color: #777;
            margin-bottom: 30px;
        }

        .input-group {
            margin-bottom: 20px;
        }

        .input-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }

        .input-group input {
            width: 100%;
            padding: 13px;
            border: 1px solid #ddd;
            border-radius: 7px;
            font-size: 15px;
        }

        .input-group input:focus {
            outline: none;
            border-color: #910202;
        }

        .login-button {
            width: 100%;
            padding: 14px;
            background: #910202;
            color: white;
            border: none;
            border-radius: 7px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .login-button:hover {
            background: #dc560e;
        }

        .error-message {
            background: #ffe5e5;
            color: #b00020;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 20px;
            text-align: center;
        }

        .back-home {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #910202;
            text-decoration: none;
        }

        .back-home:hover {
            color: #dc560e;
        }
    </style>
</head>

<body>

    <div class="login-container">

        <h2><i class="fas fa-user-shield"></i> Admin Login</h2>

        <p class="login-description">
            Welcome to Chick Go Administration
        </p>

        <?php if (!empty($error)): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <div class="input-group">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Enter admin username"
                    value="<?= htmlspecialchars($username_value) ?>"
                    required
                >
            </div>

            <div class="input-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter admin password"
                    required
                >
            </div>

            <button type="submit" class="login-button">
                <i class="fas fa-sign-in-alt"></i> Login
            </button>

        </form>

        <a href="../index.html" class="back-home">
            <i class="fas fa-arrow-left"></i> Back to Home
        </a>

    </div>

</body>
</html>
