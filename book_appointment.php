<?php
session_start();
require_once 'connectToDB.php';
include 'navbar.php';

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

$message = "";

// וידוא שנבחר איש מקצוע
if (!isset($_GET['professional_id'])) {
    die("לא נבחר איש מקצוע.");
}

$professional_id = (int)$_GET['professional_id'];

// שליפת פרטי איש מקצוע
$stmt = $conn->prepare("SELECT full_name, specialization, location FROM professionals WHERE id = ?");
$stmt->bind_param("i", $professional_id);
$stmt->execute();
$result = $stmt->get_result();
$professional = $result->fetch_assoc();
$stmt->close();

if (!$professional) {
    die("איש מקצוע לא נמצא.");
}

/* --------- FLASH (להודעות אחרי Redirect) --------- */
if (!empty($_SESSION['flash_success'])) {
    $message = "<div class='msg success'>{$_SESSION['flash_success']}</div>";
    unset($_SESSION['flash_success']);
}
if (!empty($_SESSION['flash_error'])) {
    $message = "<div class='msg error'>{$_SESSION['flash_error']}</div>";
    unset($_SESSION['flash_error']);
}

/* --------- Token חדש בכל GET --------- */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['last_token'] = bin2hex(random_bytes(16));
}

/* --------- קביעת תור (POST) --------- */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['book'])) {

    // בדיקת טוקן
    $formToken = $_POST['token'] ?? '';
    $sessToken = $_SESSION['last_token'] ?? '';
    if (!$formToken || !$sessToken || !hash_equals($sessToken, $formToken)) {
        $_SESSION['last_token'] = bin2hex(random_bytes(16)); // רענון כדי שהשליחה הבאה תעבוד
        $_SESSION['flash_error'] = "נראה שהתור כבר נקבע או שיש שגיאה. נסה שוב.";
        header("Location: book_appointment.php?professional_id=" . $professional_id);
        exit();
    }

    // רענון טוקן לשימוש הבא
    $_SESSION['last_token'] = bin2hex(random_bytes(16));

    $user_email = $_SESSION['email'];
    $date = $_POST['date'] ?? '';   // YYYY-MM-DD
    $time = $_POST['time'] ?? '';   // HH:MM

    // בדיקת קלט בסיסית
    if (!$date || !$time) {
        $_SESSION['flash_error'] = "חסרים פרטים להזמנת תור.";
        header("Location: book_appointment.php?professional_id=" . $professional_id);
        exit();
    }

    // לא מאפשרים תאריך/שעה שחלפו
    $selected_datetime = strtotime("$date $time");
    if ($selected_datetime === false || $selected_datetime < time()) {
        $_SESSION['flash_error'] = "לא ניתן לקבוע תור לתאריך שעבר.";
        header("Location: book_appointment.php?professional_id=" . $professional_id);
        exit();
    }

    // שליפת המשתמש
    $getUser = $conn->prepare("SELECT user_id, full_name FROM users WHERE email = ?");
    $getUser->bind_param("s", $user_email);
    $getUser->execute();
    $userData = $getUser->get_result()->fetch_assoc();
    $getUser->close();

    if (!$userData) {
        $_SESSION['flash_error'] = "משתמש לא נמצא.";
        header("Location: book_appointment.php?professional_id=" . $professional_id);
        exit();
    }

    $user_id = (int)$userData['user_id'];
    $full_name = $userData['full_name'];

    // ✅ תור אחד ביום למשתמש (לא סופר מבוטל/נדחה)
    $checkDaily = $conn->prepare("
        SELECT id 
        FROM appointments 
        WHERE user_id = ? AND date = ? 
          AND status NOT IN ('מבוטל','נדחה')
        LIMIT 1
    ");
    $checkDaily->bind_param("is", $user_id, $date);
    $checkDaily->execute();
    $hasDaily = $checkDaily->get_result()->num_rows > 0;
    $checkDaily->close();

    if ($hasDaily) {
        $_SESSION['flash_error'] = "לא ניתן להזמין יותר מתור אחד באותו יום.";
        header("Location: book_appointment.php?professional_id=" . $professional_id);
        exit();
    }

    // בדיקת זמינות איש המקצוע ליום/שעה שנבחרו
    $dayName = date('l', strtotime($date)); // Sunday..Saturday
    $checkAvailability = $conn->prepare("
        SELECT 1 FROM professional_availability
        WHERE professional_id = ? AND day_of_week = ? 
          AND ? >= start_time AND ? < end_time
        LIMIT 1
    ");
    $checkAvailability->bind_param("isss", $professional_id, $dayName, $time, $time);
    $checkAvailability->execute();
    $isAvailable = $checkAvailability->get_result()->num_rows > 0;
    $checkAvailability->close();

    if (!$isAvailable) {
        $_SESSION['flash_error'] = "שעה זו אינה זמינה ביום שבחרת.";
        header("Location: book_appointment.php?professional_id=" . $professional_id);
        exit();
    }

    // מניעת כפילות אותה שעה אצל אותו איש מקצוע
    $checkTaken = $conn->prepare("
        SELECT 1 FROM appointments 
        WHERE professional_id = ? AND date = ? AND time = ?
          AND status = 'פעיל'
        LIMIT 1
    ");
    $checkTaken->bind_param("iss", $professional_id, $date, $time);
    $checkTaken->execute();
    $isTaken = $checkTaken->get_result()->num_rows > 0;
    $checkTaken->close();

    if ($isTaken) {
        $_SESSION['flash_error'] = "השעה שבחרת כבר הוזמנה.";
        header("Location: book_appointment.php?professional_id=" . $professional_id);
        exit();
    }

    // הכנסת התור
    $insert = $conn->prepare("
        INSERT INTO appointments (user_id, professional_id, date, time, status)
        VALUES (?, ?, ?, ?, 'פעיל')
    ");
    $insert->bind_param("iiss", $user_id, $professional_id, $date, $time);

    if ($insert->execute()) {
        $insert->close();

        // שליחת מייל אישור
        $logo_url = "https://i.ibb.co/XfstQBm8/db1cbdb923454254ba37a7cc5396668c-free.png";
        $subject = "✔ אישור הזמנת תור - נפגשים";
        $body = "
        <html><body style='direction:rtl;font-family:Arial;'>
            <div style='max-width:600px;margin:auto;background:#fff;padding:30px;border-radius:10px;box-shadow:0 0 10px rgba(0,0,0,0.1);'>
                <div style='text-align:center;'>
                    <img src='$logo_url' style='max-height:80px;'><br>
                    <h2 style='color:#007bff;'>אישור הזמנת תור</h2>
                </div>
                <p>שלום $full_name,</p>
                <p>התור שלך נקבע בהצלחה. הנה הפרטים:</p>
                <ul>
                    <li><strong>איש מקצוע:</strong> {$professional['full_name']}</li>
                    <li><strong>תחום:</strong> {$professional['specialization']}</li>
                    <li><strong>מיקום:</strong> {$professional['location']}</li>
                    <li><strong>תאריך:</strong> $date</li>
                    <li><strong>שעה:</strong> $time</li>
                </ul>
                <p style='text-align:center;'><a href='http://localhost/login.php' style='background:#28a745;color:white;padding:10px 20px;border-radius:6px;text-decoration:none;'>כניסה למערכת</a></p>
                <hr><p style='font-size:13px;color:#777;'>צוות נפגשים</p>
            </div>
        </body></html>";

        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8\r\n";
        $headers .= "From: Nefgashim Team <no-reply@nefgashim.com>\r\n";
        @mail($user_email, $subject, $body, $headers);

        // PRG
        $_SESSION['flash_success'] = "התור נקבע בהצלחה ✅";
        header("Location: book_appointment.php?professional_id=" . $professional_id);
        exit();

    } else {
        $err = $insert->error;
        $insert->close();
        $_SESSION['flash_error'] = "שגיאה בשמירת התור: " . $err;
        header("Location: book_appointment.php?professional_id=" . $professional_id);
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="he">
<head>
    <meta charset="UTF-8">
    <title>הזמנת תור</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        body { font-family: 'Segoe UI'; background: #f9f9f9; padding: 40px; }
        .container { max-width: 600px; background: white; padding: 30px; margin: auto; border-radius: 12px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; margin-bottom: 25px; }
        label { display: block; margin-top: 15px; font-weight: bold; }
        input, select, button { width: 100%; padding: 10px; margin-top: 5px; border-radius: 6px; border: 1px solid #ccc; }
        button { margin-top: 20px; background-color: #28a745; color: white; border: none; }
        .msg { text-align: center; margin: 15px 0; font-weight: bold; padding: 10px; border-radius: 8px; }
        .msg.success { color: #0b7a5e; background: #e6f5f2; }
        .msg.error   { color: #b00020; background: #fde7ea; }
    </style>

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
</head>
<body>
<div class="container">
    <h2>הזמנת תור ל־<?= htmlspecialchars($professional['full_name']) ?></h2>
    <div><strong>התמחות:</strong> <?= htmlspecialchars($professional['specialization']) ?><br>
         <strong>מיקום:</strong> <?= htmlspecialchars($professional['location']) ?></div>

    <?php if (!empty($message)): ?>
        <?= $message ?>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
        <input type="hidden" name="token" value="<?= $_SESSION['last_token'] ?? '' ?>">

        <label for="dateInput">בחר תאריך:</label>
        <input type="text" name="date" id="dateInput" required>

        <label for="timeSelect">בחר שעה:</label>
        <select name="time" required id="timeSelect">
            <option disabled selected>בחר תאריך קודם</option>
        </select>

        <button type="submit" name="book">קבע תור</button>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
document.addEventListener("DOMContentLoaded", () => {
    const proId = <?= $professional_id ?>;
    const timeSelect = document.getElementById("timeSelect");

    fetch(`get_available_days.php?pro_id=${proId}`)
        .then(res => res.json())
        .then(availableDays => {
            const allowedIndexes = {
                "Sunday": 0, "Monday": 1, "Tuesday": 2, "Wednesday": 3,
                "Thursday": 4, "Friday": 5, "Saturday": 6
            };
            const allowedDayNumbers = availableDays.map(day => allowedIndexes[day]);

            flatpickr("#dateInput", {
                minDate: "today",
                disable: [
                    function(date) {
                        return !allowedDayNumbers.includes(date.getDay());
                    }
                ],
                onChange: function(selectedDates, dateStr) {
                    if (!dateStr) return;
                    fetch(`get_available_times.php?pro_id=${proId}&date=${dateStr}`)
                        .then(res => res.json())
                        .then(times => {
                            timeSelect.innerHTML = "";
                            if (!times || times.length === 0) {
                                timeSelect.innerHTML = "<option disabled>אין שעות זמינות בתאריך זה</option>";
                            } else {
                                times.forEach(t => {
                                    const opt = document.createElement("option");
                                    opt.value = t;
                                    opt.textContent = t;
                                    timeSelect.appendChild(opt);
                                });
                            }
                        })
                        .catch(() => {
                            timeSelect.innerHTML = "<option disabled>שגיאה בטעינת שעות</option>";
                        });
                }
            });
        })
        .catch(() => {
            // אם נכשל — לא חוסמים בחירה, רק מציגים הודעה ברמת UI אם תרצה
        });
});
</script>

<?php include 'footer.php'; ?>
</body>
</html>
