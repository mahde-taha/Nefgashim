<?php
session_start();
require_once 'connectToDB.php';
include 'navbar.php';

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

// טיפול בפילטרים
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$rating = isset($_GET['rating']) ? (int)$_GET['rating'] : 0;

$baseQuery = "
SELECT f.rating, f.comment, f.is_anonymous, u.full_name AS user_name, p.full_name AS pro_name, p.image
FROM feedback f
JOIN users u ON f.user_id = u.id
JOIN professionals p ON f.professional_id = p.id
WHERE 1=1
";

if ($search !== '') {
    $escaped = mysqli_real_escape_string($conn, $search);
    $baseQuery .= " AND p.full_name LIKE '%$escaped%'";
}
if ($rating > 0) {
    $baseQuery .= " AND f.rating = $rating";
}

$baseQuery .= " ORDER BY f.id DESC";
$result = mysqli_query($conn, $baseQuery);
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
    <title>כל המשובים</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background: #e9eff3;
            padding: 40px;
        }
        .container {
            max-width: 1000px;
            margin: auto;
            background: white;
            border-radius: 15px;
            padding: 35px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
        }
        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
        }
        form.filters {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        form.filters input, form.filters select {
            padding: 8px 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 15px;
        }
        .feedback-card {
            display: flex;
            align-items: center;
            gap: 20px;
            border-radius: 12px;
            padding: 20px;
            background: #fdfdfd;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            margin-bottom: 20px;
            animation: slideIn 0.4s ease-in-out;
        }
        @keyframes slideIn {
            from {opacity: 0; transform: translateY(20px);}
            to {opacity: 1; transform: translateY(0);}
        }
        .pro-img {
            width: 75px;
            height: 75px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #007bff;
        }
        .feedback-content {
            flex: 1;
            text-align: right;
        }
        .pro-name {
            font-weight: bold;
            font-size: 18px;
            color: #007bff;
        }
        .user-name {
            font-size: 14px;
            color: #666;
            margin-top: 4px;
        }
        .rating {
            font-size: 18px;
            color: gold;
            margin-top: 8px;
        }
        .comment {
            font-size: 15px;
            margin-top: 8px;
            color: #333;
            background: #f2f4f8;
            padding: 10px 14px;
            border-radius: 10px;
            line-height: 1.6;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>משובים מהמערכת</h2>

    <form class="filters" method="GET">
        <input type="text" name="search" placeholder="חפש לפי שם איש מקצוע..." value="<?= htmlspecialchars($search) ?>">
        <select name="rating">
            <option value="0">כל הדירוגים</option>
            <option value="5" <?= $rating === 5 ? 'selected' : '' ?>>⭐⭐⭐⭐⭐</option>
            <option value="4" <?= $rating === 4 ? 'selected' : '' ?>>⭐⭐⭐⭐</option>
            <option value="3" <?= $rating === 3 ? 'selected' : '' ?>>⭐⭐⭐</option>
            <option value="2" <?= $rating === 2 ? 'selected' : '' ?>>⭐⭐</option>
            <option value="1" <?= $rating === 1 ? 'selected' : '' ?>>⭐</option>
        </select>
        <button type="submit">סנן</button>
    </form>

    <?php if (mysqli_num_rows($result) > 0): ?>
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <div class="feedback-card">
                <img src="uploads/<?= htmlspecialchars($row['image']) ?>" class="pro-img" alt="תמונה">
                <div class="feedback-content">
                    <div class="pro-name"><?= htmlspecialchars($row['pro_name']) ?></div>
                    <div class="user-name"><?= $row['is_anonymous'] ? 'נשלח באופן אנונימי' : htmlspecialchars($row['user_name']) ?></div>
                    <div class="rating"><?= str_repeat('⭐', (int)$row['rating']) ?></div>
                    <div class="comment"><?= nl2br(htmlspecialchars($row['comment'])) ?></div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p style="text-align: center; color: gray;">אין משובים להצגה.</p>
    <?php endif; ?>
</div>
<?php include 'footer.php'; ?>

</body>
</html>
