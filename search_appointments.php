<?php
session_start();
require_once 'connectToDB.php';
include 'navbar.php';

$professionals = [];
$message = "";


if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['search'])) {
    $method = $_POST['search_method'];
    $specialization = trim($_POST['specialization'] ?? "");
    $max_distance = 50;

    if ($method === "location") {
        $user_lat = floatval($_POST['latitude']);
        $user_lng = floatval($_POST['longitude']);

        if ($specialization !== "") {
            $spec = "%$specialization%";
            $stmt = $conn->prepare("
                SELECT *, (
                    6371 * ACOS(
                        COS(RADIANS(?)) * COS(RADIANS(latitude)) *
                        COS(RADIANS(longitude) - RADIANS(?)) +
                        SIN(RADIANS(?)) * SIN(RADIANS(latitude))
                    )
                ) AS distance
                FROM professionals
                WHERE specialization LIKE ?
                HAVING distance <= ?
                ORDER BY distance ASC
            ");
            $stmt->bind_param("dddsi", $user_lat, $user_lng, $user_lat, $spec, $max_distance);
        } else {
            $stmt = $conn->prepare("
                SELECT *, (
                    6371 * ACOS(
                        COS(RADIANS(?)) * COS(RADIANS(latitude)) *
                        COS(RADIANS(longitude) - RADIANS(?)) +
                        SIN(RADIANS(?)) * SIN(RADIANS(latitude))
                    )
                ) AS distance
                FROM professionals
                HAVING distance <= ?
                ORDER BY distance ASC
            ");
            $stmt->bind_param("dddi", $user_lat, $user_lng, $user_lat, $max_distance);
        }
    } else {
        $city = $_POST['city'];
        $city_param = "%$city%";
        if ($specialization !== "") {
            $spec = "%$specialization%";
            $stmt = $conn->prepare("SELECT * FROM professionals WHERE location LIKE ? AND specialization LIKE ?");
            $stmt->bind_param("ss", $city_param, $spec);
        } else {
            $stmt = $conn->prepare("SELECT * FROM professionals WHERE location LIKE ?");
            $stmt->bind_param("s", $city_param);
        }
    }

    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $professionals[] = $row;
    }

    if (count($professionals) === 0) {
        $message = "לא נמצאו אנשי מקצוע מתאימים.";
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
    <title>חיפוש אנשי מקצוע</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f2f2f2; padding: 40px; direction: rtl; }
        .container { max-width: 800px; margin: auto; background: white; padding: 30px; border-radius: 12px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #007bff; margin-bottom: 25px; }
        label { font-weight: bold; }
        input, select, button {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border-radius: 6px;
            border: 1px solid #ccc;
        }
        .btn { background-color: #007bff; color: white; border: none; }
        .btn:hover { background-color: #0056b3; }
        .professional {
            border: 1px solid #ddd; border-radius: 8px; padding: 15px;
            margin-top: 15px; background-color: #f9f9f9;
        }
        .book-btn {
            display: inline-block;
            padding: 8px 16px;
            background-color: #28a745;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 10px;
        }
        .message {
            text-align: center;
            color: red;
            font-weight: bold;
        }
        .method-selector { margin-top: 10px; display: flex; gap: 15px; }
    </style>
</head>
<body>
<div class="container">
    <h2>חיפוש אנשי מקצוע</h2>

    <form method="POST" onsubmit="return validateSearch();">
        <label>תחום התמחות (אופציונלי):</label>
        <input type="text" name="specialization" placeholder="למשל: פסיכולוג, CBT, זוגי">

        <div class="method-selector">
            <label><input type="radio" name="search_method" value="location" checked onchange="toggleSearchMethod()"> לפי מיקום נוכחי</label>
            <label><input type="radio" name="search_method" value="city" onchange="toggleSearchMethod()"> לפי עיר</label>
        </div>

        <div id="locationFields">
            <button type="button" class="btn" onclick="getLocation()">📍 השתמש במיקום שלי</button>
            <input type="hidden" name="latitude" id="latitude">
            <input type="hidden" name="longitude" id="longitude">
        </div>

        <div id="cityFields" style="display: none;">
            <label>עיר:</label>
            <input type="text" name="city" placeholder="לדוגמה: חיפה">
        </div>

        <button type="submit" name="search" class="btn">🔍 חפש</button>
    </form>

    <?php if (!empty($message)): ?>
        <div class="message"><?= $message ?></div>
    <?php endif; ?>

    <?php foreach ($professionals as $pro): ?>
        <div class="professional">
            <strong>שם:</strong> <?= htmlspecialchars($pro['full_name']) ?><br>
            <strong>תחום:</strong> <?= htmlspecialchars($pro['specialization']) ?><br>
            <strong>מיקום:</strong> <?= htmlspecialchars($pro['location']) ?><br>
            <?php if (isset($pro['distance'])): ?>
                <strong>מרחק:</strong> <?= round($pro['distance'], 1) ?> ק"מ<br>
            <?php endif; ?>
            <a class="book-btn" href="book_appointment.php?professional_id=<?= $pro['id'] ?>">קבע תור</a>
        </div>
    <?php endforeach; ?>
</div>

<script>
function toggleSearchMethod() {
    const method = document.querySelector('input[name="search_method"]:checked').value;
    const locationFields = document.getElementById('locationFields');
    const cityFields = document.getElementById('cityFields');

    if (method === "location") {
        locationFields.style.display = "block";
        cityFields.style.display = "none";
        getLocation(); // ☑️ זיהוי מיקום מיידי
    } else {
        locationFields.style.display = "none";
        cityFields.style.display = "block";
    }
}


function getLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(pos) {
            document.getElementById("latitude").value = pos.coords.latitude;
            document.getElementById("longitude").value = pos.coords.longitude;
            alert("המיקום זוהה בהצלחה.");
        }, function() {
            alert("לא ניתן לזהות מיקום. בדוק הרשאות.");
        });
    } else {
        alert("המכשיר לא תומך בזיהוי מיקום.");
    }
}

function validateSearch() {
    const method = document.querySelector('input[name="search_method"]:checked').value;
    if (method === "location") {
        if (!document.getElementById("latitude").value || !document.getElementById("longitude").value) {
            alert("יש להשתמש במיקום לפני חיפוש.");
            return false;
        }
    } else {
        const city = document.querySelector('input[name="city"]').value.trim();
        if (city === "") {
            alert("יש להזין עיר.");
            return false;
        }
    }
    return true;
}
</script>
<?php include 'footer.php'; ?>

</body>
</html>
