<?php
session_start();
require_once 'connectToDB.php';
include 'navbar.php';

// בדיקת התחברות של איש מקצוע
if (!isset($_SESSION['email']) || $_SESSION['is_professional'] != 1) {
    header("Location: login.php");
    exit();
}

$email = $_SESSION['email'];

// שליפת ID של איש מקצוע לפי אימייל
$stmt = $conn->prepare("SELECT id FROM professionals WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$professional = $result->fetch_assoc();
$professional_id = $professional['id'] ?? 0;
$stmt->close();

// עדכון סטטוס ל"הושלם"
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['mark_completed'])) {
    $appointment_id = intval($_POST['appointment_id']);
    $stmt = $conn->prepare("UPDATE appointments SET status = 'הושלם' WHERE id = ? AND professional_id = ?");
    $stmt->bind_param("ii", $appointment_id, $professional_id);
    $stmt->execute();
    $stmt->close();
}

// עדכון סטטוס ל"נדחתה"
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['reject_appointment'])) {
    $appointment_id = intval($_POST['appointment_id']);
    $stmt = $conn->prepare("UPDATE appointments SET status = 'נדחתה' WHERE id = ? AND professional_id = ?");
    $stmt->bind_param("ii", $appointment_id, $professional_id);
    $stmt->execute();
    $stmt->close();
}

// שליפת תורים לפי professional_id
$appointments = [];
$stmt = $conn->prepare("SELECT a.*, u.full_name AS client_name, u.email AS client_email
                        FROM appointments a
                        JOIN users u ON a.user_id = u.user_id
                        WHERE a.professional_id = ?
                        ORDER BY a.date, a.time");
$stmt->bind_param("i", $professional_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $appointments[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="he">
<head>
<script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>
<meta charset="UTF-8">
<title>ניהול תורים</title>
<style>
    body {
        font-family: 'Segoe UI', sans-serif;
        background-color: #f2f2f2;
        direction: rtl;
        padding: 30px;
    }
    h2 {
        text-align: center;
        margin-bottom: 25px;
        color: #333;
    }
    table {
        width: 100%;
        background: white;
        border-collapse: collapse;
        box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }
    th, td {
        padding: 12px;
        border: 1px solid #ddd;
        text-align: center;
    }
    th {
        background-color: #007bff;
        color: white;
    }
    .btn-complete {
        background-color: #28a745;
        border: none;
        padding: 6px 12px;
        color: white;
        border-radius: 6px;
        cursor: pointer;
    }
    .btn-reject {
        background-color: #dc3545;
        border: none;
        padding: 6px 12px;
        color: white;
        border-radius: 6px;
        cursor: pointer;
        margin-right: 6px;
    }
    .btn-complete:disabled, .btn-reject:disabled {
        background-color: #aaa;
        cursor: not-allowed;
    }
    .status-done {
        color: green;
        font-weight: bold;
    }
    .status-rejected {
        color: red;
        font-weight: bold;
    }
    .no-data {
        text-align: center;
        margin-top: 40px;
        font-size: 18px;
        color: #666;
    }
</style>
</head>
<body>

<h2>ניהול תורים</h2>

<?php if (count($appointments) === 0): ?>
    <div class="no-data">אין תורים להצגה כרגע.</div>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>שם הלקוח</th>
                <th>אימייל</th>
                <th>תאריך</th>
                <th>שעה</th>
                <th>סטטוס</th>
                <th>פעולה</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($appointments as $a): ?>
                <tr>
                    <td><?= htmlspecialchars($a['client_name']) ?></td>
                    <td><?= htmlspecialchars($a['client_email']) ?></td>
                    <td><?= htmlspecialchars($a['date']) ?></td>
                    <td><?= htmlspecialchars($a['time']) ?></td>
                    <td>
                        <?php
                        if ($a['status'] === 'הושלם') {
                            echo "<span class='status-done'>הושלם ✅</span>";
                        } elseif ($a['status'] === 'נדחתה') {
                            echo "<span class='status-rejected'>נדחתה ❌</span>";
                        } else {
                            echo htmlspecialchars($a['status']);
                        }
                        ?>
                    </td>
                    <td>
                        <?php if ($a['status'] !== 'הושלם' && $a['status'] !== 'נדחתה'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="appointment_id" value="<?= $a['id'] ?>">
                                <button type="submit" name="mark_completed" class="btn-complete" onclick="return confirm('לסמן את התור כהושלם?');">
                                    סמן כהושלם
                                </button>
                            </form>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="appointment_id" value="<?= $a['id'] ?>">
                                <button type="submit" name="reject_appointment" class="btn-reject" onclick="return confirm('לדחות את התור הזה?');">
                                    דחייה
                                </button>
                            </form>
                        <?php else: ?>
                            ---
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php include 'footer.php'; ?>
</body>
</html>
