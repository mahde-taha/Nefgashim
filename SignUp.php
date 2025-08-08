<?php
session_start();

require_once 'connectToDB.php';
require_once 'Users.php';
include 'navbar.php';

if (isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id   = $_POST['user_id'];       
    $email     = $_POST['email'];
    $password  = $_POST['password'];
    $full_name = $_POST['full_name'];
    $age       = $_POST['age'];
    $location  = $_POST['location'];

    // אימות בסיסי
    if (!is_numeric($user_id) || strlen($user_id) < 6) {
        $message = "תעודת הזהות לא תקינה.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "כתובת אימייל לא חוקית.";
    } elseif (strlen($password) < 5) {
        $message = "הסיסמה חייבת להכיל לפחות 5 תווים.";
    } else {
        $user = new Users($user_id, $email, $password, $full_name, $age, $location);

        if ($user->isUserExist($conn)) {
            $message = "משתמש עם כתובת אימייל או תעודת זהות זו כבר קיים.";
        } elseif ($user->addUser($conn)) {
            $to = $email;
$subject = "ברוך הבא למערכת נפגשים!";
$logo_url = "https://i.ibb.co/XfstQBm8/db1cbdb923454254ba37a7cc5396668c-free.png"; // ← כתובת URL ללוגו שלך

$body = "
<html>
  <body style='font-family:Arial, sans-serif; background:#f9f9f9; padding:20px; direction:rtl;'>
    <div style='max-width:600px; margin:auto; background:white; border-radius:12px; box-shadow:0 0 10px rgba(0,0,0,0.1); overflow:hidden;'>
      <div style='text-align:center; background:#007bff; padding:20px;'>
        <img src='$logo_url' alt='לוגו נפגשים' style='max-height:80px;'>
      </div>
      <div style='padding:30px;'>
        <h2 style='color:#333;'>שלום $full_name,</h2>
        <p style='font-size:16px; color:#555;'>תודה שנרשמת למערכת <strong>נפגשים</strong> – המקום להזמין תור לטיפול נפשי בקלות.</p>
        <p style='font-size:16px; color:#555;'>מעתה תוכל להיכנס לחשבונך, לבחור איש מקצוע, ולקבוע תור בלחיצת כפתור.</p>
        <div style='margin:30px 0; text-align:center;'>
          <a href='http://localhost/Nefgashim11/login.php' style='display:inline-block; padding:12px 25px; background:#007bff; color:white; text-decoration:none; border-radius:6px; font-size:16px;'>התחברות</a>
        </div>
        <p style='font-size:14px; color:#999;'>אם לא אתה נרשמת, ניתן להתעלם מהודעה זו.</p>
      </div>
      <div style='text-align:center; background:#f1f1f1; padding:15px; color:#777; font-size:13px;'>
        © כל הזכויות שמורות - נפגשים
      </div>
    </div>
  </body>
</html>
";

$headers = "MIME-Version: 1.0\r\n";
$headers .= "Content-type:text/html;charset=UTF-8\r\n";
$headers .= "From: Nefgashim Team <no-reply@nefgashim.com>\r\n";

mail($to, $subject, $body, $headers);


   
            header("Location: login.php");
            exit();
        } else {
            $message = "אירעה שגיאה בהרשמה.";
        }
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
    <title>הרשמה למערכת</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma;
            background: linear-gradient(120deg, #fdfbfb, #ebedee);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            width: 400px;
        }
        h2 {
            text-align: center;
        }
        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }
        input {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border-radius: 6px;
            border: 1px solid #ccc;
        }
        button {
            width: 100%;
            background: #007bff;
            color: white;
            padding: 12px;
            margin-top: 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        button:hover {
            background: #0056b3;
        }
        .message {
            color: red;
            margin-top: 15px;
            text-align: center;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>הרשמה</h2>

    <?php if (!empty($message)) echo "<p class='message'>$message</p>"; ?>

    <form method="POST">
        <label>תעודת זהות</label>
        <input type="text" name="user_id" required>

        <label>שם מלא</label>
        <input type="text" name="full_name" required>

        <label>כתובת אימייל</label>
        <input type="email" name="email" required>

        <label>סיסמה</label>
        <input type="password" name="password" required>

        <label>גיל</label>
        <input type="number" name="age" min="0">

        <label>עיר/יישוב</label>
        <input type="text" name="location" required>

        <button type="submit">הירשם</button>
    </form>
</div>
<?php include 'footer.php'; ?>

</body>
</html>
