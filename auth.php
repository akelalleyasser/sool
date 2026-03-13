<?php
// =====================================================
// ملف التحقق من تسجيل الدخول والصلاحيات
// =====================================================

// منع الوصول المباشر
if (!defined('ACCESS_ALLOWED')) {
    define('ACCESS_ALLOWED', true);
}

// تضمين ملف التكوين
require_once __DIR__ . '/config.php';

// =====================================================
// دوال تسجيل الدخول والتسجيل
// =====================================================

/**
 * تسجيل دخول المستخدم
 * @param string $email البريد الإلكتروني
 * @param string $password كلمة المرور
 * @param bool $remember تذكرني
 * @return array نتيجة العملية
 */
function loginUser($email, $password, $remember = false) {
    global $conn;
    
    $email = $conn->real_escape_string($email);
    
    // البحث عن المستخدم
    $sql = "SELECT * FROM users WHERE email = '$email' AND is_active = 1";
    $result = $conn->query($sql);
    
    if ($result->num_rows == 0) {
        return ['success' => false, 'message' => 'البريد الإلكتروني غير مسجل'];
    }
    
    $user = $result->fetch_assoc();
    
    // التحقق من كلمة المرور
    if (!password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'كلمة المرور غير صحيحة'];
    }
    
    // تحديث آخر تسجيل دخول
    $conn->query("UPDATE users SET last_login = NOW() WHERE id = {$user['id']}");
    
    // حفظ بيانات الجلسة
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['account_number'] = $user['account_number'];
    $_SESSION['referral_code'] = $user['referral_code'];
    $_SESSION['login_time'] = time();
    
    // تذكرني
    if ($remember) {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
        
        setcookie('remember_token', $token, time() + (86400 * 30), '/', '', false, true);
        
        $conn->query("UPDATE users SET remember_token = '$token' WHERE id = {$user['id']}");
        
        // تسجيل الجلسة
        $session_token = session_id();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $conn->query("INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent, expires_at) 
                     VALUES ({$user['id']}, '$session_token', '$ip', '$user_agent', '$expires')");
    }
    
    // إضافة إشعار تسجيل الدخول
    addNotification($conn, $user['id'], 'تسجيل دخول جديد', 'تم تسجيل الدخول بنجاح', 'fa-sign-in-alt');
    
    return ['success' => true, 'message' => 'تم تسجيل الدخول بنجاح', 'user' => $user];
}

/**
 * تسجيل مستخدم جديد
 * @param array $data بيانات المستخدم
 * @return array نتيجة العملية
 */
function registerUser($data) {
    global $conn;
    
    $full_name = $conn->real_escape_string($data['full_name']);
    $email = $conn->real_escape_string($data['email']);
    $phone = $conn->real_escape_string($data['phone']);
    $password = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => HASH_COST]);
    $invite_code = isset($data['invite_code']) ? $conn->real_escape_string($data['invite_code']) : null;
    
    // التحقق من وجود البريد الإلكتروني
    $check = $conn->query("SELECT id FROM users WHERE email = '$email'");
    if ($check->num_rows > 0) {
        return ['success' => false, 'message' => 'البريد الإلكتروني مسجل مسبقاً'];
    }
    
    // التحقق من وجود رقم الهاتف
    $check = $conn->query("SELECT id FROM users WHERE phone = '$phone'");
    if ($check->num_rows > 0) {
        return ['success' => false, 'message' => 'رقم الهاتف مسجل مسبقاً'];
    }
    
    // إنشاء رقم حساب فريد
    $account_number = generateAccountNumber($conn);
    
    // إنشاء كود إحالة فريد
    $referral_code = generateReferralCode($conn);
    
    // إنشاء رمز أمان
    $security_code = generateSecurityCode();
    
    // معالجة كود الدعوة
    $referred_by = null;
    $referrer_id = null;
    
    if ($invite_code) {
        $referrer = $conn->query("SELECT id FROM users WHERE referral_code = '$invite_code'")->fetch_assoc();
        if ($referrer) {
            $referred_by = $invite_code;
            $referrer_id = $referrer['id'];
        }
    }
    
    // بدء المعاملة
    $conn->begin_transaction();
    
    try {
        // إدراج المستخدم الجديد
        $sql = "INSERT INTO users (full_name, email, phone, password, account_number, referral_code, referred_by, security_code) 
                VALUES ('$full_name', '$email', '$phone', '$password', '$account_number', '$referral_code', " . 
                ($referred_by ? "'$referred_by'" : "NULL") . ", '$security_code')";
        
        if (!$conn->query($sql)) {
            throw new Exception($conn->error);
        }
        
        $user_id = $conn->insert_id;
        
        // إنشاء إعدادات المستخدم
        $conn->query("INSERT INTO user_settings (user_id) VALUES ($user_id)");
        
        // إذا كان هناك كود دعوة، تحديث إحصائيات المُحيل
        if ($referred_by && $referrer_id) {
            $conn->query("UPDATE users SET referral_count = referral_count + 1 WHERE id = $referrer_id");
            
            // إضافة إشعار للمُحيل
            addNotification($conn, $referrer_id, 'إحالة جديدة', "قام $full_name بالتسجيل باستخدام كود إحالتك", 'fa-gift');
        }
        
        // إضافة إشعار ترحيبي
        addNotification($conn, $user_id, 'مرحباً بك في SOL', "تم إنشاء حسابك بنجاح. رقم حسابك: $account_number", 'fa-hand-wave');
        
        $conn->commit();
        
        return [
            'success' => true, 
            'message' => 'تم إنشاء الحساب بنجاح',
            'account_number' => $account_number,
            'referral_code' => $referral_code
        ];
        
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => 'حدث خطأ: ' . $e->getMessage()];
    }
}

/**
 * تسجيل الدخول بالرمز السري
 * @param string $secret_code الرمز السري
 * @return array نتيجة العملية
 */
function loginWithSecretCode($secret_code) {
    global $conn;
    
    $secret_code = $conn->real_escape_string($secret_code);
    
    // البحث عن المستخدم (الرمز السري موجود في حقل security_code)
    $sql = "SELECT * FROM users WHERE security_code = '$secret_code' AND is_active = 1";
    $result = $conn->query($sql);
    
    if ($result->num_rows == 0) {
        return ['success' => false, 'message' => 'الرمز السري غير صحيح'];
    }
    
    $user = $result->fetch_assoc();
    
    // تحديث آخر تسجيل دخول
    $conn->query("UPDATE users SET last_login = NOW() WHERE id = {$user['id']}");
    
    // حفظ بيانات الجلسة
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['account_number'] = $user['account_number'];
    $_SESSION['referral_code'] = $user['referral_code'];
    $_SESSION['login_time'] = time();
    
    // إضافة إشعار
    addNotification($conn, $user['id'], 'تسجيل دخول جديد', 'تم تسجيل الدخول باستخدام الرمز السري', 'fa-lock');
    
    return ['success' => true, 'message' => 'تم التحقق بنجاح', 'user' => $user];
}

/**
 * تسجيل الخروج
 */
function logoutUser() {
    global $conn;
    
    if (isset($_SESSION['user_id'])) {
        // حذف جلسة المستخدم من قاعدة البيانات
        $session_token = session_id();
        $conn->query("DELETE FROM user_sessions WHERE session_token = '$session_token'");
    }
    
    // مسح جميع متغيرات الجلسة
    $_SESSION = array();
    
    // إتلاف الجلسة
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
    
    // حذف كوكي التذكر
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', time() - 3600, '/');
    }
}

/**
 * التحقق من تذكرني (Remember Me)
 */
function checkRememberMe() {
    global $conn;
    
    if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
        $token = $conn->real_escape_string($_COOKIE['remember_token']);
        
        $result = $conn->query("SELECT * FROM users WHERE remember_token = '$token' AND is_active = 1");
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['account_number'] = $user['account_number'];
            $_SESSION['referral_code'] = $user['referral_code'];
            $_SESSION['login_time'] = time();
            
            return true;
        }
    }
    
    return false;
}

// =====================================================
// دوال جلب بيانات المستخدم
// =====================================================

/**
 * جلب بيانات المستخدم الحالي
 * @return array|null بيانات المستخدم أو null
 */
function getCurrentUser() {
    global $conn;
    
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    $user_id = $_SESSION['user_id'];
    $result = $conn->query("SELECT * FROM users WHERE id = $user_id");
    
    if ($result->num_rows == 0) {
        logoutUser();
        return null;
    }
    
    return $result->fetch_assoc();
}

/**
 * جلب بيانات مستخدم بالرقم
 * @param int $user_id معرف المستخدم
 * @return array|null بيانات المستخدم
 */
function getUserById($user_id) {
    global $conn;
    
    $user_id = intval($user_id);
    $result = $conn->query("SELECT * FROM users WHERE id = $user_id");
    
    return $result->num_rows > 0 ? $result->fetch_assoc() : null;
}

/**
 * جلب بيانات مستخدم برقم الحساب
 * @param string $account_number رقم الحساب
 * @return array|null بيانات المستخدم
 */
function getUserByAccount($account_number) {
    global $conn;
    
    $account_number = $conn->real_escape_string($account_number);
    $result = $conn->query("SELECT * FROM users WHERE account_number = '$account_number'");
    
    return $result->num_rows > 0 ? $result->fetch_assoc() : null;
}

// =====================================================
// دوال التحديث
// =====================================================

/**
 * تحديث كلمة المرور
 * @param int $user_id معرف المستخدم
 * @param string $old_password كلمة المرور القديمة
 * @param string $new_password كلمة المرور الجديدة
 * @return array نتيجة العملية
 */
function updatePassword($user_id, $old_password, $new_password) {
    global $conn;
    
    $user = getUserById($user_id);
    
    if (!$user) {
        return ['success' => false, 'message' => 'المستخدم غير موجود'];
    }
    
    if (!password_verify($old_password, $user['password'])) {
        return ['success' => false, 'message' => 'كلمة المرور القديمة غير صحيحة'];
    }
    
    $new_hash = password_hash($new_password, PASSWORD_BCRYPT, ['cost' => HASH_COST]);
    
    $conn->query("UPDATE users SET password = '$new_hash' WHERE id = $user_id");
    
    addNotification($conn, $user_id, 'تحديث كلمة المرور', 'تم تغيير كلمة المرور بنجاح', 'fa-key');
    
    return ['success' => true, 'message' => 'تم تحديث كلمة المرور بنجاح'];
}

/**
 * تحديث رمز الأمان
 * @param int $user_id معرف المستخدم
 * @return string الرمز الجديد
 */
function regenerateSecurityCode($user_id) {
    global $conn;
    
    $new_code = generateSecurityCode();
    $conn->query("UPDATE users SET security_code = '$new_code' WHERE id = $user_id");
    
    addNotification($conn, $user_id, 'تحديث رمز الأمان', 'تم تجديد رمز الأمان بنجاح', 'fa-shield-alt');
    
    return $new_code;
}

/**
 * تحديث البيانات الشخصية
 * @param int $user_id معرف المستخدم
 * @param array $data البيانات الجديدة
 * @return array نتيجة العملية
 */
function updateProfile($user_id, $data) {
    global $conn;
    
    $updates = [];
    
    if (isset($data['full_name'])) {
        $full_name = $conn->real_escape_string($data['full_name']);
        $updates[] = "full_name = '$full_name'";
    }
    
    if (isset($data['phone'])) {
        $phone = $conn->real_escape_string($data['phone']);
        $updates[] = "phone = '$phone'";
    }
    
    if (empty($updates)) {
        return ['success' => false, 'message' => 'لا توجد بيانات للتحديث'];
    }
    
    $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = $user_id";
    
    if ($conn->query($sql)) {
        addNotification($conn, $user_id, 'تحديث البيانات', 'تم تحديث بياناتك الشخصية بنجاح', 'fa-user');
        return ['success' => true, 'message' => 'تم تحديث البيانات بنجاح'];
    }
    
    return ['success' => false, 'message' => 'حدث خطأ: ' . $conn->error];
}

// =====================================================
// التحقق من تذكرني عند بدء الصفحة
// =====================================================
checkRememberMe();

?>