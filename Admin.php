<?php
session_start();

require_once 'connectToDB.php';
include 'navbar.php';

// בדיקת הרשאת מנהל
if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

$email = $_SESSION['email'];
$query = "SELECT full_name FROM users WHERE email = ? AND is_admin = 1";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->bind_result($adminName);
$stmt->fetch();
$stmt->close();

if (!$adminName) {
    die("אין לך הרשאה לצפות בדף זה.");
}

// התנתקות
if (isset($_POST['logout'])) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="he">
<head>
<script type="text/javascript">
  function googleTranslateElementInit() {
    new google.translate.TranslateElement({
      pageLanguage: 'he',
      includedLanguages: 'he,en,ru,ar',
      layout: google.translate.TranslateElement.InlineLayout.SIMPLE
    }, 'google_translate_element');
  }
</script>
<script type="text/javascript"
        src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit">
</script>

    <meta charset="UTF-8">
    <title>ממשק מנהל</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma;
            background: #f4f4f4;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 800px;
            margin: 40px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .logout-btn {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 6px;
            cursor: pointer;
        }

        .logout-btn:hover {
            background-color: #c82333;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>שלום <?= htmlspecialchars($adminName) ?>, ברוך הבא לממשק הניהול!</h2>
    <p>כאן תוכל לנהל מאמרים, לצפות בנתונים, ולעדכן את המערכת לפי הצורך.</p>
</div>
<?php include 'footer.php'; ?>

</body>
</html>
