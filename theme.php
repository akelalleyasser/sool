<?php
// =====================================================
// ملف التحكم بالوضع الفاتح/الداكن
// =====================================================

// بدء الجلسة إذا لم تكن موجودة
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// تعيين الوضع الافتراضي
if (!isset($_SESSION['theme'])) {
    $_SESSION['theme'] = 'dark'; // داكن افتراضياً
}

// تبديل الوضع
if (isset($_GET['toggle_theme'])) {
    $_SESSION['theme'] = ($_SESSION['theme'] === 'dark') ? 'light' : 'dark';
    header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
    exit;
}

$current_theme = $_SESSION['theme'];
?>
<style>
:root {
    /* الألوان الأساسية */
    --primary: #F7931A;
    --primary-light: #FFB347;
    
    <?php if ($current_theme === 'dark'): ?>
    /* ===== الوضع الداكن ===== */
    --bg-primary: #000000;
    --bg-secondary: #0a0a0a;
    --bg-card: rgba(20, 20, 20, 0.7);
    --bg-card-solid: #1a1a1a;
    --bg-input: rgba(0, 0, 0, 0.3);
    --text-primary: #FFFFFF;
    --text-secondary: #888888;
    --text-muted: #666666;
    --border-color: rgba(247, 147, 26, 0.15);
    --border-hover: rgba(247, 147, 26, 0.3);
    --shadow-color: rgba(0, 0, 0, 0.5);
    <?php else: ?>
    /* ===== الوضع الفاتح ===== */
    --bg-primary: #ffffff;
    --bg-secondary: #f5f5f5;
    --bg-card: rgba(255, 255, 255, 0.9);
    --bg-card-solid: #ffffff;
    --bg-input: #ffffff;
    --text-primary: #333333;
    --text-secondary: #666666;
    --text-muted: #999999;
    --border-color: rgba(247, 147, 26, 0.3);
    --border-hover: rgba(247, 147, 26, 0.5);
    --shadow-color: rgba(0, 0, 0, 0.1);
    <?php endif; ?>
}

/* تطبيق الألوان على العناصر الأساسية */
body {
    background: var(--bg-primary) !important;
    color: var(--text-primary) !important;
    transition: all 0.3s ease;
}

.card, .account-card, .info-card, .plan-card, .transfer-card, .withdraw-card, .deposit-card, .bottom-nav {
    background: var(--bg-card) !important;
    border-color: var(--border-color) !important;
}

input, select, textarea, .form-input, .form-select {
    background: var(--bg-input) !important;
    color: var(--text-primary) !important;
    border-color: var(--border-color) !important;
}

.text-secondary {
    color: var(--text-secondary) !important;
}

/* أزرار اللغة */
.lang-btn {
    background: var(--bg-card) !important;
    border-color: var(--border-color) !important;
    color: var(--text-secondary) !important;
}

.lang-btn.active {
    background: linear-gradient(135deg, var(--primary), var(--primary-light)) !important;
    color: <?php echo ($current_theme === 'dark') ? 'black' : 'white'; ?> !important;
}
</style>