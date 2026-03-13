<?php
// =====================================================
// ملف الهيدر الموحد - نسخة منتظمة
// =====================================================

// بدء الجلسة إذا لم تكن موجودة
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// تضمين الملفات الأساسية
require_once 'config.php';
require_once 'auth.php';

// جلب عدد الإشعارات غير المقروءة
$unread_count = 0;
$unread_messages = 0;
$user = null;

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    
    // جلب بيانات المستخدم (إذا لم تكن موجودة)
    $user_sql = "SELECT * FROM users WHERE id = $user_id";
    $user_result = $conn->query($user_sql);
    if ($user_result && $user_result->num_rows > 0) {
        $user = $user_result->fetch_assoc();
    }
    
    // عدد الإشعارات
    $result = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE user_id = $user_id AND is_read = 0");
    if ($result) {
        $row = $result->fetch_assoc();
        $unread_count = $row['count'];
    }
    
    // عدد الرسائل غير المقروءة
    $result = $conn->query("SELECT COUNT(*) as count FROM messages WHERE receiver_id = $user_id AND is_read = 0");
    if ($result) {
        $row = $result->fetch_assoc();
        $unread_messages = $row['count'];
    }
}

$current_page = basename($_SERVER['PHP_SELF']);
$show_header_pages = ['dashboard.php']; // فقط الرئيسية
$show_header = in_array($current_page, $show_header_pages);
?>

<?php if ($show_header): ?>
<div class="top-header">
    <!-- القسم الأيسر: اللوغو واسم الموقع -->
    <div class="header-left">
        <img class="logo-img" src="https://i.ibb.co/v4sSPCZb/solana-sol-icon-svg-download-png-5795323.png" alt="SOL Logo">
        <span class="site-name">SOL</span>
    </div>
    
    <!-- القسم الأوسط: رقم الحساب وزر النسخ -->
    <div class="header-center">
        <?php if ($user): ?>
        <div class="account-badge">
            <i class="fas fa-id-card"></i>
            <span id="accountNumber"><?php echo $user['account_number']; ?></span>
        </div>
        <button class="copy-account-btn" onclick="copyAccountNumber()">
            <i class="fas fa-copy"></i> نسخ
        </button>
        <?php endif; ?>
    </div>
    
    <!-- القسم الأيمن: الأزرار (الدعم، الرسائل، الإشعارات) -->
    <div class="header-right">
        <!-- زر الدعم -->
        <a href="#" class="header-btn support-btn" onclick="openSupportModal(); return false;" title="الدعم الفني">
            <i class="fas fa-headset"></i>
        </a>
        
        <!-- زر الرسائل -->
        <a href="messages.php" class="header-btn messages-btn" title="الرسائل">
            <i class="fas fa-comment-dots"></i>
            <?php if ($unread_messages > 0): ?>
            <span class="badge messages-badge"><?php echo $unread_messages; ?></span>
            <?php endif; ?>
        </a>
        
        <!-- زر الإشعارات -->
        <a href="notifications.php" class="header-btn notification-btn" title="الإشعارات">
            <i class="fas fa-bell"></i>
            <?php if ($unread_count > 0): ?>
            <span class="badge notification-badge"><?php echo $unread_count; ?></span>
            <?php endif; ?>
        </a>
    </div>
</div>

<style>
/* أنماط الهيدر المنتظم */
.top-header {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 70px;
    background: #000000;
    border-bottom: 2px solid #F7931A;
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.5);
}

/* الأقسام الثلاثة */
.header-left, .header-center, .header-right {
    display: flex;
    align-items: center;
    gap: 10px;
}

/* القسم الأيسر - اللوغو */
.logo-img {
    width: 40px;
    height: 40px;
    border-radius: 10px;
}

.site-name {
    font-size: 1.3rem;
    font-weight: 700;
    background: linear-gradient(135deg, #F7931A, #FFB347);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

/* القسم الأوسط - رقم الحساب */
.account-badge {
    background: rgba(247, 147, 26, 0.15);
    border: 1px solid rgba(247, 147, 26, 0.3);
    border-radius: 30px;
    padding: 6px 12px;
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.9rem;
    font-weight: 600;
    color: #F7931A;
}

.copy-account-btn {
    background: linear-gradient(135deg, #F7931A, #FFB347);
    color: black;
    border: none;
    border-radius: 25px;
    padding: 6px 12px;
    font-size: 0.8rem;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 5px;
    box-shadow: 0 4px 8px rgba(247, 147, 26, 0.3);
    transition: all 0.3s;
}

.copy-account-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 12px rgba(247, 147, 26, 0.4);
}

/* القسم الأيمن - الأزرار */
.header-btn {
    width: 42px;
    height: 42px;
    background: #1a1a1a;
    border: 1px solid #F7931A;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #F7931A;
    text-decoration: none;
    transition: all 0.3s;
    position: relative;
}

.header-btn:hover {
    background: #F7931A;
    color: #000000;
    transform: scale(1.1);
}

.header-btn i {
    font-size: 18px;
}

/* البادجات */
.badge {
    position: absolute;
    top: -5px;
    right: -5px;
    min-width: 18px;
    height: 18px;
    border-radius: 50%;
    font-size: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    border: 2px solid #000000;
}

.notification-badge {
    background: #e74c3c;
    color: white;
}

.messages-badge {
    background: #4CAF50;
    color: white;
}

/* تعويض مسافة المحتوى */
.main-container {
    padding-top: 80px !important;
}

/* للشاشات الصغيرة */
@media (max-width: 768px) {
    .top-header {
        height: 60px;
        padding: 0 10px;
    }
    .main-container {
        padding-top: 70px !important;
    }
    .site-name {
        font-size: 1.1rem;
    }
    .account-badge {
        padding: 4px 8px;
        font-size: 0.8rem;
    }
    .copy-account-btn {
        padding: 4px 8px;
        font-size: 0.7rem;
    }
    .header-btn {
        width: 38px;
        height: 38px;
    }
}

@media (max-width: 480px) {
    .top-header {
        height: 55px;
    }
    .logo-img {
        width: 32px;
        height: 32px;
    }
    .site-name {
        font-size: 1rem;
    }
    .account-badge span {
        max-width: 60px;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .copy-account-btn span {
        display: none;
    }
    .copy-account-btn i {
        margin: 0;
    }
    .header-btn {
        width: 36px;
        height: 36px;
    }
    .main-container {
        padding-top: 65px !important;
    }
}
</style>

<script>
function copyAccountNumber() {
    const text = document.getElementById('accountNumber').textContent;
    navigator.clipboard.writeText(text).then(() => {
        showToast('تم نسخ رقم الحساب');
    }).catch(() => {
        showToast('فشل النسخ', 'error');
    });
}
</script>
<?php endif; ?>