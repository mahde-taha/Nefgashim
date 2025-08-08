<?php
require_once 'connectToDB.php';
include 'navbar.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];

    // בדיקה אם המשתמש קיים
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $message = "לא נמצא משתמש עם כתובת אימייל זו.";
    } else {
        $token = bin2hex(random_bytes(32));
        $expiry = date("Y-m-d") . ' 23:59:59';

        $update = $conn->prepare("UPDATE users SET reset_token = ?, token_expiry = ? WHERE email = ?");
        $update->bind_param("sss", $token, $expiry, $email);
        $update->execute();

        $reset_link = "http://localhost/Nefgashim11/reset_password.php?token=" . $token;

        $subject = "שחזור סיסמה - נפגשים";
        $body = "
        <html>
        <body style='font-family:Arial; direction:rtl;'>
            <h2>שחזור סיסמה</h2>
            <p>שלום,</p>
            <p>לביצוע איפוס סיסמה לחץ על הקישור הבא:</p>
            <p><a href='$reset_link'>$reset_link</a></p>
            <p>הקישור בתוקף לשעה בלבד.</p>
        </body>
        </html>
        ";

        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8\r\n";
        $headers .= "From: no-reply@nefgashim.com\r\n";

        mail($email, $subject, $body, $headers);

        $message = "קישור לאיפוס הסיסמה נשלח לכתובת האימייל שלך.";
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
    <title>שחזור סיסמה</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f8f9fa;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .box {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 0 12px rgba(0,0,0,0.1);
            width: 400px;
        }
        input {
            width: 100%;
            padding: 10px;
            margin-top: 10px;
            border-radius: 6px;
            border: 1px solid #ccc;
        }
        button {
            width: 100%;
            margin-top: 20px;
            background: #007bff;
            color: white;
            padding: 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        button:hover {
            background: #0056b3;
        }
        .message {
            color: green;
            text-align: center;
            margin-top: 15px;
        }
    </style>
</head>
<body>
<div class="box">
    <h2>שחזור סיסמה</h2>

    <?php if (!empty($message)) echo "<p class='message'>$message</p>"; ?>

    <form method="POST">
        <label>הזן את כתובת האימייל שלך:</label>
        <input type="email" name="email" required>
        <button type="submit">שלח קישור</button>
    </form>
</div>
<?php include 'footer.php'; ?>

</body>
</html>
