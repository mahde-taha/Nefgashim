<?php
session_start();
require_once 'connectToDB.php';
require_once 'get_coordinates.php'; // מכיל את פונקציית OpenCage

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

$location = $_GET['location'] ?? '';
$professionals = [];

function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371; // בקילומטרים

    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    $distance = $earthRadius * $c;

    return $distance;
}

// שלב 1: נביא קואורדינטות מהכתובת שהוזנה
if (!empty($location)) {
    $coords = getCoordinatesFromAddress($location);

    if ($coords) {
        $userLat = $coords['lat'];
        $userLng = $coords['lng'];

        // שלב 2: נביא את אנשי המקצוע מהמסד
        $query = "SELECT * FROM professionals WHERE latitude IS NOT NULL AND longitude IS NOT NULL";
        $result = mysqli_query($conn, $query);

        while ($row = mysqli_fetch_assoc($result)) {
            $distance = calculateDistance($userLat, $userLng, $row['latitude'], $row['longitude']);
            if ($distance <= 30) { // סינון: רק בטווח של 30 ק"מ
                $row['distance'] = round($distance, 2);
                $professionals[] = $row;
            }
        }

        // מיון לפי מרחק
        usort($professionals, function($a, $b) {
            return $a['distance'] <=> $b['distance'];
        });

    } else {
        $error = "הכתובת לא נמצאה. נסה שנית.";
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
    <title>תוצאות חיפוש</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma;
            background-color: #f2f2f2;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 900px;
            margin: 100px auto 40px;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            margin-bottom: 25px;
        }

        .card {
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .card h3 {
            margin-top: 0;
        }

        .book-btn {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
        }

        .book-btn:hover {
            background-color: #218838;
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container">
    <h2>תוצאות חיפוש עבור: <?= htmlspecialchars($location) ?></h2>

    <?php if (isset($error)): ?>
        <p style="color: red;"><?= $error ?></p>

    <?php elseif (count($professionals) > 0): ?>
        <?php foreach ($professionals as $pro): ?>
            <div class="card">
                <h3><?= htmlspecialchars($pro['name']) ?></h3>
                <p><strong>תחום:</strong> <?= htmlspecialchars($pro['specialization']) ?></p>
                <p><strong>מיקום:</strong> <?= htmlspecialchars($pro['location']) ?></p>
                <p><strong>דירוג:</strong> <?= htmlspecialchars($pro['rating']) ?>/5</p>
                <p><strong>מרחק ממך:</strong> <?= $pro['distance'] ?> ק"מ</p>
                <a href="book_appointment.php?professional_id=<?= $pro['professionalID'] ?>" class="book-btn">הזמן תור</a>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>לא נמצאו אנשי מקצוע בטווח של 30 ק"מ.</p>
    <?php endif; ?>
</div>
<?php include 'footer.php'; ?>

</body>
</html>
