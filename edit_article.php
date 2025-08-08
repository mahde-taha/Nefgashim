<?php
session_start();
require_once 'connectToDB.php';

if (!isset($_SESSION['email']) || !$_SESSION['is_admin']) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: manage_articles.php");
    exit();
}

$article_id = $_GET['id'];
$message = "";

// שליפת המאמר
$stmt = $conn->prepare("SELECT * FROM articles WHERE id = ?");
$stmt->bind_param("i", $article_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    $message = "מאמר לא נמצא.";
} else {
    $article = $result->fetch_assoc();
}

// עדכון המאמר
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $content = $_POST['content'];
    $author = $_POST['author'];
    $published_at = $_POST['published_at'];

    $update = $conn->prepare("UPDATE articles SET title=?, content=?, author=?, published_at=? WHERE id=?");
    $update->bind_param("ssssi", $title, $content, $author, $published_at, $article_id);

    if ($update->execute()) {
        $message = "המאמר עודכן בהצלחה!";
        // רענון נתונים מוצגים
        $article['title'] = $title;
        $article['content'] = $content;
        $article['author'] = $author;
        $article['published_at'] = $published_at;
    } else {
        $message = "אירעה שגיאה בעדכון.";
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
    <title>עריכת מאמר</title>
    <style>
        body {
            font-family: 'Segoe UI';
            background: #f2f2f2;
            padding: 40px;
        }

        .container {
            max-width: 700px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            margin-bottom: 20px;
        }

        label {
            font-weight: bold;
            display: block;
            margin-top: 15px;
        }

        input, textarea {
            width: 100%;
            padding: 10px;
            border-radius: 6px;
            border: 1px solid #ccc;
            margin-top: 5px;
        }

        textarea {
            resize: vertical;
            height: 150px;
        }

        button {
            background-color: #007bff;
            color: white;
            padding: 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            margin-top: 20px;
            width: 100%;
        }

        .message {
            color: green;
            text-align: center;
            margin-top: 10px;
        }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container">
    <h2>עריכת מאמר</h2>

    <?php if (!empty($message)) echo "<p class='message'>$message</p>"; ?>

    <?php if (isset($article)): ?>
    <form method="POST">
        <label>כותרת</label>
        <input type="text" name="title" value="<?= htmlspecialchars($article['title']) ?>" required>

        <label>תוכן</label>
        <textarea name="content" required><?= htmlspecialchars($article['content']) ?></textarea>

        <label>מחבר</label>
        <input type="text" name="author" value="<?= htmlspecialchars($article['author']) ?>" required>

        <label>תאריך פרסום</label>
        <input type="datetime-local" name="published_at" value="<?= date('Y-m-d\TH:i', strtotime($article['published_at'])) ?>" required>

        <button type="submit">שמור שינויים</button>
    </form>
    <?php endif; ?>
</div>
<?php include 'footer.php'; ?>

</body>
</html>
