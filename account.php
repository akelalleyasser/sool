<?php
// =====================================================
// صفحة حسابي - إدارة الملف الشخصي + KYC + أمان الحساب
// =====================================================

define('ACCESS_ALLOWED', true);
require_once 'config.php';
require_once 'auth.php';

// التحقق من تسجيل الدخول
requireLogin();

// جلب بيانات المستخدم الحالي
$user = getCurrentUser();

if (!$user) {
    logoutUser();
    header('Location: login.php');
    exit;
}

$user_id = $user['id'];

// جلب إعدادات المستخدم
$settings_sql = "SELECT * FROM user_settings WHERE user_id = $user_id";
$settings_result = $conn->query($settings_sql);
$settings = $settings_result->fetch_assoc();

if (!$settings) {
    $conn->query("INSERT INTO user_settings (user_id) VALUES ($user_id)");
    $settings = ['email_notifications' => 1, 'two_factor_enabled' => 0];
}

// جلب حالة KYC
$kyc_sql = "SELECT * FROM kyc_requests WHERE user_id = $user_id";
$kyc_result = $conn->query($kyc_sql);
$kyc = $kyc_result->fetch_assoc();

// إذا لم يكن لدى المستخدم رمز سري، نقوم بإنشائه
if (empty($user['secret_login_code'])) {
    // إنشاء رمز سري فريد: S + 7 أرقام عشوائية
    do {
        $secret = 'S' . rand(1000000, 9999999);
        $check = $conn->query("SELECT id FROM users WHERE secret_login_code = '$secret'");
    } while ($check->num_rows > 0);
    
    $conn->query("UPDATE users SET secret_login_code = '$secret' WHERE id = $user_id");
    $user['secret_login_code'] = $secret;
}

// معالجة طلبات AJAX
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    header('Content-Type: application/json');
    
    // تحديث البيانات الشخصية
    if (isset($_POST['update_profile'])) {
        $full_name = $conn->real_escape_string($_POST['full_name'] ?? '');
        $phone = $conn->real_escape_string($_POST['phone'] ?? '');
        
        if (empty($full_name) || empty($phone)) {
            echo json_encode(['success' => false, 'message' => 'جميع الحقول مطلوبة']);
            exit;
        }
        
        $result = updateProfile($user_id, [
            'full_name' => $full_name,
            'phone' => $phone
        ]);
        
        echo json_encode($result);
        exit;
    }
    
    // تغيير كلمة المرور (بالطريقة العادية)
    if (isset($_POST['change_password'])) {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        
        if (empty($current) || empty($new) || empty($confirm)) {
            echo json_encode(['success' => false, 'message' => 'جميع الحقول مطلوبة']);
            exit;
        }
        
        if ($new !== $confirm) {
            echo json_encode(['success' => false, 'message' => 'كلمتا المرور غير متطابقتين']);
            exit;
        }
        
        if (strlen($new) < 6) {
            echo json_encode(['success' => false, 'message' => 'كلمة المرور يجب أن تكون 6 أحرف على الأقل']);
            exit;
        }
        
        // التحقق من كلمة المرور القديمة
        if (!password_verify($current, $user['password'])) {
            echo json_encode(['success' => false, 'message' => 'كلمة المرور القديمة غير صحيحة']);
            exit;
        }
        
        $new_hash = password_hash($new, PASSWORD_BCRYPT);
        $conn->query("UPDATE users SET password = '$new_hash' WHERE id = $user_id");
        
        addNotification($conn, $user_id, 'تحديث كلمة المرور', 'تم تغيير كلمة المرور بنجاح', 'fa-key');
        
        echo json_encode(['success' => true, 'message' => 'تم تحديث كلمة المرور بنجاح']);
        exit;
    }
    
    // تغيير كلمة المرور باستخدام الرمز السري
    if (isset($_POST['reset_with_secret'])) {
        $secret = $_POST['secret_code'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        
        if (empty($secret) || empty($new) || empty($confirm)) {
            echo json_encode(['success' => false, 'message' => 'جميع الحقول مطلوبة']);
            exit;
        }
        
        if ($new !== $confirm) {
            echo json_encode(['success' => false, 'message' => 'كلمتا المرور غير متطابقتين']);
            exit;
        }
        
        if (strlen($new) < 6) {
            echo json_encode(['success' => false, 'message' => 'كلمة المرور يجب أن تكون 6 أحرف على الأقل']);
            exit;
        }
        
        // التحقق من الرمز السري
        if ($secret !== $user['secret_login_code']) {
            echo json_encode(['success' => false, 'message' => 'الرمز السري غير صحيح']);
            exit;
        }
        
        $new_hash = password_hash($new, PASSWORD_BCRYPT);
        $conn->query("UPDATE users SET password = '$new_hash' WHERE id = $user_id");
        
        addNotification($conn, $user_id, 'تحديث كلمة المرور', 'تم تغيير كلمة المرور باستخدام الرمز السري', 'fa-key');
        
        echo json_encode(['success' => true, 'message' => 'تم تحديث كلمة المرور بنجاح']);
        exit;
    }
    
    echo json_encode(['success' => false, 'message' => 'طلب غير صحيح']);
    exit;
}

// جلب عدد الإشعارات غير المقروءة
$unread_count = getUnreadCount($conn, $user_id);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>حسابي - SOL</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Tajawal', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #000000 0%, #0a0a0a 100%);
            min-height: 100vh;
            color: white;
            position: relative;
            overflow-x: hidden;
            padding-top: 20px; /* تعويض الهيدر المحذوف */
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 20% 50%, rgba(247, 147, 26, 0.03) 0%, transparent 50%),
                        radial-gradient(circle at 80% 80%, rgba(247, 147, 26, 0.03) 0%, transparent 50%);
            pointer-events: none;
            z-index: 0;
        }

        .main-container {
            position: relative;
            z-index: 1;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px 15px 80px;
        }

        .page-title {
            text-align: center;
            margin-bottom: 30px;
        }

        .page-title h1 {
            font-size: 42px;
            font-weight: 900;
            background: linear-gradient(135deg, #F7931A, #FFB347);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 5px;
        }

        .page-title p {
            color: #888;
            font-size: 16px;
        }

        .account-card {
            background: rgba(20, 20, 20, 0.7);
            backdrop-filter: blur(15px);
            border-radius: 28px;
            border: 1px solid rgba(247, 147, 26, 0.15);
            overflow: hidden;
            margin-bottom: 20px;
        }

        .card-header {
            padding: 20px 22px;
            display: flex;
            align-items: center;
            gap: 15px;
            border-bottom: 1px solid rgba(247, 147, 26, 0.15);
            cursor: pointer;
            transition: all 0.2s;
        }

        .card-header:hover {
            background: rgba(247, 147, 26, 0.05);
        }

        .header-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, rgba(247, 147, 26, 0.15), rgba(255, 179, 71, 0.15));
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .header-icon i {
            font-size: 22px;
            color: #F7931A;
        }

        .header-content {
            flex: 1;
        }

        .header-content h2 {
            font-size: 18px;
            font-weight: 700;
            color: white;
            margin-bottom: 4px;
        }

        .header-content p {
            font-size: 12px;
            color: #888;
        }

        .header-badge {
            background: rgba(247, 147, 26, 0.15);
            color: #F7931A;
            padding: 4px 12px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 10px;
        }

        .header-badge.approved {
            background: rgba(76, 175, 80, 0.15);
            color: #4CAF50;
        }

        .header-badge.rejected {
            background: rgba(244, 67, 54, 0.15);
            color: #f44336;
        }

        .header-arrow {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.3s;
        }

        .header-arrow i {
            color: #F7931A;
            font-size: 18px;
        }

        .card-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.4s ease-out;
            background: rgba(0, 0, 0, 0.2);
        }

        .card-content.expanded {
            max-height: 2000px;
        }

        .content-inner {
            padding: 0 22px 22px 22px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }

        .info-item {
            background: rgba(0, 0, 0, 0.3);
            border-radius: 16px;
            padding: 15px;
            border: 1px solid rgba(247, 147, 26, 0.1);
        }

        .info-label {
            color: #888;
            font-size: 12px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .info-label i {
            color: #F7931A;
        }

        .info-value {
            font-size: 16px;
            font-weight: 600;
            color: white;
            padding-right: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-label {
            color: #888;
            font-size: 13px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .form-label i {
            color: #F7931A;
        }

        .form-input, .form-select {
            width: 100%;
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(247, 147, 26, 0.2);
            border-radius: 16px;
            padding: 14px 16px;
            color: white;
            font-size: 15px;
            font-family: 'Tajawal', sans-serif;
            transition: all 0.3s;
        }

        .form-input:focus, .form-select:focus {
            outline: none;
            border-color: #F7931A;
            background: rgba(0, 0, 0, 0.5);
        }

        .form-select option {
            background: #1a1a1a;
        }

        /* ===== قسم KYC ===== */
        .kyc-status {
            background: rgba(247, 147, 26, 0.05);
            border-radius: 18px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid rgba(247, 147, 26, 0.2);
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .kyc-icon {
            width: 60px;
            height: 60px;
            background: rgba(247, 147, 26, 0.15);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .kyc-icon i {
            font-size: 30px;
            color: #F7931A;
        }

        .kyc-info {
            flex: 1;
        }

        .kyc-info h3 {
            font-size: 18px;
            margin-bottom: 5px;
            color: white;
        }

        .kyc-info p {
            color: #888;
            font-size: 13px;
        }

        .kyc-badge {
            padding: 8px 20px;
            border-radius: 40px;
            font-size: 14px;
            font-weight: 600;
        }

        .kyc-badge.not-verified {
            background: rgba(244, 67, 54, 0.15);
            color: #f44336;
        }

        .kyc-badge.pending {
            background: rgba(247, 147, 26, 0.15);
            color: #F7931A;
        }

        .kyc-badge.verified {
            background: rgba(76, 175, 80, 0.15);
            color: #4CAF50;
        }

        .upload-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin: 20px 0;
        }

        .upload-card {
            background: rgba(0, 0, 0, 0.3);
            border-radius: 18px;
            padding: 20px;
            border: 2px dashed rgba(247, 147, 26, 0.3);
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .upload-card:hover {
            border-color: #F7931A;
            background: rgba(247, 147, 26, 0.05);
        }

        .upload-card.has-file {
            border-color: #4CAF50;
            background: rgba(76, 175, 80, 0.05);
        }

        .upload-icon {
            width: 50px;
            height: 50px;
            background: rgba(247, 147, 26, 0.1);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
        }

        .upload-icon i {
            font-size: 24px;
            color: #F7931A;
        }

        .upload-title {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 5px;
            color: white;
        }

        .upload-desc {
            font-size: 10px;
            color: #888;
        }

        .upload-input {
            display: none;
        }

        .file-name {
            font-size: 10px;
            color: #4CAF50;
            margin-top: 5px;
            word-break: break-all;
        }

        .action-btn {
            background: linear-gradient(135deg, #F7931A, #FFB347);
            color: black;
            border: none;
            padding: 14px 24px;
            border-radius: 40px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(247, 147, 26, 0.3);
        }

        .action-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        .security-box {
            background: rgba(247, 147, 26, 0.05);
            border-radius: 18px;
            padding: 20px;
            border: 1px solid rgba(247, 147, 26, 0.2);
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .security-icon {
            width: 50px;
            height: 50px;
            background: rgba(247, 147, 26, 0.1);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .security-icon i {
            font-size: 22px;
            color: #F7931A;
        }

        .security-text h4 {
            font-size: 16px;
            margin-bottom: 5px;
            color: white;
        }

        .security-text p {
            font-size: 12px;
            color: #888;
        }

        .secret-code-box {
            background: rgba(0, 0, 0, 0.3);
            border: 2px solid #F7931A;
            border-radius: 20px;
            padding: 20px;
            text-align: center;
            margin: 20px 0;
        }

        .secret-code {
            font-family: monospace;
            font-size: 36px;
            font-weight: 700;
            color: #F7931A;
            letter-spacing: 4px;
            direction: ltr;
            background: rgba(0,0,0,0.2);
            padding: 15px;
            border-radius: 15px;
            border: 1px dashed #F7931A;
        }

        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            display: flex;
            background: rgba(20, 20, 20, 0.95);
            backdrop-filter: blur(15px);
            padding: 8px 5px;
            border-top: 1px solid rgba(247, 147, 26, 0.3);
            z-index: 1000;
            justify-content: space-around;
        }

        .nav-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            color: #888;
            text-decoration: none;
            font-size: 11px;
            transition: all 0.3s;
            padding: 5px 10px;
            border-radius: 10px;
        }

        .nav-btn i {
            font-size: 18px;
        }

        .nav-btn.active {
            color: #F7931A;
            background: rgba(247, 147, 26, 0.1);
        }

        .logout-btn {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
            border: none;
            padding: 16px;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
            max-width: 300px;
            margin: 20px auto 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
        }

        .custom-toast {
            position: fixed;
            bottom: 80px;
            right: 20px;
            left: 20px;
            background: rgba(20,20,20,0.98);
            backdrop-filter: blur(15px);
            border-right: 4px solid #F7931A;
            border-radius: 16px;
            padding: 16px;
            display: flex;
            align-items: center;
            gap: 15px;
            transform: translateY(150%);
            transition: transform 0.3s;
            z-index: 9999;
            max-width: 400px;
            margin: 0 auto;
        }

        .custom-toast.show {
            transform: translateY(0);
        }

        .toast-icon {
            width: 48px;
            height: 48px;
            background: rgba(247,147,26,0.15);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .toast-icon i {
            font-size: 24px;
            color: #F7931A;
        }

        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(0,0,0,0.3);
            border-top-color: black;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        @media (max-width: 768px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
            .upload-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <div class="page-title">
            <h1>حسابي</h1>
            <p>إدارة بياناتك الشخصية وأمان الحساب</p>
        </div>

        <!-- بطاقة البيانات الشخصية (مبسطة) -->
        <div class="account-card" id="profileCard">
            <div class="card-header" onclick="toggleCard('profileCard')">
                <div class="header-icon">
                    <i class="fas fa-user-circle"></i>
                </div>
                <div class="header-content">
                    <h2>البيانات الشخصية</h2>
                    <p>معلوماتك الأساسية</p>
                </div>
                <div class="header-arrow">
                    <i class="fas fa-chevron-down"></i>
                </div>
            </div>
            <div class="card-content" id="profileContent">
                <div class="content-inner">
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-user"></i> الاسم الكامل</div>
                            <div class="info-value"><?php echo htmlspecialchars($user['full_name']); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-envelope"></i> البريد الإلكتروني</div>
                            <div class="info-value"><?php echo htmlspecialchars($user['email']); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-phone"></i> رقم الهاتف</div>
                            <div class="info-value"><?php echo htmlspecialchars($user['phone']); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-id-card"></i> رقم الحساب</div>
                            <div class="info-value"><?php echo $user['account_number']; ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-check-circle"></i> حالة KYC</div>
                            <div class="info-value">
                                <?php if ($user['is_kyc_verified']): ?>
                                    <span style="color: #4CAF50;">✔ موثق</span>
                                <?php elseif ($kyc && $kyc['status'] == 'pending'): ?>
                                    <span style="color: #F7931A;">⏳ قيد المراجعة</span>
                                <?php else: ?>
                                    <span style="color: #f44336;">✘ غير موثق</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-calendar-alt"></i> تاريخ التسجيل</div>
                            <div class="info-value"><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></div>
                        </div>
                    </div>
                    
                    <button class="action-btn" onclick="toggleEditProfile()">
                        <i class="fas fa-edit"></i> تعديل البيانات
                    </button>
                    
                    <div id="editProfileForm" style="display: none; margin-top: 20px;">
                        <div class="form-group">
                            <div class="form-label"><i class="fas fa-user"></i> الاسم الكامل</div>
                            <input type="text" class="form-input" id="editName" value="<?php echo htmlspecialchars($user['full_name']); ?>">
                        </div>
                        <div class="form-group">
                            <div class="form-label"><i class="fas fa-phone"></i> رقم الهاتف</div>
                            <input type="text" class="form-input" id="editPhone" value="<?php echo htmlspecialchars($user['phone']); ?>">
                        </div>
                        <button class="action-btn" onclick="updateProfile()">
                            <i class="fas fa-save"></i> حفظ التغييرات
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- بطاقة التحقق KYC - تظهر فقط إذا لم يكن المستخدم موثقاً -->
        <?php if (!$user['is_kyc_verified']): ?>
        <div class="account-card" id="kycCard">
            <div class="card-header" onclick="toggleCard('kycCard')">
                <div class="header-icon">
                    <i class="fas fa-id-card"></i>
                </div>
                <div class="header-content">
                    <h2>التحقق من الهوية (KYC)</h2>
                    <p>توثيق حسابك لزيادة الحدود والأمان</p>
                </div>
                <div class="header-badge <?php 
                    if ($kyc && $kyc['status'] == 'pending') echo '';
                    elseif ($kyc && $kyc['status'] == 'rejected') echo 'rejected';
                ?>">
                    <?php 
                    if ($kyc && $kyc['status'] == 'pending') echo '⏳ قيد المراجعة';
                    elseif ($kyc && $kyc['status'] == 'rejected') echo '✘ مرفوض';
                    else echo '! غير موثق';
                    ?>
                </div>
                <div class="header-arrow">
                    <i class="fas fa-chevron-down"></i>
                </div>
            </div>
            <div class="card-content" id="kycContent">
                <div class="content-inner">
                    
                    <?php if ($kyc && $kyc['status'] == 'pending'): ?>
                        <!-- قيد المراجعة -->
                        <div class="kyc-status">
                            <div class="kyc-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="kyc-info">
                                <h3>طلب التحقق قيد المراجعة</h3>
                                <p>سيتم مراجعة مستنداتك خلال 24-48 ساعة</p>
                            </div>
                            <div class="kyc-badge pending">⏳ قيد المراجعة</div>
                        </div>
                        
                    <?php elseif ($kyc && $kyc['status'] == 'rejected'): ?>
                        <!-- مرفوض -->
                        <div class="kyc-status">
                            <div class="kyc-icon">
                                <i class="fas fa-times-circle"></i>
                            </div>
                            <div class="kyc-info">
                                <h3>تم رفض طلب التحقق</h3>
                                <p><?php echo $kyc['admin_note'] ?: 'الرجاء التأكد من صحة المستندات وإعادة المحاولة'; ?></p>
                            </div>
                            <div class="kyc-badge rejected">✘ مرفوض</div>
                        </div>
                        
                        <!-- نموذج إعادة التقديم -->
                        <form id="kycForm" enctype="multipart/form-data">
                            <!-- نفس حقول KYC -->
                            <div class="form-group">
                                <div class="form-label"><i class="fas fa-user"></i> الاسم الكامل (كما في الهوية)</div>
                                <input type="text" class="form-input" name="full_name" required>
                            </div>
                            <div class="form-group">
                                <div class="form-label"><i class="fas fa-calendar-alt"></i> تاريخ الميلاد</div>
                                <input type="date" class="form-input" name="date_of_birth" required>
                            </div>
                            <div class="form-group">
                                <div class="form-label"><i class="fas fa-globe"></i> الجنسية</div>
                                <input type="text" class="form-input" name="nationality" required>
                            </div>
                            <div class="form-group">
                                <div class="form-label"><i class="fas fa-id-card"></i> نوع الهوية</div>
                                <select class="form-select" name="id_type" required>
                                    <option value="national_id">بطاقة هوية وطنية</option>
                                    <option value="passport">جواز سفر</option>
                                    <option value="driver_license">رخصة قيادة</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <div class="form-label"><i class="fas fa-hashtag"></i> رقم الهوية</div>
                                <input type="text" class="form-input" name="id_number" required>
                            </div>
                            
                            <div class="upload-grid">
                                <div class="upload-card" onclick="document.getElementById('frontImage').click()" id="frontCard">
                                    <div class="upload-icon"><i class="fas fa-id-card"></i></div>
                                    <div class="upload-title">الوجه الأمامي</div>
                                    <div class="upload-desc">JPG, PNG (حد أقصى 5MB)</div>
                                    <input type="file" id="frontImage" name="front_image" class="upload-input" accept="image/*" onchange="handleFileSelect(this, 'front')">
                                    <div class="file-name" id="frontFileName"></div>
                                </div>
                                <div class="upload-card" onclick="document.getElementById('backImage').click()" id="backCard">
                                    <div class="upload-icon"><i class="fas fa-id-card"></i></div>
                                    <div class="upload-title">الوجه الخلفي</div>
                                    <div class="upload-desc">JPG, PNG (حد أقصى 5MB)</div>
                                    <input type="file" id="backImage" name="back_image" class="upload-input" accept="image/*" onchange="handleFileSelect(this, 'back')">
                                    <div class="file-name" id="backFileName"></div>
                                </div>
                                <div class="upload-card" onclick="document.getElementById('selfieImage').click()" id="selfieCard">
                                    <div class="upload-icon"><i class="fas fa-user"></i></div>
                                    <div class="upload-title">صورة سيلفي</div>
                                    <div class="upload-desc">مع الهوية بجانب الوجه</div>
                                    <input type="file" id="selfieImage" name="selfie_image" class="upload-input" accept="image/*" onchange="handleFileSelect(this, 'selfie')">
                                    <div class="file-name" id="selfieFileName"></div>
                                </div>
                            </div>
                            
                            <button type="button" class="action-btn" onclick="submitKYC()" id="kycBtn">
                                <i class="fas fa-cloud-upload-alt"></i> تقديم طلب التحقق
                            </button>
                        </form>
                        
                    <?php else: ?>
                        <!-- لم يقدم طلب بعد -->
                        <div class="kyc-status">
                            <div class="kyc-icon">
                                <i class="fas fa-id-card"></i>
                            </div>
                            <div class="kyc-info">
                                <h3>لم تقم بتوثيق حسابك بعد</h3>
                                <p>قم بتقديم مستنداتك للتحقق وزيادة حدود السحب والأمان</p>
                            </div>
                            <div class="kyc-badge not-verified">! غير موثق</div>
                        </div>
                        
                        <!-- نموذج تقديم KYC -->
                        <form id="kycForm" enctype="multipart/form-data">
                            <!-- نفس الحقول -->
                            <div class="form-group">
                                <div class="form-label"><i class="fas fa-user"></i> الاسم الكامل (كما في الهوية)</div>
                                <input type="text" class="form-input" name="full_name" required>
                            </div>
                            <div class="form-group">
                                <div class="form-label"><i class="fas fa-calendar-alt"></i> تاريخ الميلاد</div>
                                <input type="date" class="form-input" name="date_of_birth" required>
                            </div>
                            <div class="form-group">
                                <div class="form-label"><i class="fas fa-globe"></i> الجنسية</div>
                                <input type="text" class="form-input" name="nationality" required>
                            </div>
                            <div class="form-group">
                                <div class="form-label"><i class="fas fa-id-card"></i> نوع الهوية</div>
                                <select class="form-select" name="id_type" required>
                                    <option value="national_id">بطاقة هوية وطنية</option>
                                    <option value="passport">جواز سفر</option>
                                    <option value="driver_license">رخصة قيادة</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <div class="form-label"><i class="fas fa-hashtag"></i> رقم الهوية</div>
                                <input type="text" class="form-input" name="id_number" required>
                            </div>
                            
                            <div class="upload-grid"><!-- نفس الأقسام --></div>
                            
                            <button type="button" class="action-btn" onclick="submitKYC()" id="kycBtn">
                                <i class="fas fa-cloud-upload-alt"></i> تقديم طلب التحقق
                            </button>
                        </form>
                    <?php endif; ?>
                    
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- بطاقة أمان الحساب -->
        <div class="account-card" id="securityCard">
            <div class="card-header" onclick="toggleCard('securityCard')">
                <div class="header-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="header-content">
                    <h2>أمان الحساب</h2>
                    <p>الرمز السري وتغيير كلمة المرور</p>
                </div>
                <div class="header-arrow">
                    <i class="fas fa-chevron-down"></i>
                </div>
            </div>
            <div class="card-content" id="securityContent">
                <div class="content-inner">
                    
                    <!-- الرمز السري (يظهر بشكل دائم) -->
                    <div class="security-box">
                        <div class="security-icon">
                            <i class="fas fa-key"></i>
                        </div>
                        <div class="security-text">
                            <h4>🔑 الرمز السري للدخول</h4>
                            <p>استخدم هذا الرمز لتسجيل الدخول إذا نسيت كلمة المرور. (لا يمكن تغييره)</p>
                        </div>
                    </div>
                    
                    <div class="secret-code-box">
                        <div class="secret-code" id="secretCodeDisplay"><?php echo $user['secret_login_code']; ?></div>
                        <button class="security-btn" onclick="copySecretCode()" style="margin-top: 10px; width: 100%;">
                            <i class="fas fa-copy"></i> نسخ الرمز السري
                        </button>
                    </div>

                    <hr style="border-color: rgba(255,255,255,0.1); margin: 25px 0;">

                    <!-- 1. تغيير كلمة المرور بالطريقة العادية -->
                    <h3 style="margin: 20px 0 15px;">🔐 تغيير كلمة المرور (بالطريقة العادية)</h3>
                    
                    <div class="form-group">
                        <div class="form-label"><i class="fas fa-lock"></i> كلمة المرور الحالية</div>
                        <input type="password" class="form-input" id="currentPassword" placeholder="••••••••">
                    </div>
                    
                    <div class="form-group">
                        <div class="form-label"><i class="fas fa-key"></i> كلمة المرور الجديدة</div>
                        <input type="password" class="form-input" id="newPassword" placeholder="6 أحرف على الأقل">
                    </div>
                    
                    <div class="form-group">
                        <div class="form-label"><i class="fas fa-check-circle"></i> تأكيد كلمة المرور</div>
                        <input type="password" class="form-input" id="confirmPassword" placeholder="أعد إدخال كلمة المرور">
                    </div>
                    
                    <button class="action-btn" onclick="changePassword()">
                        <i class="fas fa-sync-alt"></i> تحديث كلمة المرور
                    </button>

                    <hr style="border-color: rgba(255,255,255,0.1); margin: 25px 0;">

                    <!-- 2. تغيير كلمة المرور باستخدام الرمز السري -->
                    <h3 style="margin-bottom: 15px;">🔄 تغيير كلمة المرور (باستخدام الرمز السري)</h3>
                    
                    <div class="form-group">
                        <div class="form-label"><i class="fas fa-key"></i> الرمز السري</div>
                        <input type="text" class="form-input" id="secretCodeReset" placeholder="أدخل الرمز السري (SXXXXXXX)" maxlength="8">
                    </div>
                    
                    <div class="form-group">
                        <div class="form-label"><i class="fas fa-key"></i> كلمة المرور الجديدة</div>
                        <input type="password" class="form-input" id="newPasswordWithSecret" placeholder="6 أحرف على الأقل">
                    </div>
                    
                    <div class="form-group">
                        <div class="form-label"><i class="fas fa-check-circle"></i> تأكيد كلمة المرور</div>
                        <input type="password" class="form-input" id="confirmPasswordWithSecret" placeholder="أعد إدخال كلمة المرور">
                    </div>
                    
                    <button class="action-btn" onclick="resetPasswordWithSecret()">
                        <i class="fas fa-sync-alt"></i> تغيير باستخدام الرمز السري
                    </button>
                    
                </div>
            </div>
        </div>

        <!-- زر تسجيل الخروج -->
        <div style="text-align: center;">
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> تسجيل خروج
            </a>
        </div>
    </div>

    <!-- القائمة السفلية -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-btn">📊 الرئيسية</a>
        <a href="markets.php" class="nav-btn">📈 الأسواق</a>
        <a href="investment.php" class="nav-btn">💰 الاستثمار</a>
        <a href="records.php" class="nav-btn">📜 السجلات</a>
        <a href="account.php" class="nav-btn active">👤 حسابي</a>
    </div>

    <!-- نافذة الإشعار -->
    <div id="customToast" class="custom-toast">
        <div class="toast-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="toast-content">
            <div class="toast-title" id="toastTitle">تم</div>
            <div class="toast-message" id="toastMessage"></div>
        </div>
        <div class="toast-close" onclick="hideToast()">
            <i class="fas fa-times"></i>
        </div>
    </div>

    <script>
        // دوال التحكم بالبطاقات
        function toggleCard(cardId) {
            const content = document.getElementById(cardId.replace('Card', 'Content'));
            content.classList.toggle('expanded');
            const arrow = document.querySelector(`#${cardId} .header-arrow i`);
            if (content.classList.contains('expanded')) {
                arrow.style.transform = 'rotate(180deg)';
            } else {
                arrow.style.transform = 'rotate(0)';
            }
        }

        window.onload = function() {
            setTimeout(() => toggleCard('profileCard'), 100);
        };

        function toggleEditProfile() {
            const form = document.getElementById('editProfileForm');
            form.style.display = form.style.display === 'none' ? 'block' : 'none';
        }

        // تحديث البيانات الشخصية
        async function updateProfile() {
            const name = document.getElementById('editName').value.trim();
            const phone = document.getElementById('editPhone').value.trim();
            if (!name || !phone) return showToast('جميع الحقول مطلوبة', 'error');
            
            const btn = event.target;
            btn.innerHTML = '<span class="loading-spinner"></span>';
            btn.disabled = true;
            
            const formData = new FormData();
            formData.append('update_profile', '1');
            formData.append('full_name', name);
            formData.append('phone', phone);
            
            try {
                const res = await fetch('account.php', { method: 'POST', body: formData });
                const result = await res.json();
                showToast(result.message, result.success ? 'success' : 'error');
                if (result.success) setTimeout(() => location.reload(), 1500);
            } catch (e) {
                showToast('خطأ في الاتصال', 'error');
            } finally {
                btn.innerHTML = 'حفظ التغييرات';
                btn.disabled = false;
            }
        }

        // تغيير كلمة المرور بالطريقة العادية
        async function changePassword() {
            const current = document.getElementById('currentPassword').value;
            const newPass = document.getElementById('newPassword').value;
            const confirm = document.getElementById('confirmPassword').value;
            
            if (!current || !newPass || !confirm) return showToast('جميع الحقول مطلوبة', 'error');
            if (newPass !== confirm) return showToast('كلمتا المرور غير متطابقتين', 'error');
            if (newPass.length < 6) return showToast('كلمة المرور يجب أن تكون 6 أحرف على الأقل', 'error');
            
            const btn = event.target;
            btn.innerHTML = '<span class="loading-spinner"></span>';
            btn.disabled = true;
            
            const formData = new FormData();
            formData.append('change_password', '1');
            formData.append('current_password', current);
            formData.append('new_password', newPass);
            formData.append('confirm_password', confirm);
            
            try {
                const res = await fetch('account.php', { method: 'POST', body: formData });
                const result = await res.json();
                showToast(result.message, result.success ? 'success' : 'error');
                if (result.success) {
                    document.getElementById('currentPassword').value = '';
                    document.getElementById('newPassword').value = '';
                    document.getElementById('confirmPassword').value = '';
                }
            } catch (e) {
                showToast('خطأ في الاتصال', 'error');
            } finally {
                btn.innerHTML = 'تحديث كلمة المرور';
                btn.disabled = false;
            }
        }

        // تغيير كلمة المرور بالرمز السري
        async function resetPasswordWithSecret() {
            const secret = document.getElementById('secretCodeReset').value;
            const newPass = document.getElementById('newPasswordWithSecret').value;
            const confirm = document.getElementById('confirmPasswordWithSecret').value;
            
            if (!secret || !newPass || !confirm) return showToast('جميع الحقول مطلوبة', 'error');
            if (newPass !== confirm) return showToast('كلمتا المرور غير متطابقتين', 'error');
            if (newPass.length < 6) return showToast('كلمة المرور يجب أن تكون 6 أحرف على الأقل', 'error');
            
            const btn = event.target;
            btn.innerHTML = '<span class="loading-spinner"></span>';
            btn.disabled = true;
            
            const formData = new FormData();
            formData.append('reset_with_secret', '1');
            formData.append('secret_code', secret);
            formData.append('new_password', newPass);
            formData.append('confirm_password', confirm);
            
            try {
                const res = await fetch('account.php', { method: 'POST', body: formData });
                const result = await res.json();
                showToast(result.message, result.success ? 'success' : 'error');
                if (result.success) {
                    document.getElementById('secretCodeReset').value = '';
                    document.getElementById('newPasswordWithSecret').value = '';
                    document.getElementById('confirmPasswordWithSecret').value = '';
                }
            } catch (e) {
                showToast('خطأ في الاتصال', 'error');
            } finally {
                btn.innerHTML = 'تغيير باستخدام الرمز السري';
                btn.disabled = false;
            }
        }

        // نسخ الرمز السري
        function copySecretCode() {
            const code = document.getElementById('secretCodeDisplay').innerText;
            navigator.clipboard.writeText(code).then(() => showToast('تم نسخ الرمز السري')).catch(() => showToast('فشل النسخ', 'error'));
        }

        // دوال KYC
        function handleFileSelect(input, type) {
            if (input.files && input.files[0]) {
                document.getElementById(type + 'FileName').textContent = input.files[0].name;
                document.getElementById(type + 'Card').classList.add('has-file');
            }
        }
        
        async function submitKYC() {
            const form = document.getElementById('kycForm');
            const formData = new FormData(form);
            formData.append('submit_kyc', '1');
            
            const btn = document.getElementById('kycBtn');
            btn.innerHTML = '<span class="loading-spinner"></span> جاري الرفع...';
            btn.disabled = true;
            
            try {
                const res = await fetch('account.php', { method: 'POST', body: formData });
                const result = await res.json();
                showToast(result.message, result.success ? 'success' : 'error');
                if (result.success) setTimeout(() => location.reload(), 2000);
            } catch (e) {
                showToast('خطأ في الاتصال', 'error');
            } finally {
                btn.innerHTML = 'تقديم طلب التحقق';
                btn.disabled = false;
            }
        }

        // Toast
        function showToast(message, type = 'success') {
            const toast = document.getElementById('customToast');
            document.getElementById('toastTitle').innerText = type === 'success' ? 'تم' : 'خطأ';
            document.getElementById('toastMessage').innerText = message;
            toast.style.borderRightColor = type === 'success' ? '#F7931A' : '#dc3545';
            toast.classList.add('show');
            setTimeout(() => toast.classList.remove('show'), 3000);
        }
        function hideToast() {
            document.getElementById('customToast').classList.remove('show');
        }
    </script>
    <?php include 'navbar.php'; ?>
</body>
</html>