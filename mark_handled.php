<?php
session_start();
require_once 'connectToDB.php';

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    die("אין הרשאה.");
}

if (isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $query = "UPDATE contact_messages SET is_handled = 1 WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
}

header("Location: admin_contact.php");
exit();
