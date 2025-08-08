<?php
require_once 'connectToDB.php';
include 'navbar.php';

$message = "";
$showForm = false;

if (isset($_GET['token'])) {
    $token = $_GET['token'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE reset_token = ? AND token_expiry >= NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $user_id = $user['id'];
        $showForm = true;

        // טיפול בטופס שינוי הסיסמה
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_password'])) {
            $new_password = password_hash($_POST['new_password'], PASSWORD_BCRYPT);

            $update = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, token_expiry = NULL WHERE id = ?");
            $update->bind_param("si", $new_password, $user_id);
            if ($update->execute()) {
                $message = "✅ הסיסמה עודכנה בהצלחה! כעת תוכל להתחבר עם הסיסמה החדשה.";
                $showForm = false;

                // שליחת מייל
                // שליחת מייל
$subject = "🔐 הסיסמה שלך עודכנה בהצלחה";
$logo_url = "https://i.ibb.co/XfstQBm8/db1cbdb923454254ba37a7cc5396668c-free.png";

$body = "
<html>
  <body style='font-family:Arial, sans-serif; direction:rtl; background:#f2f2f2; padding:20px;'>
    <div style='max-width:600px; margin:auto; background:white; border-radius:12px; box-shadow:0 0 10px rgba(0,0,0,0.1); overflow:hidden;'>
      <div style='text-align:center; background:#007bff; padding:20px;'>
        <img src='$logo_url' alt='לוגו נפגשים' style='max-height:100px; border-radius:8px;'>
      </div>
      <div style='padding:30px;'>
        <h2 style='color:#28a745;'>שלום {$user['full_name']},</h2>
        <p style='font-size:16px; color:#555;'>הסיסמה שלך עודכנה בהצלחה במערכת <strong>נפגשים</strong>.</p>
        <p style='font-size:16px; color:#555;'>תוכל כעת להתחבר עם הסיסמה החדשה דרך הקישור הבא:</p>
        <div style='margin:30px 0; text-align:center;'>
          <a href='http://localhost/Nefgashim11/login.php' style='display:inline-block; padding:12px 25px; background:#007bff; color:white; text-decoration:none; border-radius:6px; font-size:16px;'>התחברות</a>
        </div>
        <p style='font-size:14px; color:#999;'>אם לא ביקשת את האיפוס הזה, מומלץ לשנות את הסיסמה ולפנות אלינו.</p>
      </div>
      <div style='text-align:center; background:#f1f1f1; padding:15px; color:#777; font-size:13px;'>
        © כל הזכויות שמורות - נפגשים
      </div>
    </div>
  </body>
</html>";


                $headers  = "MIME-Version: 1.0\r\n";
                $headers .= "Content-type:text/html;charset=UTF-8\r\n";
                $headers .= "From: no-reply@nefgashim.com\r\n";
                mail($user['email'], $subject, $body, $headers);
            } else {
                $message = "שגיאה בעדכון הסיסמה.";
            }
        }
    } else {
        $message = "❌ הקישור פג תוקף או לא תקין.";
    }
} else {
    $message = "❌ קישור שגוי.";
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
    <title>איפוס סיסמה</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma;
            background: #f9f9f9;
            margin: 0;
            padding-top: 100px;
        }
        .container {
            max-width: 450px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 0 10px rgba(0,0,0,0.15);
        }
        h2 {
            text-align: center;
            color: #007bff;
        }
        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }
        input {
            width: 100%;
            padding: 10px;
            margin-top: 6px;
            border-radius: 6px;
            border: 1px solid #ccc;
        }
        button {
            width: 100%;
            background: #28a745;
            color: white;
            padding: 12px;
            margin-top: 25px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        button:hover {
            background: #218838;
        }
        .message {
            margin-top: 20px;
            text-align: center;
            font-weight: bold;
            color: #333;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>איפוס סיסמה</h2>

    <?php if (!empty($message)) echo "<div class='message'>$message</div>"; ?>

    <?php if ($showForm): ?>
        <form method="POST">
            <label>סיסמה חדשה</label>
            <input type="password" name="new_password" required>
            <button type="submit">עדכן סיסמה</button>
        </form>
    <?php endif; ?>

    <a class="back-link" href="login.php">🔙 חזרה לדף התחברות</a>

</div>
<?php include 'footer.php'; ?>

</body>
</html>
