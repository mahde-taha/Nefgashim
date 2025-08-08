<?php
session_start();
require_once 'connectToDB.php';
include 'navbar.php';

// בדיקה אם המשתמש איש מקצוע
if (!isset($_SESSION['email']) || $_SESSION['is_professional'] != 1) {
    header("Location: login.php");
    exit();
}

$email = $_SESSION['email'];
$stmt = $conn->prepare("SELECT id FROM professionals WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$pro = $result->fetch_assoc();
$professional_id = $pro['id'] ?? 0;
$stmt->close();

// עדכון
if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $day = $_POST['day'];
    $from = $_POST['from'];
    $to = $_POST['to'];

    $stmt = $conn->prepare("UPDATE professional_availability SET day_of_week = ?, start_time = ?, end_time = ? WHERE id = ? AND professional_id = ?");
    $stmt->bind_param("sssii", $day, $from, $to, $id, $professional_id);
    $stmt->execute();
    echo "<script>alert('השעות עודכנו בהצלחה!');</script>";
}

// מחיקה
if (isset($_POST['delete'])) {
    $id = $_POST['id'];
    $stmt = $conn->prepare("DELETE FROM professional_availability WHERE id = ? AND professional_id = ?");
    $stmt->bind_param("ii", $id, $professional_id);
    $stmt->execute();
    echo "<script>alert('השעות נמחקו בהצלחה!');</script>";
}

// הוספה
if (isset($_POST['add'])) {
    $day = $_POST['new_day'];
    $from = $_POST['new_from'];
    $to = $_POST['new_to'];

    // בדיקה לחפיפה
    $stmt = $conn->prepare("SELECT * FROM professional_availability WHERE professional_id = ? AND day_of_week = ?");
    $stmt->bind_param("is", $professional_id, $day);
    $stmt->execute();
    $result = $stmt->get_result();
    $overlap = false;
    while ($row = $result->fetch_assoc()) {
        if (
            ($from >= $row['start_time'] && $from < $row['end_time']) ||
            ($to > $row['start_time'] && $to <= $row['end_time']) ||
            ($from <= $row['start_time'] && $to >= $row['end_time'])
        ) {
            $overlap = true;
            break;
        }
    }

    if ($overlap) {
        echo "<script>alert('❌ לא ניתן להוסיף שעות חופפות!');</script>";
    } else {
        $stmt = $conn->prepare("INSERT INTO professional_availability (professional_id, day_of_week, start_time, end_time) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $professional_id, $day, $from, $to);
        $stmt->execute();
        echo "<script>alert('השעות נוספו בהצלחה!');</script>";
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
    <title>עריכת שעות עבודה</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            direction: rtl;
            background: #f0f0f0;
            padding: 40px;
        }

        h2 {
            text-align: center;
            color: #007bff;
            margin-bottom: 25px;
        }

        table {
            width: 100%;
            background: white;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        th, td {
            padding: 12px;
            text-align: center;
            border: 1px solid #ddd;
        }

        th {
            background-color: #007bff;
            color: white;
        }

        select, input[type="time"] {
            padding: 5px;
        }

        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-update {
            background-color: #28a745;
            color: white;
        }

        .btn-delete {
            background-color: #dc3545;
            color: white;
        }

        .btn-add {
            background-color: #007bff;
            color: white;
            margin-top: 10px;
        }

        .form-add {
            background: white;
            padding: 20px;
            border-radius: 8px;
        }

        .form-add h3 {
            margin-bottom: 15px;
        }
    </style>
</head>
<body>

<h2>🕒 שעות העבודה שלך</h2>

<form method="post">
    <table>
        <tr>
            <th>יום</th>
            <th>משעה</th>
            <th>עד שעה</th>
            <th>פעולות</th>
        </tr>
        <?php
        $stmt = $conn->prepare("SELECT * FROM professional_availability WHERE professional_id = ?");
        $stmt->bind_param("i", $professional_id);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()):
        ?>
        <tr>
            <form method="post">
                <td>
                    <select name="day">
                        <?php
                        $days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
                        foreach ($days as $day) {
                            $selected = $day === $row['day_of_week'] ? 'selected' : '';
                            echo "<option value='$day' $selected>$day</option>";
                        }
                        ?>
                    </select>
                </td>
                <td><input type="time" name="from" value="<?= $row['start_time'] ?>"></td>
                <td><input type="time" name="to" value="<?= $row['end_time'] ?>"></td>
                <td>
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                    <button class="btn btn-update" name="update" onclick="return confirm('האם לעדכן את השעה?')">עדכן</button>
                    <button class="btn btn-delete" name="delete" onclick="return confirm('האם אתה בטוח שברצונך למחוק את השעה הזו?')">מחק</button>
                </td>
            </form>
        </tr>
        <?php endwhile; ?>
    </table>
</form>

<!-- הוספת שורה חדשה -->
<div class="form-add">
    <form method="post">
        <h3>➕ הוסף שעות חדשות:</h3>
        <select name="new_day">
            <?php foreach ($days as $day) echo "<option value='$day'>$day</option>"; ?>
        </select>
        <input type="time" name="new_from" required>
        <input type="time" name="new_to" required>
        <button type="submit" name="add" class="btn btn-add">הוסף</button>
    </form>
</div>
<?php include 'footer.php'; ?>

</body>
</html>
