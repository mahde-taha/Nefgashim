<?php
session_start();
require_once 'connectToDB.php';
include 'navbar.php';

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

$email = mysqli_real_escape_string($conn, $_SESSION['email']);
$userQuery = "SELECT id FROM users WHERE email = '$email'";
$userResult = mysqli_query($conn, $userQuery);
$user = mysqli_fetch_assoc($userResult);
$user_id = $user['id'];

$professionalsQuery = "SELECT id, full_name, image FROM professionals";
$professionalsResult = mysqli_query($conn, $professionalsQuery);

$selectedProId = isset($_GET['pro_id']) ? (int)$_GET['pro_id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $professional_id = (int) $_POST['professional_id'];
    $rating = (int) $_POST['rating'];
    $comment = mysqli_real_escape_string($conn, $_POST['comment']);
    $is_anonymous = isset($_POST['is_anonymous']) ? 1 : 0;

    $insert = "INSERT INTO feedback (user_id, professional_id, rating, comment, is_anonymous)
               VALUES ($user_id, $professional_id, $rating, '$comment', $is_anonymous)";
    if (mysqli_query($conn, $insert)) {
        $_SESSION['feedback_success'] = true;
        header("Location: feedback.php");
        exit();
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
    <title>שליחת משוב</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background: #f9f9f9;
            padding: 40px;
        }
        .container {
            max-width: 700px;
            margin: auto;
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        h2 {
            margin-bottom: 20px;
            text-align: center;
        }
        .professional-option {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 15px;
            margin-bottom: 12px;
            border: 1px solid #ddd;
            padding: 12px;
            border-radius: 10px;
            background-color: #f8f9fa;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        .professional-option:hover {
            background-color: #e9ecef;
        }
        .professional-option input[type="radio"] {
            display: none;
        }
        .professional-option.selected {
            border: 2px solid #007bff;
            background-color: #d6ecff;
        }
        .professional-option img {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            object-fit: cover;
        }
        .professional-info {
            text-align: right;
            flex: 1;
        }
        .professional-name {
            font-size: 16px;
            font-weight: bold;
        }
        label {
            font-weight: bold;
            display: block;
            margin-top: 10px;
        }
        input, select, textarea {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            margin-bottom: 15px;
            border-radius: 6px;
            border: 1px solid #ccc;
        }
        button {
            padding: 10px 20px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        button:hover {
            background: #0056b3;
        }
        .checkbox-inline {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
            cursor: pointer;
        }
        .success-msg {
            text-align: center;
            color: green;
            font-weight: bold;
            margin-bottom: 20px;
        }
    </style>
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const options = document.querySelectorAll(".professional-option");
            options.forEach(option => {
                option.addEventListener("click", () => {
                    options.forEach(o => o.classList.remove("selected"));
                    option.classList.add("selected");
                    option.querySelector("input[type=radio]").checked = true;
                });

                // אם רדיובטן מסומן כבר בעת הטעינה
                const radio = option.querySelector("input[type=radio]");
                if (radio.checked) {
                    option.classList.add("selected");
                }
            });

            const label = document.querySelector('.checkbox-inline');
            const checkbox = document.getElementById('is_anonymous');
            label.addEventListener('click', () => {
                checkbox.checked = !checkbox.checked;
            });
        });
    </script>
</head>
<body>
<div class="container">
    <h2>שליחת חוות דעת</h2>

    <?php
    if (isset($_SESSION['feedback_success'])) {
        echo "<div class='success-msg'>המשוב נשלח בהצלחה ✅</div>";
        unset($_SESSION['feedback_success']);
    }
    ?>

    <form method="POST">
        <label>בחר איש מקצוע:</label>
        <div>
        <?php while ($pro = mysqli_fetch_assoc($professionalsResult)): ?>
            <label class="professional-option">
                <img src="uploads/<?= htmlspecialchars($pro['image']) ?>" alt="תמונה">
                <div class="professional-info">
                    <span class="professional-name"><?= htmlspecialchars($pro['full_name']) ?></span>
                </div>
                <input type="radio" name="professional_id" value="<?= $pro['id'] ?>"
                    <?= ($pro['id'] === $selectedProId ? 'checked' : '') ?> required>
            </label>
        <?php endwhile; ?>
        </div>

        <label for="rating">דירוג (1 עד 5):</label>
        <select name="rating" required>
            <option value="5">⭐⭐⭐⭐⭐</option>
            <option value="4">⭐⭐⭐⭐</option>
            <option value="3">⭐⭐⭐</option>
            <option value="2">⭐⭐</option>
            <option value="1">⭐</option>
        </select>

        <label for="comment">תגובה:</label>
        <textarea name="comment" rows="4" placeholder="כתבו את המשוב שלכם כאן..."></textarea>

        <label class="checkbox-inline">
            <input type="checkbox" name="is_anonymous" id="is_anonymous">
            <span>שליחה אנונימית</span>
        </label>

        <button type="submit">שלח משוב</button>
    </form>
</div>
<?php include 'footer.php'; ?>

</body>
</html>
