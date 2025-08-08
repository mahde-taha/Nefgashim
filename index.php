<?php
session_start();

require_once 'connectToDB.php';
include 'navbar.php';

$userName = null;

if (isset($_SESSION['email'])) {
    $email = $_SESSION['email'];
    $query = "SELECT full_name FROM users WHERE email = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($full_name);
    $stmt->fetch();
    $userName = $full_name;
    $stmt->close();
}

// תהליך יציאה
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




    <meta charset="UTF-8">
    <title>נפגשים - עמוד הבית</title>
    <link href="https://fonts.googleapis.com/css2?family=Heebo:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            padding: 0;
            background-image: url('assets/test3.png');
            background-size: cover;
            background-repeat: no-repeat;
            background-position: center;
            min-height: 250vh;
            font-family: 'Heebo', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        
       .container {
    background: rgba(255, 255, 255, 0.50); /* לבן שקוף */
    padding: 40px;
    border-radius: 16px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
    max-width: 700px;
    width: 90%;
    margin: 100px auto;
    animation: fadeIn 0.6s ease;
}


        @keyframes slideDown {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        h1 {
            color: #0d6efd;
            margin-bottom: 20px;
            text-align: center;
        }

        p {
            font-size: 18px;
            line-height: 1.6;
            color: #333;
        }

        .logout-btn {
            position: fixed;
            top: 10px;
            right: 10px;
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-family: 'Heebo', sans-serif;
        }

        .logout-btn:hover {
            background-color: #c82333;
        }
    </style>
</head>
<body>
 

    <div class="container">
        <h1>"ברוכים הבאים ל־נפגשים"</h1>

        <?php if ($userName): ?>
            <p>שלום <?= htmlspecialchars($userName) ?>! שמחים לראות אותך שוב.</p>
        <?php else: ?>
            <p>ברוכים הבאים לאתר להזמנת תורים ותמיכה נפשית. הירשמו כדי להתחיל.</p>
        <?php endif; ?>

        <p>האתר מאפשר לכם לאתר אנשי מקצוע לפי מיקום, להזמין תורים, לקרוא מאמרים, ולשתף חוות דעת.</p>
    </div>
    <?php include 'footer.php'; ?>

</body>
</html>
