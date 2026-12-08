<?php

require_once __DIR__ . "/../bootstrap.php";

$projectRoot = realpath(__DIR__ . "/..");

if (isset($_GET["__route"]) && is_string($_GET["__route"])) {
    $relative = ltrim(rawurldecode($_GET["__route"]), "/");
    unset($_GET["__route"], $_REQUEST["__route"]);
} else {
    $requestUri = $_SERVER["REQUEST_URI"] ?? "/";
    $path = parse_url($requestUri, PHP_URL_PATH);
    $path = is_string($path) ? rawurldecode($path) : "/";
    $relative = ltrim($path, "/");
}

if ($relative === "") {
    header("Location: /index.html");
    exit();
}

// Block traversal and sensitive/internal files
if (
    strpos($relative, "..") !== false ||
    strpos($relative, "\0") !== false ||
    preg_match('#^(data|api)/#i', $relative) ||
    in_array(strtolower($relative), [
        "bootstrap.php",
        "admin/sidebar.php",
        "admin/generate-hash.php"
    ], true)
) {
    http_response_code(403);
    echo "403 Forbidden";
    exit();
}

// Normalize /admin/... to /Admin/... on case-sensitive Linux filesystems
if (preg_match('#^admin/(.*)$#', $relative, $matches)) {
    $relative = "Admin/" . $matches[1];
}

// Only execute PHP files via this router
if (!preg_match('/\.php$/i', $relative)) {
    http_response_code(404);
    echo "404 Not Found";
    exit();
}

$targetFile = realpath($projectRoot . "/" . $relative);

if (
    $targetFile === false ||
    !is_file($targetFile) ||
    strpos($targetFile, $projectRoot . DIRECTORY_SEPARATOR) !== 0
) {
    http_response_code(404);
    echo "404 Not Found";
    exit();
}

$_SERVER["SCRIPT_FILENAME"] = $targetFile;
$_SERVER["SCRIPT_NAME"] = "/" . $relative;
$_SERVER["PHP_SELF"] = "/" . $relative;

chdir(dirname($targetFile));
require $targetFile;
