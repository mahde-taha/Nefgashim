<?php
session_start();
require_once 'connectToDB.php';
include 'navbar.php';

if (!isset($_SESSION['email']) || !$_SESSION['is_admin']) {
    header("Location: login.php");
    exit();
}

// מחיקת מאמר
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $article_id = $_POST['article_id'];
    $stmt = $conn->prepare("DELETE FROM articles WHERE id = ?");
    $stmt->bind_param("i", $article_id);
    $stmt->execute();
    $stmt->close();
}

$result = $conn->query("SELECT * FROM articles ORDER BY published_at DESC");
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
    <title>ניהול מאמרים</title>
    <style>
        body {
            font-family: 'Segoe UI';
            background: #f2f2f2;
            padding: 40px;
        }

        .container {
            max-width: 1000px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            margin-bottom: 30px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ccc;
            text-align: right;
        }

        th {
            background-color: #007bff;
            color: white;
        }

        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }

        .edit-btn {
            background-color: #ffc107;
            color: black;
        }

        .delete-btn {
            background-color: #dc3545;
            color: white;
        }

        .btn:hover {
            opacity: 0.9;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>ניהול מאמרים</h2>

    <?php if ($result->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>כותרת</th>
                    <th>מחבר</th>
                    <th>תאריך פרסום</th>
                    <th>פעולות</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['title']) ?></td>
                    <td><?= htmlspecialchars($row['author']) ?></td>
                    <td><?= htmlspecialchars($row['published_at']) ?></td>
                    <td>
                        <a href="edit_article.php?id=<?= $row['id'] ?>" class="btn edit-btn">עריכה</a>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="article_id" value="<?= $row['id'] ?>">
                            <button type="submit" name="delete" class="btn delete-btn" onclick="return confirm('האם אתה בטוח שברצונך למחוק את המאמר?');">מחיקה</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>אין מאמרים להצגה כרגע.</p>
    <?php endif; ?>
</div>
<?php include 'footer.php'; ?>

</body>
</html>
