<?php
session_start();
require_once 'connectToDB.php';
include 'navbar.php';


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
    <title>חיפוש אנשי מקצוע</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background: linear-gradient(120deg, #fdfbfb, #ebedee);
            margin: 0;
            padding: 0;
        }
        
        .container {
            max-width: 800px;
            margin: 100px auto 20px;
            padding: 20px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        h1 {
            text-align: center;
        }
        form {
            margin-bottom: 30px;
            text-align: center;
        }
        input[type="text"] {
            padding: 10px;
            width: 60%;
            border-radius: 6px;
            border: 1px solid #ccc;
        }
        button {
            padding: 10px 20px;
            margin-right: 10px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        button:hover {
            background-color: #0056b3;
        }
        .result-card {
            border: 1px solid #ddd;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>

    

    <div class="container">
        <h1>חיפוש אנשי מקצוע</h1>
        <form method="GET">
            <input type="text" name="location" placeholder="הכנס מיקום (עיר / אזור)">
            <button type="submit">חפש</button>
        </form>

        <!-- כאן נכניס תוצאות חיפוש -->
        <?php
        if (isset($_GET['location']) && $_GET['location'] !== '') {
            $location = mysqli_real_escape_string($conn, $_GET['location']);
            $query = "SELECT * FROM professionals WHERE location LIKE '%$location%'";
            $result = mysqli_query($conn, $query);

            if (mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
                    echo "<div class='result-card'>";
                    echo "<h3>" . htmlspecialchars($row['full_name']) . "</h3>";
                    echo "<p>התמחות: " . htmlspecialchars($row['specialization']) . "</p>";
                    echo "<p>אזור: " . htmlspecialchars($row['location']) . "</p>";
                    echo "<p>דירוג: " . htmlspecialchars($row['rating']) . " ⭐</p>";
                    echo "<a href='appointment.php?pro_id=" . $row['id'] . "'><button>הזמן תור</button></a>";
                    echo "</div>";
                }
            } else {
                echo "<p>לא נמצאו אנשי מקצוע במיקום זה.</p>";
            }
        }
        ?>
    </div>
<?php include 'footer.php'; ?>

</body>
</html>
