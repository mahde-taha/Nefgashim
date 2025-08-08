<?php
session_start();
require_once 'connectToDB.php';
include 'navbar.php';

// בדיקה אם המשתמש הוא מנהל
$is_admin = false;
$is_professional = false;

if (isset($_SESSION['email'])) {
    $email = $_SESSION['email'];

    // בדיקת האם הוא מנהל
    $check_admin = $conn->prepare("SELECT is_admin, is_professional FROM users WHERE email = ?");
    $check_admin->bind_param("s", $email);
    $check_admin->execute();
    $result_admin = $check_admin->get_result();

    if ($result_admin && $row = $result_admin->fetch_assoc()) {
        $is_admin = $row['is_admin'] == 1;
        $is_professional = $row['is_professional'] == 1;
    }

    $check_admin->close();
}

// קבלת פרטי איש המקצוע מה-URL
if (!isset($_GET['id'])) {
    echo "<p>איש מקצוע לא נמצא.</p>";
    exit();
}

$professional_id = intval($_GET['id']);

$stmt = $conn->prepare("SELECT * FROM professionals WHERE id = ?");
$stmt->bind_param("i", $professional_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<p>איש מקצוע לא נמצא.</p>";
    exit();
}

$professional = $result->fetch_assoc();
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
    <title>פרופיל איש מקצוע</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f2f2f2;
            padding: 30px;
            margin: 0;
        }

        .profile-container {
            max-width: 700px;
            margin: auto;
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        img.profile-image {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
            margin-bottom: 20px;
        }

        h2 {
            margin-bottom: 10px;
            color: #007bff;
        }

        .info {
            margin-bottom: 15px;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #28a745;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            margin-top: 15px;
        }

        .btn:hover {
            background-color: #218838;
        }
    </style>
</head>
<body>
<div class="profile-container">
    <img src="uploads/<?= htmlspecialchars($professional['image']) ?>" class="profile-image" alt="תמונה של <?= htmlspecialchars($professional['full_name']) ?>">
    <h2><?= htmlspecialchars($professional['full_name']) ?></h2>
    <div class="info"><strong>תחום:</strong> <?= htmlspecialchars($professional['specialization']) ?></div>
    <div class="info"><strong>אימייל:</strong> <?= htmlspecialchars($professional['email']) ?></div>
    <div class="info"><strong>טלפון:</strong> <?= htmlspecialchars($professional['phone']) ?></div>
    <div class="info"><strong>כתובת:</strong> <?= htmlspecialchars($professional['location']) ?></div>
    <div class="info"><strong>שעות זמינות:</strong> <?= nl2br(htmlspecialchars($professional['availability'])) ?></div>

    <?php if (!$is_admin && !$is_professional): ?>
        <a href="book_appointment.php?professional_id=<?= $professional['id'] ?>" class="btn">הזמן תור</a>
    <?php endif; ?>
</div>
<?php include 'footer.php'; ?>

</body>
</html>
