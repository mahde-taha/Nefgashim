<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $to = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);
    $message = trim($_POST['reply_message']);
    $subject = "תשובה מהצוות - נפגשים";

    // אם לא תקין - עצור
    if (!$to || empty($message)) {
        echo "<script>alert('פרטי השליחה אינם תקינים'); window.history.back();</script>";
        exit;
    }

    // לוגו מעוצב
    $logo_url = "https://i.ibb.co/XfstQBm8/db1cbdb923454254ba37a7cc5396668c-free.png";

    // תוכן המייל המעוצב
    $body = "
    <html>
    <body style='font-family:Arial, sans-serif; background:#f9f9f9; padding:20px; direction:rtl;'>
      <div style='max-width:600px; margin:auto; background:white; border-radius:12px; box-shadow:0 0 10px rgba(0,0,0,0.1); overflow:hidden;'>
        <div style='text-align:center; background:#007bff; padding:20px;'>
          <img src='$logo_url' alt='Nefgashim Logo' style='max-height:100px; border-radius:8px;'>
        </div>
        <div style='padding:30px;'>
          <h2 style='color:#333;'>שלום,</h2>
          <p style='font-size:16px; color:#555;'>תודה על פנייתך לצוות <strong>נפגשים</strong>.</p>
          <p style='font-size:16px; color:#555;'>להלן תשובתנו:</p>
          <div style='border:1px solid #ddd; padding:15px; margin:20px 0; background:#f8f8f8; border-radius:8px;'>
            " . nl2br(htmlspecialchars($message)) . "
          </div>
          <p style='font-size:14px; color:#888;'>נשמח לעמוד לרשותך בכל שאלה נוספת.</p>
        </div>
        <div style='text-align:center; background:#f1f1f1; padding:15px; color:#777; font-size:13px;'>
          © כל הזכויות שמורות - נפגשים
        </div>
      </div>
    </body>
    </html>
    ";

    // כותרות
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: Nefgashim Team <no-reply@nefgashim.com>\r\n";

    // שליחה
    if (mail($to, $subject, $body, $headers)) {
        echo "<script>alert('המייל נשלח בהצלחה'); window.history.back();</script>";
    } else {
        echo "<script>alert('שגיאה בשליחת המייל'); window.history.back();</script>";
    }
} else {
    header("Location: admin_contact.php");
    exit;
}
?>
