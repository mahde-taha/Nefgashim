<?php
session_start();
require_once 'connectToDB.php';
include 'navbar.php';

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

$user_email = $_SESSION['email'];
$stmt = $conn->prepare("SELECT user_id, full_name FROM users WHERE email = ?");
$stmt->bind_param("s", $user_email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$user_id = $user['user_id'];
$full_name = $user['full_name'];
$logo_url = "https://i.ibb.co/XfstQBm8/db1cbdb923454254ba37a7cc5396668c-free.png";
$message = "";

// ביטול תור
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['cancel'])) {
    $id = $_POST['appointment_id'];
    $get = $conn->prepare("SELECT a.date, a.time, p.full_name AS pro_name, p.specialization, p.location
                           FROM appointments a JOIN professionals p ON a.professional_id = p.id
                           WHERE a.id = ? AND a.user_id = ?");
    $get->bind_param("ii", $id, $user_id);
    $get->execute();
    $data = $get->get_result()->fetch_assoc();

    $del = $conn->prepare("DELETE FROM appointments WHERE id = ? AND user_id = ?");
    $del->bind_param("ii", $id, $user_id);
    $del->execute();

    $subject = "❌ ביטול תור - נפגשים";
    $body = "<html><body style='font-family:Arial;direction:rtl;background:#f8f8f8;padding:20px;'>
    <div style='max-width:600px;margin:auto;background:white;padding:20px;border-radius:10px;box-shadow:0 0 10px rgba(0,0,0,0.1);'>
    <div style='text-align:center;'><img src='$logo_url' style='max-height:80px;'></div>
    <h2 style='color:#dc3545;text-align:center;'>התור שלך בוטל</h2>
    <p>שלום $full_name,</p>
    <p>התור שלך לאיש המקצוע {$data['pro_name']} בוטל.</p>
    <ul>
        <li><strong>תחום:</strong> {$data['specialization']}</li>
        <li><strong>מיקום:</strong> {$data['location']}</li>
        <li><strong>תאריך:</strong> {$data['date']}</li>
        <li><strong>שעה:</strong> {$data['time']}</li>
    </ul>
    </div></body></html>";
    $headers = "MIME-Version: 1.0\r\nContent-type:text/html;charset=UTF-8\r\nFrom: From: Nefgashim Team <no-reply@nefgashim.com>\r\n";
    mail($user_email, $subject, $body, $headers);
    $message = "התור בוטל בהצלחה.";
}

// שינוי תור
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['reschedule'])) {
    $id = $_POST['appointment_id'];
    $new_date = $_POST['new_date'];
    $new_time = $_POST['new_time'];

    $get = $conn->prepare("SELECT professional_id FROM appointments WHERE id = ? AND user_id = ?");
    $get->bind_param("ii", $id, $user_id);
    $get->execute();
    $res = $get->get_result();
    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $professional_id = $row['professional_id'];
        $day = date("l", strtotime($new_date));

        $check = $conn->prepare("SELECT * FROM professional_availability WHERE professional_id = ? AND day_of_week = ? AND ? >= start_time AND ? < end_time");
        $check->bind_param("isss", $professional_id, $day, $new_time, $new_time);
        $check->execute();
        if ($check->get_result()->num_rows === 0) {
            $message = "שעה זו אינה זמינה ביום זה.";
        } else {
            $taken = $conn->prepare("SELECT * FROM appointments WHERE professional_id = ? AND date = ? AND time = ?");
            $taken->bind_param("iss", $professional_id, $new_date, $new_time);
            $taken->execute();
            if ($taken->get_result()->num_rows > 0) {
                $message = "שעה זו כבר תפוסה.";
            } else {
                $update = $conn->prepare("UPDATE appointments SET date = ?, time = ? WHERE id = ? AND user_id = ?");
                $update->bind_param("ssii", $new_date, $new_time, $id, $user_id);
                $update->execute();
                $message = "התור עודכן בהצלחה ✅";

                // שליחת מייל
                $getPro = $conn->prepare("SELECT full_name, specialization, location FROM professionals WHERE id = ?");
                $getPro->bind_param("i", $professional_id);
                $getPro->execute();
                $pro = $getPro->get_result()->fetch_assoc();

                $subject = "⏰ עדכון תור - נפגשים";
                $body = "<html><body style='font-family:Arial;direction:rtl;background:#f8f8f8;padding:20px;'>
                <div style='max-width:600px;margin:auto;background:white;padding:20px;border-radius:10px;box-shadow:0 0 10px rgba(0,0,0,0.1);'>
                <div style='text-align:center;'><img src='$logo_url' style='max-height:80px;'></div>
                <h2 style='color:#ffc107;text-align:center;'>התור עודכן</h2>
                <p>שלום $full_name,</p>
                <p>פרטי התור החדש:</p>
                <ul>
                    <li><strong>שם:</strong> {$pro['full_name']}</li>
                    <li><strong>תחום:</strong> {$pro['specialization']}</li>
                    <li><strong>מיקום:</strong> {$pro['location']}</li>
                    <li><strong>תאריך:</strong> $new_date</li>
                    <li><strong>שעה:</strong> $new_time</li>
                </ul>
                </div></body></html>";
                $headers = "MIME-Version: 1.0\r\nContent-type:text/html;charset=UTF-8\r\nFrom: From: Nefgashim Team <no-reply@nefgashim.com>\r\n";
                mail($user_email, $subject, $body, $headers);
            }
        }
    }
}

$appointments = $conn->prepare("SELECT a.id AS appointmentID, a.date, a.time, a.status, p.id AS pro_id, p.full_name, p.specialization
                                FROM appointments a JOIN professionals p ON a.professional_id = p.id
                                WHERE a.user_id = ? ORDER BY a.date DESC, a.time ASC");
$appointments->bind_param("i", $user_id);
$appointments->execute();
$result = $appointments->get_result();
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
    <title>התורים שלי</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        body { font-family: 'Segoe UI'; background: #eef2f5; padding: 40px; }
        .container { max-width: 1100px; margin: auto; background: white; padding: 30px; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #007bff; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; border-bottom: 1px solid #ccc; text-align: right; }
        th { background-color: #007bff; color: white; }
        select, input[type="text"] { padding: 6px; border-radius: 6px; border: 1px solid #ccc; }
        .btn { padding: 6px 12px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; }
        .btn-update { background-color: #ffc107; color: black; }
        .btn-cancel { background-color: #dc3545; color: white; }
        .message { background-color: #e6ffe6; border: 1px solid #28a745; padding: 12px; border-radius: 6px; color: #155724; text-align: center; }
    </style>
</head>
<body>
<div class="container">
    <h2>התורים שלי</h2>
    <?php if (!empty($message)): ?>
        <div class="message"><?= $message ?></div>
    <?php endif; ?>
    <?php if ($result->num_rows > 0): ?>
        <table>
            <thead>
                <tr><th>איש מקצוע</th><th>תחום</th><th>תאריך</th><th>שעה</th><th>סטטוס</th><th>פעולות</th></tr>
            </thead>
            <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['full_name']) ?></td>
                    <td><?= htmlspecialchars($row['specialization']) ?></td>
                    <td><?= htmlspecialchars($row['date']) ?></td>
                    <td><?= htmlspecialchars($row['time']) ?></td>
                    <td><?= htmlspecialchars($row['status']) ?></td>
                    <td>
                        <?php if ($row['status'] === 'פעיל'): ?>
                            <form method="POST" class="appointment-form">
                                <input type="hidden" name="appointment_id" value="<?= $row['appointmentID'] ?>">
                                <input type="text" name="new_date" class="flatpickr" data-pro-id="<?= $row['pro_id'] ?>" data-appointment-id="<?= $row['appointmentID'] ?>" placeholder="בחר תאריך" required>
                                <select name="new_time" id="timeSelect_<?= $row['appointmentID'] ?>" required>
                                    <option disabled selected>בחר שעה</option>
                                                        </select>
                            <button type="submit" name="reschedule" class="btn btn-update">עדכן</button>
                            <button type="submit" name="cancel" class="btn btn-cancel">ביטול</button>
                        </form>

                        <?php else: ?>
                            אין פעולות
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="message">אין תורים להצגה כרגע.</p>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
document.addEventListener("DOMContentLoaded", () => {
    const daysMap = { Sunday: 0, Monday: 1, Tuesday: 2, Wednesday: 3, Thursday: 4, Friday: 5, Saturday: 6 };

    document.querySelectorAll(".flatpickr").forEach(picker => {
        const proId = picker.dataset.proId;
        const appointmentId = picker.dataset.appointmentId;
        const timeSelect = document.getElementById(`timeSelect_${appointmentId}`);

        fetch(`get_available_days.php?pro_id=${proId}`)
            .then(res => res.json())
            .then(days => {
                const allowedDays = days.map(day => daysMap[day]);
                flatpickr(picker, {
                    dateFormat: "Y-m-d",
                    minDate: "today",
                    disable: [
                        function (date) {
                            return !allowedDays.includes(date.getDay());
                        }
                    ],
                    onChange: function (selectedDates, dateStr) {
                        if (!dateStr) return;
                        fetch(`get_available_times.php?pro_id=${proId}&date=${dateStr}`)
                            .then(res => res.json())
                            .then(times => {
                                timeSelect.innerHTML = "";
                                if (times.length === 0) {
                                    timeSelect.innerHTML = "<option disabled>אין שעות זמינות</option>";
                                } else {
                                    times.forEach(t => {
                                        const opt = document.createElement("option");
                                        opt.value = t;
                                        opt.textContent = t;
                                        timeSelect.appendChild(opt);
                                    });
                                }
                            });
                    }
                });
            });
    });
});

</script>
<script>
document.querySelectorAll(".appointment-form").forEach(form => {
    let lastClickedButton = null;

    form.querySelectorAll("button").forEach(button => {
        button.addEventListener("click", () => {
            lastClickedButton = button.name;
        });
    });

    form.addEventListener("submit", function (e) {
        if (lastClickedButton === "cancel") {
            if (!confirm("האם אתה בטוח שברצונך לבטל את התור?")) {
                e.preventDefault();
            }
        } else if (lastClickedButton === "reschedule") {
            if (!confirm("האם אתה בטוח שברצונך לעדכן את התור?")) {
                e.preventDefault();
            }
        }
    });
});
</script>
<?php include 'footer.php'; ?>

</body>
</html>
