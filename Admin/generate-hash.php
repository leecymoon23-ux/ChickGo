
<?php

$password = "ChickGo@2026!";

$hash = password_hash($password, PASSWORD_DEFAULT);

echo "<h2>New Admin Password Hash</h2>";
echo "<textarea rows='4' cols='80'>";
echo htmlspecialchars($hash);
echo "</textarea>";

?>
