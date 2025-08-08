<?php
session_start();
require_once 'connectToDB.php';
include 'navbar.php';

$sql = "SELECT id, full_name, specialization, location, availability, image, email FROM professionals";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="he">
<head>
    <meta charset="UTF-8">
    <title>אנשי מקצוע</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f5f5f5;
            padding: 80px 20px 40px;
            margin: 0;
        }

        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
        }

        .card-container {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 20px;
            max-width: 1200px;
            margin: auto;
        }

        .card {
            background: white;
            width: 300px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            padding: 20px;
            box-sizing: border-box;
            transition: transform 0.2s ease;
            text-decoration: none;
            color: inherit;
            position: relative;
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .card img {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-radius: 6px;
        }

        .card h3 {
            margin-top: 15px;
            margin-bottom: 10px;
            color: #007bff;
        }

        .card p {
            margin: 5px 0;
            color: #555;
        }

        .chat-button {
            display: inline-block;
            margin-top: 10px;
            padding: 8px 15px;
            background-color: #28a745;
            color: white;
            border-radius: 5px;
            text-decoration: none;
        }

        .no-data {
            text-align: center;
            color: gray;
            font-size: 18px;
            margin-top: 50px;
        }
    </style>
</head>
<body>

<h2>אנשי מקצוע</h2>

<div class="card-container">
    <?php if ($result && mysqli_num_rows($result) > 0): ?>
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <a href="professional_profile.php?id=<?= $row['id'] ?>" style="text-decoration: none; color: inherit;">
                <div class="card">
                    <img src="uploads/<?= htmlspecialchars($row['image']) ?>" alt="Professional Image">
                    <h3><?= htmlspecialchars($row['full_name']) ?></h3>
                    <p><strong>תחום:</strong> <?= htmlspecialchars($row['specialization']) ?></p>
                    <p><strong>מיקום:</strong> <?= htmlspecialchars($row['location']) ?></p>
                    <p><strong>זמינות:</strong> <?= nl2br(htmlspecialchars($row['availability'])) ?></p>
                    <a class="chat-button" href="chat.php?with=<?= urlencode($row['email']) ?>">צ'אט</a>
                </div>
            </a>
        <?php endwhile; ?>
    <?php else: ?>
        <p class="no-data">לא נמצאו אנשי מקצוע.</p>
    <?php endif; ?>
</div>


<?php include 'footer.php'; ?>
</body>
</html>
