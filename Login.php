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
    $email = $_POST['email'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        if (password_verify($password, $row['password'])) {
            $_SESSION['email'] = $email;
            $_SESSION['full_name'] = $row['full_name'];
            $_SESSION['is_admin'] = $row['is_admin'];
            $_SESSION['is_professional'] = $row['is_professional'];
    
            if ($row['is_admin'] == 1) {
                header("Location: admin.php");
                exit();
            }
    
            if ($row['is_professional'] == 1) {
                header("Location: dashboard_professional.php");
                exit();
            }
    
            // משתמש רגיל
            header("Location: index.php");
            exit();
        } else {
            $message = "סיסמה שגויה.";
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
    <title>התחברות</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma;
            background: #f2f2f2;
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
        .forgot-link {
            display: block;
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
        }
        .forgot-link a {
            color: #007bff;
            text-decoration: none;
        }
        .forgot-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>התחברות</h2>

    <?php if (!empty($message)) echo "<p class='message'>$message</p>"; ?>

    <form method="POST">
        <label>כתובת אימייל</label>
        <input type="email" name="email" required>

        <label>סיסמה</label>
        <input type="password" name="password" required>

        <button type="submit">התחבר</button>
    </form>

    <div class="forgot-link">
        <a href="forgot_password.php">שכחת סיסמה?</a>
    </div>
</div>
<?php include 'footer.php'; ?>

</body>
</html>
