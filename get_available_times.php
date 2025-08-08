<?php
require_once 'connectToDB.php';

// הגדרת אזור זמן ישראל
date_default_timezone_set('Asia/Jerusalem');

if (!isset($_GET['pro_id']) || !isset($_GET['date'])) {
    echo json_encode([]);
    exit;
}

$pro_id = intval($_GET['pro_id']);
$date = $_GET['date'];
$dayOfWeek = date('l', strtotime($date));

$stmt = $conn->prepare("
    SELECT start_time, end_time FROM professional_availability
    WHERE professional_id = ? AND day_of_week = ?
");
$stmt->bind_param("is", $pro_id, $dayOfWeek);
$stmt->execute();
$result = $stmt->get_result();

$times = [];

if ($row = $result->fetch_assoc()) {
    $start = strtotime($row['start_time']);
    $end = strtotime($row['end_time']);

    $today = date('Y-m-d');
    $now = time(); // הזמן הנוכחי (בישראל)

    for ($i = $start; $i < $end; $i += 3600) {
        $formattedTime = date('H:i', $i);
        $appointmentTime = strtotime("$date $formattedTime");

        // נבנה את הזמן במפורש עם TimeZone
        $appointmentTimeObj = DateTime::createFromFormat('Y-m-d H:i', "$date $formattedTime", new DateTimeZone('Asia/Jerusalem'));
        $appointmentTimestamp = $appointmentTimeObj->getTimestamp();

        // אם מדובר בתאריך של היום והשעה כבר עברה – לא נציע
        if ($date === $today && $appointmentTimestamp <= $now) {
            continue;
        }

        // בדיקת כפילות
        $check = $conn->prepare("SELECT * FROM appointments WHERE professional_id = ? AND date = ? AND time = ?");
        $check->bind_param("iss", $pro_id, $date, $formattedTime);
        $check->execute();
        $taken = $check->get_result()->num_rows > 0;
        $check->close();

        if (!$taken) {
            $times[] = $formattedTime;
        }
    }
}

echo json_encode($times);
?>
