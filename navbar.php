<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<style>
    .navbar {
    background-color: #2a7f62;
    padding: 15px 20px;
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: fixed;
    top: 0;
    right: 0;
    left: 0;
    width: 100%;
    z-index: 1000;
    direction: rtl;
    min-height: 20px; /* 👈 זה יוריד רק את הרקע הירוק */
}


    .navbar .links {
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
    }

    .navbar a {
        color: white;
        text-decoration: none;
        font-weight: bold;
        font-size: 14px;
    }

    .navbar a:hover {
        text-decoration: underline;
    }

    .logout-container {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .logout-btn {
        background-color: #dc3545;
        color: white;
        border: none;
        padding: 8px 14px;
        border-radius: 6px;
        cursor: pointer;
        font-size: 14px;
    }

    .logout-btn:hover {
        background-color: #c82333;
    }


</style>



<div class="navbar" style="display: flex; justify-content: space-between; align-items: center; direction: rtl; background-color: #2a7f62; padding: 10px;">

    <!-- קישורים לפי תפקיד -->
    <div class="links" style="display: flex; gap: 15px;">
        <?php
        // קישור לדף הבית לפי תפקיד
        if (!isset($_SESSION['email'])) {
            echo '<a href="index.php">דף הבית</a>';
        } elseif (isset($_SESSION['is_admin']) && $_SESSION['is_admin']) {
            echo '<a href="admin.php">דף הבית</a>';
        } elseif (isset($_SESSION['is_professional']) && $_SESSION['is_professional'] == 1) {
            echo '<a href="dashboard_professional.php">דף הבית</a>';
        } else {
            echo '<a href="index.php">דף הבית</a>';
        }
        ?>

        <?php if (!isset($_SESSION['email'])): ?>
            <a href="login.php">התחברות</a>
            <a href="signup.php">הרשמה</a>

        <?php elseif (isset($_SESSION['is_admin']) && $_SESSION['is_admin']): ?>
            <a href="admin.php">ניהול ראשי</a>
            <a href="add_article.php">הוספת מאמר</a>
            <a href="manage_articles.php">ניהול מאמרים</a>
            <a href="add_professional.php">הוספת איש מקצוע</a>
            <a href="professionals.php">אנשי מקצוע</a>
            <a href="showfeedbacks.php">כל המשובים</a>
            <a href="admin_contact.php">טיפול בצור קשר</a>

        <?php elseif (isset($_SESSION['is_professional']) && $_SESSION['is_professional'] == 1): ?>
            <a href="appointments_professional.php">התורים שלי</a>
            <a href="articles.php">מאמרים</a>
            <a href="showfeedbacks.php">כל המשובים</a>
            <a href="professionals.php">אנשי מקצוע</a>
            <a href="edit_availability.php">שעות העבודה</a>
            <a href="chat_list.php">צ'אט</a>


        <?php else: ?>
            <a href="appointments_list.php">התורים שלי</a>
            <a href="articles.php">מאמרים</a>
            <a href="feedback.php">השאר משוב</a>
            <a href="showfeedbacks.php">כל המשובים</a>
            <a href="professionals.php">אנשי מקצוע</a>
            <a href="search_appointments.php">הזמן תור לפי מיקומך</a>
            <a href="contact.php">צור קשר</a>
            <a href="profile.php">פרופיל שלי</a>

        <?php endif; ?>
    </div>

    <!-- כפתור התנתק -->
    <div class="logout-container">
        <?php if (isset($_SESSION['email'])): ?>
            <a href="logout.php" >התנתק</a>
        <?php endif; ?>
    </div>

</div>
