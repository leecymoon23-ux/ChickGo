<?php
require_once __DIR__ . "/bootstrap.php";
chickgo_start_session();

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

$isUser = isset($_SESSION["user_logged_in"]) && $_SESSION["user_logged_in"] === true;
$isAdmin = isset($_SESSION["admin_logged_in"]) && $_SESSION["admin_logged_in"] === true;

echo json_encode([
    "logged_in" => ($isUser || $isAdmin),
    "role" => $isAdmin ? "admin" : ($isUser ? "user" : null),
    "user_name" => $isUser
        ? (string)($_SESSION["user_name"] ?? $_SESSION["user_username"] ?? "")
        : ($isAdmin ? (string)($_SESSION["admin_username"] ?? "Admin") : "")
], JSON_UNESCAPED_UNICODE);
exit();
