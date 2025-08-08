<?php
session_start();
require_once 'connectToDB.php';
include 'navbar.php';

$messageSent = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $message = $_POST['message'] ?? '';

    $query = "INSERT INTO contact_messages (name, email, message, created_at) VALUES (?, ?, ?, NOW())";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sss", $name, $email, $message);
    $stmt->execute();
    $stmt->close();

    $messageSent = true;
}
?>

<!DOCTYPE html>
<html lang="he">
<head>
    <meta charset="UTF-8">
    <title>צור קשר</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma;
            background: #f0f2f5;
            margin: 0;
            padding-top: 100px;
        }

        .form-container {
            max-width: 600px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            color: #007bff;
        }

        input, textarea {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 16px;
        }

        button {
            background-color: #007bff;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 6px;
            text-align: center;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<div class="form-container">
    <h2>צור קשר</h2>

    <?php if ($messageSent): ?>
        <div class="success">ההודעה נשלחה בהצלחה! ניצור איתך קשר בהקדם.</div>
    <?php endif; ?>

    <form method="post">
        <input type="text" name="name" placeholder="שם מלא" required>
        <input type="email" name="email" placeholder="אימייל ליצירת קשר" required>
        <textarea name="message" rows="5" placeholder="כתוב כאן את פנייתך..." required></textarea>
        <button type="submit">שלח</button>
    </form>
</div>

<?php include 'footer.php'; ?>
</body>
</html>
