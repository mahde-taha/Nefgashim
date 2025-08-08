<?php
session_start();
require_once 'connectToDB.php';
include 'navbar.php';

// בדיקת הרשאות
if (!isset($_SESSION['email']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    die("אין לך הרשאה לצפות בדף זה.");
}

// שליפת הודעות מהמסד לפי סינון
$query = "SELECT * FROM contact_messages " .
         (!empty($_GET['filter']) && $_GET['filter'] === 'unhandled' ? "WHERE is_handled = 0 " : "") .
         "ORDER BY created_at DESC";

$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="he">
<head>
    <meta charset="UTF-8">
    <title>טיפול בצור קשר</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma;
            background: #f9f9f9;
            margin: 0;
            padding: 80px 20px;
        }

        .container {
            max-width: 900px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            color: #007bff;
        }

        .filters {
            text-align: center;
            margin-bottom: 20px;
        }

        .filters a {
            text-decoration: none;
            color: #007bff;
            font-weight: bold;
            margin: 0 10px;
        }

        .message {
            border-bottom: 1px solid #ddd;
            padding: 15px 0;
        }

        .message:last-child {
            border-bottom: none;
        }

        .message strong {
            color: #333;
        }

        .message time {
            color: #888;
            font-size: 14px;
        }

        .no-messages {
            text-align: center;
            color: #888;
        }

        .btn-handled {
            background-color: #28a745;
            color: white;
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 10px;
        }

        .btn-handled:hover {
            background-color: #218838;
        }

        .status-done {
            color: green;
            font-weight: bold;
            margin-top: 10px;
            display: inline-block;
        }

        textarea {
            width: 100%;
            padding: 8px;
            border-radius: 5px;
            margin-top: 10px;
        }

        .btn-reply {
            background-color: #007bff;
            color: white;
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 5px;
        }

        .btn-reply:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>טיפול בפניות צור קשר</h2>

    <div class="filters">
        <a href="admin_contact.php">הצג הכל</a>
        <a href="admin_contact.php?filter=unhandled">שלא טופלו</a>
    </div>

    <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <div class="message">
                <strong>שם:</strong> <?= htmlspecialchars($row['name']) ?><br>
                <strong>אימייל:</strong> <?= htmlspecialchars($row['email']) ?><br>
                <strong>הודעה:</strong><br>
                <?= nl2br(htmlspecialchars($row['message'])) ?><br>
                <time><?= htmlspecialchars($row['created_at']) ?></time><br>

                <?php if ($row['is_handled'] == 0): ?>
                    <form method="post" action="mark_handled.php">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                        <button type="submit" class="btn-handled">טופל</button>
                    </form>
                <?php else: ?>
                    <span class="status-done">✔ טופל</span>
                <?php endif; ?>

                <!-- טופס לשליחת מייל ללקוח -->
                <form method="post" action="reply_contact.php">
                    <input type="hidden" name="email" value="<?= htmlspecialchars($row['email']) ?>">
                    <textarea name="reply_message" placeholder="הזן תשובה ללקוח..." required></textarea>
                    <button type="submit" class="btn-reply">שלח תשובה ללקוח</button>
                </form>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p class="no-messages">לא התקבלו הודעות עדיין</p>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
</body>
</html>
