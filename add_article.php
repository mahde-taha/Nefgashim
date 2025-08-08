<?php
session_start();
require_once 'connectToDB.php';

if (!isset($_SESSION['email']) || !isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header("Location: login.php");
    exit();
}

$message = "";
$alert_class = "success";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title   = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $author  = trim($_POST['author'] ?? '');
    $published_at = date('Y-m-d H:i:s');

    if ($title === '' || $content === '' || $author === '') {
        $message = "אנא מלא/י את כל השדות.";
        $alert_class = "error";
    } else {
        $stmt = $conn->prepare("INSERT INTO articles (title, content, author, published_at) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $title, $content, $author, $published_at);
        if ($stmt->execute()) {
            $message = "המאמר נוסף בהצלחה!";
            $alert_class = "success";
        } else {
            $message = "אירעה שגיאה בעת הוספת המאמר.";
            $alert_class = "error";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="he" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title>הוספת מאמר</title>
  <style>
    :root{
      --primary:#1d716e; --primary-700:#155b57; --primary-50:#eaf4f3;
      --bg:#f5f6f6; --surface:#fff; --text:#1f2937; --muted:#6b7280;
      --success:#0b7a5e; --success-bg:#e6f5f2; --error:#b00020; --error-bg:#fde7ea;
      --border:#e5e7eb; --radius:14px; --shadow:0 10px 24px rgba(0,0,0,.06);
      --font:'Segoe UI', Tahoma, sans-serif;
    }
    *{box-sizing:border-box} html,body{height:100%}
    body{margin:0;background:var(--bg);color:var(--text);font-family:var(--font);line-height:1.5}
    .card{max-width:520px;background:var(--surface);margin:28px auto;padding:28px;border-radius:var(--radius);box-shadow:var(--shadow)}
    .h2{margin:0 0 14px;font-weight:800;font-size:28px;text-align:center}
    .label{display:block;margin:14px 0 6px;font-weight:600;color:#374151}
    .input, textarea{width:100%;padding:12px;border:1px solid var(--border);border-radius:10px;background:#fff;font-size:15px}
    .input:focus, textarea:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px rgba(29,113,110,.15)}
    .btn{display:inline-block;border:0;cursor:pointer;padding:11px 18px;border-radius:10px;background:var(--primary);color:#fff;font-weight:600;font-size:15px;transition:transform .05s, background .2s, box-shadow .2s;box-shadow:0 2px 6px rgba(29,113,110,.25)}
    .btn:hover{background:var(--primary-700)} .btn.block{width:100%}
    .alert{position:fixed;left:50%;transform:translateX(-50%);top:70px;z-index:9999;width:clamp(280px,92vw,720px);padding:12px 16px;border-radius:12px;font-weight:700;text-align:center;box-shadow:var(--shadow);transition:opacity .35s, transform .35s}
    .alert.success{background:var(--success-bg);color:var(--success)}
    .alert.error{background:var(--error-bg);color:var(--error)}
    .alert.hide{opacity:0;transform:translate(-50%,-10px)}
  </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<?php if (!empty($message)): ?>
  <div class="alert <?= $alert_class ?>" id="flash"><?= htmlspecialchars($message) ?></div>
  <script>
    setTimeout(()=>{const el=document.getElementById('flash'); if(el){ el.classList.add('hide'); setTimeout(()=>el.remove(),350); }},3000);
  </script>
<?php endif; ?>

<div class="card" style="margin-top:100px">
  <h2 class="h2">הוספת מאמר חדש</h2>

  <form method="POST" autocomplete="off">
    <label class="label" for="title">כותרת</label>
    <input class="input" type="text" id="title" name="title" required>

    <label class="label" for="content">תוכן</label>
    <textarea class="" id="content" name="content" rows="8" required></textarea>

    <label class="label" for="author">שם הכותב</label>
    <input class="input" type="text" id="author" name="author" required>

    <button class="btn block" type="submit">פרסם מאמר</button>
  </form>
</div>

<?php include 'footer.php'; ?>
</body>
</html>
