<?php
session_start();
require_once 'connectToDB.php';
include 'navbar.php';

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

$current_email = $_SESSION['email'];

// מחיקת שיחה אם יש בקשה
if (isset($_GET['delete'])) {
    $delete_email = $_GET['delete'];

    $stmt = $conn->prepare("DELETE FROM messages 
        WHERE (sender_email = ? AND receiver_email = ?) 
           OR (sender_email = ? AND receiver_email = ?)");
    $stmt->bind_param("ssss", $current_email, $delete_email, $delete_email, $current_email);
    $stmt->execute();
    $stmt->close();

    header("Location: chat_list.php");
    exit();
}

// שליפת שיחות אחרונות
$stmt = $conn->prepare("
    SELECT 
        CASE 
            WHEN sender_email = ? THEN receiver_email
            ELSE sender_email
        END AS other_email,
        MAX(timestamp) AS last_time
    FROM messages
    WHERE sender_email = ? OR receiver_email = ?
    GROUP BY other_email
    ORDER BY last_time DESC
");
$stmt->bind_param("sss", $current_email, $current_email, $current_email);
$stmt->execute();
$result = $stmt->get_result();

$chat_users = [];
while ($row = $result->fetch_assoc()) {
    $email = $row['other_email'];
    $last_time = $row['last_time'];

    // שם המשתמש
    $name_stmt = $conn->prepare("
        SELECT full_name FROM users WHERE email = ?
        UNION
        SELECT full_name FROM professionals WHERE email = ?
    ");
    $name_stmt->bind_param("ss", $email, $email);
    $name_stmt->execute();
    $name_stmt->bind_result($full_name);
    $name_stmt->fetch();
    $name_stmt->close();

    // הודעה אחרונה
    $msg_stmt = $conn->prepare("
        SELECT message FROM messages 
        WHERE (sender_email = ? AND receiver_email = ?) 
           OR (sender_email = ? AND receiver_email = ?)
        ORDER BY timestamp DESC LIMIT 1
    ");
    $msg_stmt->bind_param("ssss", $current_email, $email, $email, $current_email);
    $msg_stmt->execute();
    $msg_stmt->bind_result($last_message);
    $msg_stmt->fetch();
    $msg_stmt->close();

    $chat_users[] = [
        'email' => $email,
        'name' => $full_name ?: $email,
        'last_time' => $last_time,
        'last_message' => $last_message
    ];
}
?>

<!DOCTYPE html>
<html lang="he">
<head>
    <meta charset="UTF-8">
    <title>רשימת שיחות</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f0f2f5;
            direction: rtl;
            padding-top: 80px;
        }

        .chat-list-container {
            width: 60%;
            margin: auto;
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 0 8px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 20px;
        }

        .chat-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .chat-content {
            flex: 1;
            text-align: right;
        }

        .chat-link {
            text-decoration: none;
            color: inherit;
            display: block;
            padding: 10px;
        }

        .chat-link:hover {
            background-color: #f5f5f5;
        }

        .name {
            font-weight: bold;
            font-size: 16px;
            color: #2c7a7b;
        }

        .email {
            font-size: 13px;
            color: gray;
        }

        .preview {
            font-size: 14px;
            color: #444;
            margin-top: 5px;
        }

        .timestamp {
            font-size: 12px;
            color: #999;
            text-align: left;
        }

        .delete-btn {
            background: #ff4d4d;
            color: white;
            border: none;
            padding: 6px 10px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
        }

        .delete-btn:hover {
            background: #e60000;
        }
    </style>
</head>
<body>

<div class="chat-list-container">
    <h2>שיחות נכנסות</h2>

    <?php if (count($chat_users) > 0): ?>
        <?php foreach ($chat_users as $user): ?>
            <div class="chat-item">
                <a class="chat-link" href="chat.php?with=<?= urlencode($user['email']) ?>">
                    <div class="chat-content">
                        <div class="name"><?= htmlspecialchars($user['name']) ?></div>
                        <div class="email"><?= htmlspecialchars($user['email']) ?></div>
                        <div class="preview"><?= htmlspecialchars(mb_strimwidth($user['last_message'], 0, 80, '...')) ?></div>
                        <div class="timestamp"><?= date("H:i d/m/Y", strtotime($user['last_time'])) ?></div>
                    </div>
                </a>
                <form method="get" onsubmit="return confirm('האם אתה בטוח שברצונך למחוק את השיחה?');">
                    <input type="hidden" name="delete" value="<?= htmlspecialchars($user['email']) ?>">
                    <button type="submit" class="delete-btn">מחק</button>
                </form>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p style="text-align:center;">אין שיחות להצגה.</p>
    <?php endif; ?>
</div>
<?php include 'footer.php'; ?>

</body>
</html>
