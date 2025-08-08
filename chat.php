<?php
session_start();
require_once 'connectToDB.php';
include 'navbar.php';

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

$user_email = $_SESSION['email'];
$other_email = $_GET['with'] ?? '';

if (!$other_email) {
    echo "לא נבחר משתמש לשיחה.";
    exit();
}

// נביא את השם של הצד השני (מטפל או מטופל)
$stmt = $conn->prepare("SELECT full_name FROM users WHERE email = ? 
                        UNION 
                        SELECT full_name FROM professionals WHERE email = ?");
$stmt->bind_param("ss", $other_email, $other_email);
$stmt->execute();
$stmt->bind_result($other_name);
$stmt->fetch();
$stmt->close();

if (!$other_name) {
    $other_name = $other_email;
}

// שליחת הודעה
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['message'])) {
    $message = trim($_POST['message']);
    if (!empty($message)) {
        $stmt = $conn->prepare("INSERT INTO messages (sender_email, receiver_email, message) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $user_email, $other_email, $message);
        $stmt->execute();
        $stmt->close();
        header("Location: chat.php?with=" . urlencode($other_email));
        exit();
    }
}

// שליפת ההודעות ביניהם
$stmt = $conn->prepare("SELECT * FROM messages 
    WHERE (sender_email = ? AND receiver_email = ?) 
    OR (sender_email = ? AND receiver_email = ?)
    ORDER BY timestamp ASC");
$stmt->bind_param("ssss", $user_email, $other_email, $other_email, $user_email);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="he">
<head>
    <meta charset="UTF-8">
    <title>צ'אט</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            direction: rtl;
            background-color: #f0f2f5;
            margin: 0;
            padding-top: 80px;
        }

        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 20px;
        }

        .chat-container {
            width: 60%;
            max-width: 800px;
            margin: auto;
            background-color: #fff;
            border-radius: 12px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .chat-box {
            padding: 20px;
            height: 400px;
            overflow-y: auto;
            border-bottom: 1px solid #ddd;
            display: flex;
            flex-direction: column;
        }

        .message {
            margin: 10px 0;
            padding: 10px 15px;
            border-radius: 18px;
            max-width: 70%;
            line-height: 1.4;
            font-size: 14px;
        }

        .sent {
            background-color: #dcf8c6;
            align-self: flex-end;
            text-align: right;
        }

        .received {
            background-color: #e4e6eb;
            align-self: flex-start;
            text-align: left;
        }

        .timestamp {
            font-size: 10px;
            color: gray;
            margin-top: 5px;
        }

        .chat-form {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background-color: #fafafa;
        }

        textarea {
            flex-grow: 1;
            resize: none;
            border: 1px solid #ccc;
            border-radius: 20px;
            padding: 10px 15px;
            font-size: 14px;
            height: 50px;
            margin-left: 10px;
            outline: none;
        }

        button {
            background-color: #2c7a7b;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 20px;
            font-size: 14px;
            cursor: pointer;
        }

        button:hover {
            background-color: #225e5e;
        }
    </style>
</head>
<body>

<h2>שיחה עם <?= htmlspecialchars($other_name) ?></h2>

<div class="chat-container">
    <div class="chat-box">
        <?php while ($row = $result->fetch_assoc()): ?>
            <div class="message <?= $row['sender_email'] == $user_email ? 'sent' : 'received' ?>">
                <strong><?= $row['sender_email'] == $user_email ? 'אני' : htmlspecialchars($other_name) ?>:</strong><br>
                <?= nl2br(htmlspecialchars($row['message'])) ?>
                <div class="timestamp"><?= $row['timestamp'] ?></div>
            </div>
        <?php endwhile; ?>
    </div>

    <form method="post" class="chat-form">
        <textarea name="message" required placeholder="כתוב הודעה..."></textarea>
        <button type="submit">שלח</button>
    </form>
</div>
<?php include 'footer.php'; ?>

</body>
</html>
