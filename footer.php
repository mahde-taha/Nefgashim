<!-- footer.php -->
<style>
    body {
        padding-bottom: 65px;
        margin: 0;
        font-family: 'Segoe UI', Tahoma, sans-serif;
    }

   .main-footer {
    width: 100%;
    background-color: #2a7f62;
    color: white;
    height: 45px; /* ⬅️ יותר דק */
    line-height: 45px;
    position: fixed;
    bottom: 0;
    left: 0;
    z-index: 999;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 20px;
    box-shadow: 0 -2px 6px rgba(0,0,0,0.1);
    direction: rtl;
}


.translate-container #google_translate_element {
        transform: scale(0.5); /* מקטין את הכפתור */
        transform-origin: right center;
        margin-left: 10px;
    }

    .goog-te-gadget {
        font-family: Arial !important;
        font-size: 11px !important;
        color: #fff !important;
    }

    .goog-te-gadget img {
        vertical-align: middle;
        height: 16px !important;
    }

    .goog-te-gadget-simple {
        background-color:rgb(176, 185, 232) !important;
        border: 1px solid #ccc !important;
        border-radius: 6px !important;
        padding: 2px 6px !important;
    }

    .footer-right {
        direction: rtl;
        text-align: right;
        font-size: 14px;
        font-weight: normal;
    }
</style>

<div class="main-footer">
    <div class="footer-right">כל הזכויות שמורות © 2025 | נִפְגָּשִׁים</div>
    <div class="translate-container">
        <div id="google_translate_element"></div>
    </div>
</div>

<!-- Google Translate Loader -->
<script type="text/javascript">
    function googleTranslateElementInit() {
        new google.translate.TranslateElement({
            pageLanguage: 'he',
            includedLanguages: 'he,en,ar,ru',
            layout: google.translate.TranslateElement.InlineLayout.SIMPLE
        }, 'google_translate_element');
    }
</script>
<script src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>
