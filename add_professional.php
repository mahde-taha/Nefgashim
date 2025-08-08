<?php
session_start();
require_once 'connectToDB.php';
include 'navbar.php';


$message = "";
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['submit'])) {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $specialization = $_POST['specialization'];
    $location = $_POST['location'];
    $availability = $_POST['availability'];

    $latitude = isset($_POST['latitude']) ? floatval($_POST['latitude']) : 0;
    $longitude = isset($_POST['longitude']) ? floatval($_POST['longitude']) : 0;

    $image_name = "";
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $tmp_name = $_FILES['image']['tmp_name'];
        $original_name = basename($_FILES['image']['name']);
        $unique_name = uniqid() . "_" . $original_name;
        $target_path = $upload_dir . $unique_name;

        if (move_uploaded_file($tmp_name, $target_path)) {
            $image_name = $unique_name;
        }
    }

    // בדיקה אם איש מקצוע קיים כבר
    $checkStmt = $conn->prepare("SELECT * FROM professionals WHERE email = ?");
    $checkStmt->bind_param("s", $email);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();

    if ($checkResult->num_rows > 0) {
        $message = "איש מקצוע כבר קיים במערכת.";
    } else {
        $stmt = $conn->prepare("INSERT INTO professionals 
            (full_name, email, phone, specialization, location, availability, latitude, longitude, image)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

        if ($stmt) {
            $stmt->bind_param("ssssssdds", $full_name, $email, $phone, $specialization, $location, $availability, $latitude, $longitude, $image_name);
            if ($stmt->execute()) {
                $professional_id = $stmt->insert_id;

                $default_password = password_hash("123456", PASSWORD_DEFAULT);
$user_id = uniqid();
$age = 0; // אם אין גיל בעת ההוספה
$is_admin = 0;
$is_professional = 1;

$insertUser = $conn->prepare("INSERT INTO users (user_id, email, password, full_name, age, location, is_admin, is_professional)
VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

if ($insertUser) {
    $insertUser->bind_param("ssssissi", $user_id, $email, $default_password, $full_name, $age, $location, $is_admin, $is_professional);
    $insertUser->execute();
    $insertUser->close();
}


                // שעות זמינות
                $days = $_POST['day'] ?? [];
                $from_times = $_POST['from'] ?? [];
                $to_times = $_POST['to'] ?? [];

                for ($i = 0; $i < count($days); $i++) {
                    $day = $days[$i];
                    $from = trim($from_times[$i]);
                    $to = trim($to_times[$i]);

                    if (!empty($from) && !empty($to)) {
                        $insertAvailability = $conn->prepare(
                            "INSERT INTO professional_availability (professional_id, day_of_week, start_time, end_time)
                             VALUES (?, ?, ?, ?)"
                        );
                        if ($insertAvailability) {
                            $insertAvailability->bind_param("isss", $professional_id, $day, $from, $to);
                            $insertAvailability->execute();
                            $insertAvailability->close();
                        }
                    }
                }

                $_SESSION['message'] = "איש מקצוע נוסף בהצלחה!";
                header("Location: add_professional.php");   
                exit();

            } else {
                $message = "שגיאה בהוספה: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $message = "שגיאה בהכנת השאילתה.";
        }
    }
    $checkStmt->close();
}
?>

<!-- טופס HTML נשאר זהה. לא שינינו. -->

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
    <title>הוספת איש מקצוע</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f2f2f2;
            padding: 40px;
        }
        .form-container {
            max-width: 600px;
            background: white;
            padding: 30px;
            margin: auto;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }
        input, textarea {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border-radius: 6px;
            border: 1px solid #ccc;
        }
        .availability-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }
        button {
            margin-top: 20px;
            width: 100%;
            padding: 12px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        .message {
            text-align: center;
            color: green;
            font-weight: bold;
            margin-top: 20px;
        }
    </style>
</head>
<body>
<div class="form-container">
    <h2>הוספת איש מקצוע</h2>
    <?php if (!empty($message)) echo "<div class='message'>$message</div>"; ?>

    <form method="POST" enctype="multipart/form-data">
        <label>שם מלא:</label>
        <input type="text" name="full_name" required>

        <label>אימייל:</label>
        <input type="email" name="email" required>

        <label>טלפון:</label>
        <input type="text" name="phone">

        <label>תחום התמחות:</label>
        <input type="text" name="specialization">

        <label>כתובת:</label>
        <input type="text" name="location" id="location" onblur="getCoordinates()" required>

        <label>שעות זמינות כלליות (טקסט חופשי):</label>
        <textarea name="availability"></textarea>

        <label>הגדרת שעות לפי ימים:</label>
        <?php
        $days_en = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        foreach ($days_en as $day) {
            echo "<div class='availability-row'>
                    <input type='hidden' name='day[]' value='$day'>
                    <label style='width:80px;'>$day:</label>
                    <input type='time' name='from[]'>
                    <span>עד</span>
                    <input type='time' name='to[]'>
                  </div>";
        }
        ?>

        <label>תמונה:</label>
        <input type="file" name="image" accept="image/*">

        <input type="hidden" name="latitude" id="latitude">
        <input type="hidden" name="longitude" id="longitude">

        <button type="submit" name="submit">הוסף</button>
    </form>
</div>

<script>
function getCoordinates() {
    const location = document.getElementById('location').value;
    const apiKey = '963e8676cbbc48ae8d881c2af01b2ed8';
    const url = `https://api.opencagedata.com/geocode/v1/json?q=${encodeURIComponent(location)}&key=${apiKey}&language=he&limit=1`;

    fetch(url)
        .then(response => response.json())
        .then(data => {
            if (data.results.length > 0) {
                document.getElementById('latitude').value = data.results[0].geometry.lat;
                document.getElementById('longitude').value = data.results[0].geometry.lng;
            }
        });
}
</script>
<?php include 'footer.php'; ?>

</body>
</html>
