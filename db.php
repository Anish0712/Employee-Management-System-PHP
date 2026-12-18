
<?php
$servername = "localhost";
$username = "root";
$password = "";
$db_name = "sessionmodule_test";

$conn = new mysqli($servername, $username, $password, $db_name);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>
