<?php
session_start();
require_once 'connectToDB.php';

// רק אם המשתמש הוא אדמין או שיש לו הרשאה
if (!isset($_SESSION['email']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: login.php");
    exit();
}

// בדיקת ID
if (!isset($_GET['id'])) {
    $_SESSION['message'] = "לא נבחר איש מקצוע למחיקה.";
    header("Location: professionals.php");
    exit();
}

$professional_id = intval($_GET['id']);

// מחיקת זמינות
$delAvailability = $conn->prepare("DELETE FROM professional_availability WHERE professional_id = ?");
$delAvailability->bind_param("i", $professional_id);
$delAvailability->execute();
$delAvailability->close();

// מחיקת איש מקצוע
$delPro = $conn->prepare("DELETE FROM professionals WHERE id = ?");
$delPro->bind_param("i", $professional_id);
$delPro->execute();
$delPro->close();

$_SESSION['message'] = "איש מקצוע וכל זמינותו נמחקו בהצלחה.";
header("Location: professionals.php");
exit();
?>
