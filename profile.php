<?php
session_start();
require_once 'connectToDB.php';
include 'navbar.php';

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

$email = $_SESSION['email'];

/* ---------- שליפת משתמש לפי אימייל (users ואז professionals) ---------- */
function getUserByEmail(mysqli $conn, string $email): array {
    $stmt = $conn->prepare("SELECT user_id AS id, full_name, image, 'users' AS src FROM users WHERE email=? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    if ($row) return $row;

    $stmt = $conn->prepare("SELECT id AS id, full_name, image, 'professionals' AS src FROM professionals WHERE email=? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();

    return $row ?: ['id'=>0,'full_name'=>'','image'=>null,'src'=>'users'];
}

$user      = getUserByEmail($conn, $email);
$user_id   = (int)$user['id'];
$full_name = $user['full_name'] ?? '';
$image     = $user['image'] ?: 'default.png';

/* ---------- FLASH ---------- */
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

/* ---------- מחיקת תמונה ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_image'])) {
    if (!empty($image) && $image !== 'default.png') {
        $path = __DIR__ . '/uploads/' . $image;
        if (is_file($path)) { @unlink($path); }

        $stmt = $conn->prepare("UPDATE users SET image=NULL WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("UPDATE professionals SET image=NULL WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->close();

        $_SESSION['flash'] = "התמונה נמחקה בהצלחה.";
    } else {
        $_SESSION['flash'] = "אין תמונה למחיקה.";
    }
    header("Location: profile.php");
    exit();
}

/* ---------- עדכון פרופיל ---------- */
/* ---------- עדכון פרופיל (שם/סיסמה/תמונה) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $newName     = isset($_POST['name']) ? trim($_POST['name']) : '';
    $newPassword = isset($_POST['password']) ? trim($_POST['password']) : '';

    $didImg = $didName = $didPwd = false;

    // 1) העלאת תמונה (אם קיימת)
    if (!empty($_FILES['image']['name'])) {
        $targetDir = __DIR__ . "/uploads/";
        if (!is_dir($targetDir)) { @mkdir($targetDir, 0775, true); }

        $origName  = basename($_FILES['image']['name']);
        $ext       = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowed   = ['jpg','jpeg','png','gif','webp'];
        $sizeOk    = $_FILES['image']['size'] <= 5 * 1024 * 1024; // 5MB
        $info      = @getimagesize($_FILES['image']['tmp_name']);

        if ($info === false || !in_array($ext, $allowed) || !$sizeOk) {
            $_SESSION['flash'] = "קובץ תמונה לא תקין (סוג/גודל).";
            header("Location: profile.php");
            exit();
        }

        $newFile    = uniqid("pfp_", true) . "." . $ext;
        $targetFile = $targetDir . $newFile;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
            // מחיקת ישנה אם לא ברירת מחדל
            if (!empty($image) && $image !== 'default.png') {
                $oldPath = __DIR__ . '/uploads/' . $image;
                if (is_file($oldPath)) { @unlink($oldPath); }
            }

            // עדכון בשתי הטבלאות (אם קיימים)
            $stmt = $conn->prepare("UPDATE users SET image=? WHERE email=?");
            $stmt->bind_param("ss", $newFile, $email);
            $stmt->execute(); $stmt->close();

            $stmt = $conn->prepare("UPDATE professionals SET image=? WHERE email=?");
            $stmt->bind_param("ss", $newFile, $email);
            $stmt->execute(); $stmt->close();

            $image = $newFile;
            $didImg = true;
        } else {
            $_SESSION['flash'] = "שגיאה בהעלאת התמונה.";
            header("Location: profile.php");
            exit();
        }
    }

    // 2) עדכון שם — רק אם באמת השתנה
    if ($newName !== '' && $newName !== $full_name) {
        $stmt = $conn->prepare("UPDATE users SET full_name=? WHERE email=?");
        $stmt->bind_param("ss", $newName, $email);
        $stmt->execute(); $stmt->close();

        $stmt = $conn->prepare("UPDATE professionals SET full_name=? WHERE email=?");
        $stmt->bind_param("ss", $newName, $email);
        $stmt->execute(); $stmt->close();

        $full_name = $newName;
        $didName = true;
    }

    // 3) עדכון סיסמה — רק אם לא ריקה
    if ($newPassword !== '') {
        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("UPDATE users SET password=? WHERE email=?");
        $stmt->bind_param("ss", $hashed, $email);
        $stmt->execute(); $stmt->close();

        $stmt = $conn->prepare("UPDATE professionals SET password=? WHERE email=?");
        $stmt->bind_param("ss", $hashed, $email);
        $stmt->execute(); $stmt->close();

        $didPwd = true;
    }

    // הודעת פלאש רק אם יש שינוי
    $msgs = [];
    if ($didImg)  $msgs[] = "התמונה עודכנה.";
    if ($didName) $msgs[] = "השם עודכן.";
    if ($didPwd)  $msgs[] = "הסיסמה עודכנה.";

    if (!empty($msgs)) {
        $_SESSION['flash'] = implode(' ', $msgs);
    } else {
        // אין שינוי -> בלי הודעה בכלל (או שים "לא בוצעו שינויים." אם אתה רוצה)
    $_SESSION['flash'] = "לא בוצעו שינויים.";
    }

    header("Location: profile.php");
    exit();
}

$imgFile     = $image ?: 'default.png';
$uploadsPath = __DIR__ . '/uploads/' . $imgFile;
if (is_file($uploadsPath)) {
    $imgUrl = 'uploads/' . basename($imgFile);
} else {
    $imgUrl = 'assets/default-profile.png'; 
}
?>
<!DOCTYPE html>
<html lang="he">
<head>
    <meta charset="UTF-8">
    <title>My Profile</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background:#f9f9f9; }

        .profile-container {
            max-width: 520px;
            margin: 80px auto 40px; /* نزول لتحت */
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            text-align: left;
        }
        .profile-container h2 { text-align: center; margin-bottom: 14px; }

        .pfp {
            width: 120px; height: 120px; border-radius: 50%;
            object-fit: cover; display: block; margin: 0 auto 10px;
            background:#f3f3f3; border:2px solid #e2e2e2;
        }

         .flash {
        position: relative;
        max-width: 520px;
        margin: 25px auto; 
        padding: 12px 16px;
        border-radius: 8px;
        font-weight: 600;
        text-align: center;
        transition: opacity .4s ease, transform .4s ease;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
}
        .flash.ok  { background:#e6f5f2; color:#0b7a5e; }
        .flash.err { background:#fde7ea; color:#b00020; }
        .flash.hidden { opacity: 0; transform: translateY(-10px); }

        .flash.ok  { background:#e6f5f2; color:#0b7a5e; }
        .flash.err { background:#fde7ea; color:#b00020; }
        .flash.hidden { opacity: 0; }

        .profile-container label {
            display:block; text-align:left; font-weight:600;
            margin:15px 0 6px; font-size:14px; color:#333;
        }
        .profile-container input[type="text"],
        .profile-container input[type="password"],
        .profile-container input[type="file"] {
            width:100%; padding:10px; border-radius:8px; border:1px solid #ccc;
            font-size:14px; box-sizing:border-box;
        }
        .profile-container .btn {
            background:#1d716e; color:white; padding:10px 20px; border:none;
            border-radius:8px; cursor:pointer; margin-top:18px; font-size:15px;
        }
        .profile-container .btn:hover { background:#155b57; }
        .btn-danger { background:#c62828; }
        .btn-danger:hover { background:#b71c1c; }
        .img-actions { text-align:center; }
    </style>
</head>
<body>

<?php if (!empty($flash)): ?>
    <div class="flash ok" id="flash"><?= htmlspecialchars($flash) ?></div>
<?php endif; ?>

<div class="profile-container">
    <h2>My Profile</h2>

    <img src="<?= htmlspecialchars($imgUrl) ?>" alt="" class="pfp">

    <div class="img-actions">
        <?php if ($image !== 'default.png' && is_file(__DIR__ . '/uploads/' . $image)): ?>
            <form method="POST" style="display:inline-block; margin-top:6px;">
                <button type="submit" name="delete_image" class="btn btn-danger" onclick="return confirm('למחוק את התמונה?');">
                    מחק תמונה
                </button>
            </form>
        <?php endif; ?>
    </div>

    <form method="POST" enctype="multipart/form-data" style="margin-top:18px;">
        <label for="name">Full Name:</label>
        <input type="text" id="name" name="name" value="<?= htmlspecialchars($full_name) ?>" placeholder="Full Name" required>

        <label for="password">New Password:</label>
        <input type="password" id="password" name="password" placeholder="New Password (optional)">

        <label for="image">Profile Picture:</label>
        <input type="file" id="image" name="image">

        <button type="submit" name="update_profile" class="btn">Update Profile</button>
    </form>
</div>

<?php include 'footer.php'; ?>

<?php if (!empty($flash)): ?>
<script>
setTimeout(() => {
  const el = document.getElementById('flash');
  if (!el) return;
  el.classList.add('hidden');
  setTimeout(() => el.remove(), 400);
}, 3000);
</script>
<?php endif; ?>
</body>
</html>
