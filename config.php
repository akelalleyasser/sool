<?php
// =====================================================
// ملف التكوين الرئيسي - منصة SOL الاستثمارية
// =====================================================

// منع الوصول المباشر للملف
if (!defined('ACCESS_ALLOWED')) {
    define('ACCESS_ALLOWED', true);
}

// =====================================================
// إعدادات قاعدة البيانات
// =====================================================
define('DB_HOST', 'sql213.infinityfree.com');
define('DB_USER', 'if0_41180057');
define('DB_PASS', 'srpm3PPtyA');
define('DB_NAME', 'if0_41180057_sol');

// =====================================================
// إعدادات الموقع
// =====================================================
define('SITE_NAME', 'SOL');
define('SITE_URL', 'https://sol.kesug.com'); // تم التعديل للدومين الجديد
define('SITE_TIMEZONE', 'Asia/Damascus'); // توقيت سوريا

// =====================================================
// إعدادات الأمان
// =====================================================
define('HASH_COST', 12); // تكلفة تشفير bcrypt
define('SESSION_LIFETIME', 7200); // 2 ساعة
define('REMEMBER_ME_DAYS', 30); // تذكرني لمدة 30 يوم

// =====================================================
// إعدادات العملات والشبكات
// =====================================================
define('DEFAULT_CURRENCY', 'USDT');
define('MIN_DEPOSIT', 10); // الحد الأدنى للإيداع
define('MIN_WITHDRAWAL', 5); // الحد الأدنى للسحب
define('REFERRAL_PERCENT', 5); // نسبة أرباح الإحالات (5%)

// =====================================================
// رسوم الشبكات (بالدولار)
// =====================================================
$NETWORK_FEES = [
    'TRC20' => ['usdt' => 2.0, 'usdc' => 2.0],
    'BEP20' => ['usdt' => 1.0, 'usdc' => 1.0],
    'ERC20' => ['usdt' => 4.0, 'usdc' => 4.0]
];

// =====================================================
// تعيين المنطقة الزمنية
// =====================================================
date_default_timezone_set('Asia/Damascus');

// =====================================================
// إنشاء اتصال قاعدة البيانات
// =====================================================
function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // التحقق من الاتصال
    if ($conn->connect_error) {
        error_log("Connection failed: " . $conn->connect_error);
        die("عذراً، حدث خطأ في الاتصال بقاعدة البيانات");
    }
    
    // تعيين الترميز
    $conn->set_charset("utf8mb4");
    
    return $conn;
}

// =====================================================
// بدء الجلسة مع إعدادات مخصصة
// =====================================================
function startSecureSession() {
    // تعيين اسم الجلسة
    session_name('sol_session');
    
    // تعيين إعدادات الكوكي
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path' => '/',
        'domain' => '',
        'secure' => false, // true إذا كان HTTPS
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
    
    session_start();
    
    // تجديد معرف الجلسة كل ساعة
    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } else if (time() - $_SESSION['created'] > 3600) {
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    }
}

// بدء الجلسة
startSecureSession();

// =====================================================
// دوال مساعدة للمستخدم
// =====================================================

// التحقق من تسجيل الدخول
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// إعادة توجيه إذا لم يكن مسجل دخول
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }
}

// إعادة توجيه إذا كان مسجل دخول (لصفحات تسجيل الدخول)
function requireGuest() {
    if (isLoggedIn()) {
        header('Location: ' . SITE_URL . '/dashboard.php');
        exit;
    }
}

// =====================================================
// دوال تنسيق الأرقام والتواريخ
// =====================================================

// تنسيق المبلغ
function formatAmount($amount, $currency = 'USDT') {
    return number_format($amount, 2) . ' ' . $currency;
}

// تنسيق التاريخ
function formatDate($date, $format = 'Y-m-d H:i') {
    return date($format, strtotime($date));
}

// =====================================================
// دالة حساب الوقت المنقضي - النسخة النهائية
// =====================================================
function timeAgo($timestamp) {
    // تحويل النص إلى وقت
    $time = strtotime($timestamp);
    
    // الوقت الحالي بتوقيت الخادم
    $now = time();
    
    // الفرق بين توقيت الخادم وتوقيت سوريا (عدلناها لـ 3 بعد التجربة)
    $hours_diff = 3;
    
    // إضافة ساعات للتعويض عن فرق التوقيت
    $adjusted_time = $time + ($hours_diff * 3600);
    
    // حساب الفرق بعد التعديل
    $diff = $now - $adjusted_time;
    
    // إذا كان الفرق سالباً (يعني الإشعار في المستقبل) نعتبره الآن
    if ($diff < 0) {
        return 'الآن';
    }
    
    if ($diff < 60) {
        return 'الآن';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        if ($mins == 1) return 'منذ دقيقة';
        if ($mins == 2) return 'منذ دقيقتين';
        if ($mins >= 3 && $mins <= 10) return "منذ $mins دقائق";
        return "منذ $mins دقيقة";
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        if ($hours == 1) return 'منذ ساعة';
        if ($hours == 2) return 'منذ ساعتين';
        if ($hours >= 3 && $hours <= 10) return "منذ $hours ساعات";
        return "منذ $hours ساعة";
    } elseif ($diff < 2592000) {
        $days = floor($diff / 86400);
        if ($days == 1) return 'منذ يوم';
        if ($days == 2) return 'منذ يومين';
        if ($days >= 3 && $days <= 10) return "منذ $days أيام";
        return "منذ $days يوم";
    } else {
        return date('Y-m-d', $time);
    }
}

// =====================================================
// دوال إنشاء أكواد فريدة
// =====================================================

// إنشاء رقم حساب فريد
function generateAccountNumber($conn) {
    do {
        $number = 'S' . rand(1000, 9999);
        $check = $conn->query("SELECT id FROM users WHERE account_number = '$number'");
    } while ($check->num_rows > 0);
    
    return $number;
}

// إنشاء كود إحالة فريد
function generateReferralCode($conn) {
    do {
        $code = 'SOL' . rand(1000, 9999);
        $check = $conn->query("SELECT id FROM users WHERE referral_code = '$code'");
    } while ($check->num_rows > 0);
    
    return $code;
}

// إنشاء رقم تتبع للمعاملات
function generateTrackingNumber($conn) {
    do {
        $prefix = 'TR';
        $number = $prefix . rand(10000000, 99999999);
        $check = $conn->query("SELECT id FROM transactions WHERE tracking_number = '$number'");
    } while ($check->num_rows > 0);
    
    return $number;
}

// إنشاء رمز أمان
function generateSecurityCode() {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $code = 'SOL-';
    for ($i = 0; $i < 3; $i++) {
        for ($j = 0; $j < 4; $j++) {
            $code .= $chars[rand(0, strlen($chars) - 1)];
        }
        if ($i < 2) $code .= '-';
    }
    return $code;
}

// =====================================================
// دوال الإشعارات
// =====================================================

// إضافة إشعار جديد
function addNotification($conn, $user_id, $title, $message, $icon = 'fa-bell') {
    $title = $conn->real_escape_string($title);
    $message = $conn->real_escape_string($message);
    $icon = $conn->real_escape_string($icon);
    
    $sql = "INSERT INTO notifications (user_id, title, message, icon) 
            VALUES ($user_id, '$title', '$message', '$icon')";
    
    return $conn->query($sql);
}

// جلب عدد الإشعارات غير المقروءة
function getUnreadCount($conn, $user_id) {
    $result = $conn->query("SELECT COUNT(*) as count FROM notifications 
                            WHERE user_id = $user_id AND is_read = 0");
    $row = $result->fetch_assoc();
    return $row['count'];
}

// =====================================================
// دوال المعاملات
// =====================================================

// تسجيل معاملة جديدة
function addTransaction($conn, $user_id, $type, $amount, $fee = 0, $status = 'pending', $description = '', $tracking = null) {
    $total = $amount - $fee;
    $tracking = $tracking ?? generateTrackingNumber($conn);
    
    $sql = "INSERT INTO transactions (user_id, transaction_type, amount, fee, total_amount, status, description, tracking_number) 
            VALUES ($user_id, '$type', $amount, $fee, $total, '$status', '$description', '$tracking')";
    
    return $conn->query($sql);
}

// تحديث رصيد المستخدم
function updateUserBalance($conn, $user_id, $amount, $operation = 'add') {
    $op = ($operation === 'add') ? '+' : '-';
    $sql = "UPDATE users SET balance = balance $op $amount WHERE id = $user_id";
    return $conn->query($sql);
}

// =====================================================
// دوال نظام الإحالات المتطورة
// =====================================================

/**
 * معالجة مكافأة الإحالة عند اشتراك المدعو في خطة
 * @param object $conn اتصال قاعدة البيانات
 * @param int $user_id معرف المدعو
 * @param float $investment_amount مبلغ الاستثمار
 * @param string $plan_name اسم الخطة
 * @return bool نجاح أو فشل
 */
function processReferralBonus($conn, $user_id, $investment_amount, $plan_name) {
    // جلب بيانات المدعو
    $user_sql = "SELECT referred_by, full_name FROM users WHERE id = $user_id";
    $user_result = $conn->query($user_sql);
    
    if ($user_result->num_rows == 0) {
        return false;
    }
    
    $user = $user_result->fetch_assoc();
    
    // إذا لم يكن هناك محيل، نخرج
    if (empty($user['referred_by'])) {
        return false;
    }
    
    // البحث عن المحيل باستخدام كود الإحالة
    $referrer_sql = "SELECT id, full_name, referral_earnings FROM users WHERE referral_code = '{$user['referred_by']}'";
    $referrer_result = $conn->query($referrer_sql);
    
    if ($referrer_result->num_rows == 0) {
        return false;
    }
    
    $referrer = $referrer_result->fetch_assoc();
    $referrer_id = $referrer['id'];
    
    // حساب 5% من مبلغ الخطة
    $referral_bonus = $investment_amount * (REFERRAL_PERCENT / 100);
    
    // بدء المعاملة
    $conn->begin_transaction();
    
    try {
        // إضافة المكافأة للمحيل
        $conn->query("UPDATE users SET 
                     balance = balance + $referral_bonus, 
                     referral_earnings = referral_earnings + $referral_bonus 
                     WHERE id = $referrer_id");
        
        // تسجيل معاملة المكافأة
        $tracking_ref = 'REF' . date('Ymd') . rand(1000, 9999);
        $desc_ref = "🎉 مكافأة إحالة " . REFERRAL_PERCENT . "% من اشتراك {$user['full_name']} في خطة $plan_name";
        
        $conn->query("INSERT INTO transactions 
                     (user_id, transaction_type, amount, fee, total_amount, status, description, tracking_number) 
                     VALUES 
                     ($referrer_id, 'referral', $referral_bonus, 0, $referral_bonus, 'success', '$desc_ref', '$tracking_ref')");
        
        // إضافة إشعار للمحيل
        addNotification($conn, $referrer_id, '🎉 مكافأة إحالة', 
                       "مبروك! كسبت $referral_bonus USDT من اشتراك {$user['full_name']} في خطة $plan_name", 
                       'fa-gift');
        
        // تحديث عدد إحالات المحيل
        $conn->query("UPDATE users SET referral_count = referral_count + 1 WHERE id = $referrer_id");
        
        $conn->commit();
        return true;
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("خطأ في معالجة مكافأة الإحالة: " . $e->getMessage());
        return false;
    }
}

/**
 * إنشاء رابط الإحالة للمستخدم
 * @param string $referral_code كود الإحالة
 * @return string رابط الإحالة كامل
 */
function getReferralLink($referral_code) {
    return SITE_URL . '/register.php?ref=' . $referral_code;
}

// =====================================================
// دوال الأمان الإضافية
// =====================================================

// تنظيف المدخلات
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

// التحقق من صحة البريد الإلكتروني
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// التحقق من صحة رقم الهاتف
function isValidPhone($phone) {
    return preg_match('/^[\d\s\+\-]{10,}$/', $phone);
}

// توليد CSRF Token
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// التحقق من CSRF Token
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// =====================================================
// دوال الأرباح التلقائية
// =====================================================

// حساب الأرباح اليومية (للكرون جوب)
function calculateDailyProfits($conn) {
    $today = date('Y-m-d');
    
    // جلب جميع الخطط النشطة
    $plans = $conn->query("SELECT * FROM investment_plans WHERE status = 'active' AND days_left > 0");
    
    while ($plan = $plans->fetch_assoc()) {
        $user_id = $plan['user_id'];
        $plan_id = $plan['id'];
        $profit = $plan['daily_profit'];
        
        // التحقق من عدم إضافة ربح اليوم مسبقاً
        $check = $conn->query("SELECT id FROM investment_profits 
                               WHERE user_id = $user_id AND plan_id = $plan_id AND profit_date = '$today'");
        
        if ($check->num_rows == 0) {
            // إضافة الربح اليومي
            $conn->query("INSERT INTO investment_profits (user_id, plan_id, amount, profit_date) 
                         VALUES ($user_id, $plan_id, $profit, '$today')");
            
            // تحديث رصيد المستخدم
            $conn->query("UPDATE users SET balance = balance + $profit WHERE id = $user_id");
            
            // تحديث إجمالي الأرباح
            $conn->query("UPDATE users SET total_profit = total_profit + $profit WHERE id = $user_id");
            
            // تحديث الأرباح المعلقة
            $conn->query("UPDATE users SET pending_profit = pending_profit + $profit WHERE id = $user_id");
            
            // تسجيل المعاملة
            addTransaction($conn, $user_id, 'profit', $profit, 0, 'success', 'أرباح يومية من الخطة الاستثمارية');
            
            // إضافة إشعار
            addNotification($conn, $user_id, 'أرباح يومية', "تم إضافة $profit USDT أرباح من خطتك الاستثمارية", 'fa-chart-line');
            
            // تحديث الأيام المتبقية
            $new_days_left = $plan['days_left'] - 1;
            if ($new_days_left <= 0) {
                $conn->query("UPDATE investment_plans SET status = 'completed', days_left = 0 WHERE id = $plan_id");
            } else {
                $conn->query("UPDATE investment_plans SET days_left = $new_days_left WHERE id = $plan_id");
            }
        }
    }
    
    return true;
}

// =====================================================
// إنشاء الاتصال العالمي
// =====================================================
$conn = getDBConnection();

// تأكيد تعيين المنطقة الزمنية
date_default_timezone_set(SITE_TIMEZONE);

?>