<?php
session_start();
require_once 'connectToDB.php';
include 'navbar.php';

if (!isset($_SESSION['email']) || $_SESSION['is_professional'] != 1) {
    header("Location: login.php");
    exit();
}

$email = $_SESSION['email'];
$stmt = $conn->prepare("SELECT * FROM professionals WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$pro = $stmt->get_result()->fetch_assoc();

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $full_name = $_POST['full_name'];
    $phone = $_POST['phone'];
    $specialization = $_POST['specialization'];
    $location = $_POST['location'];
    $availability = $_POST['availability'];

    $update = $conn->prepare("UPDATE professionals SET full_name=?, phone=?, specialization=?, location=?, availability=? WHERE email=?");
    $update->bind_param("ssssss", $full_name, $phone, $specialization, $location, $availability, $email);
    if ($update->execute()) {
        $message = "העדכון בוצע בהצלחה";
    } else {
        $message = "שגיאה: " . $conn->error;
    }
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
    <title>עריכת פרופיל</title>
    <style>
        body { font-family: Arial; background: #f2f2f2; direction: rtl; padding: 40px; }
        .form-container { max-width: 600px; background: white; margin: auto; padding: 30px; border-radius: 10px; }
        input, textarea { width: 100%; padding: 10px; margin-top: 10px; }
        button { margin-top: 20px; padding: 10px; width: 100%; background: #28a745; color: white; border: none; }
        .message { color: green; text-align: center; }
    </style>
</head>
<body>
<div class="form-container">
    <h2>עריכת פרופיל</h2>
    <?php if (!empty($message)) echo "<p class='message'>$message</p>"; ?>
    <form method="POST">
        <label>שם מלא:</label>
        <input type="text" name="full_name" value="<?= htmlspecialchars($pro['full_name']) ?>" required>

        <label>טלפון:</label>
        <input type="text" name="phone" value="<?= htmlspecialchars($pro['phone']) ?>">

        <label>תחום התמחות:</label>
        <input type="text" name="specialization" value="<?= htmlspecialchars($pro['specialization']) ?>">

        <label>כתובת:</label>
        <input type="text" name="location" value="<?= htmlspecialchars($pro['location']) ?>">

        <label>שעות זמינות כלליות:</label>
        <textarea name="availability"><?= htmlspecialchars($pro['availability']) ?></textarea>

        <button type="submit">עדכן</button>
    </form>
</div>
<?php include 'footer.php'; ?>

</body>
</html>
