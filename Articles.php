<?php
require_once 'connectToDB.php';
include 'navbar.php';

$sql = "SELECT * FROM articles ORDER BY published_at DESC";
$result = mysqli_query($conn, $sql);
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
    <title>מאמרים</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma;
            background-color: #f2f2f2;
            margin: 0;
            padding: 40px;
        }

        .container {
            max-width: 900px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 0 8px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            margin-bottom: 30px;
        }

        .article {
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid #ccc;
        }

        .article h3 {
            color: #007bff;
        }

        .meta {
            font-size: 14px;
            color: #777;
            margin-bottom: 10px;
        }

        .content {
            font-size: 16px;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>מאמרים</h2>

    <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <div class="article">
            <h3><?= htmlspecialchars($row['title']) ?></h3>
            <div class="meta">
                <?php
                    $datetime = new DateTime($row['published_at']);
                    $formatted = $datetime->format('H:i | Y-m-d');
                    echo "נכתב על ידי " . htmlspecialchars($row['author']) . " | פורסם ב־$formatted";
                ?>
            </div>
            <div class="content">
                <?= nl2br(htmlspecialchars($row['content'])) ?>
            </div>
        </div>
    <?php endwhile; ?>
</div>
<?php include 'footer.php'; ?>

</body>
</html>
