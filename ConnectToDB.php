<?php

$conn = new mysqli("localhost", "root", "", "Nefgashim");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>

