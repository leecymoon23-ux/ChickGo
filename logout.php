<?php

require_once __DIR__ . "/bootstrap.php";
chickgo_start_session();

/* Destroy user session */
$_SESSION = [];

session_destroy();

/* Prevent cached pages from being reopened */
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

/* Go directly to Chick Go Home */
header("Location: index.html");
exit();

?>