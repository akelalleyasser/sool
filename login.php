<?php
// =====================================================
// صفحة تسجيل الدخول والتسجيل
// =====================================================

define('ACCESS_ALLOWED', true);
require_once 'config.php';
require_once 'auth.php';

// إذا كان المستخدم مسجل دخوله بالفعل، حول للوحة التحكم
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

// معالجة طلبات AJAX
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    header('Content-Type: application/json');
    
    // تسجيل الدخول
    if (isset($_POST['login'])) {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);
        
        if (empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'الرجاء إدخال البريد الإلكتروني وكلمة المرور']);
            exit;
        }
        
        $result = loginUser($email, $password, $remember);
        echo json_encode($result);
        exit;
    }
    
    // تسجيل حساب جديد
    if (isset($_POST['register'])) {
        $full_name = $_POST['full_name'] ?? '';
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $invite_code = $_POST['invite_code'] ?? '';
        
        // التحقق من المدخلات
        if (empty($full_name) || empty($email) || empty($phone) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'جميع الحقول المطلوبة يجب ملؤها']);
            exit;
        }
        
        if (!isValidEmail($email)) {
            echo json_encode(['success' => false, 'message' => 'البريد الإلكتروني غير صحيح']);
            exit;
        }
        
        if (!isValidPhone($phone)) {
            echo json_encode(['success' => false, 'message' => 'رقم الهاتف غير صحيح']);
            exit;
        }
        
        if (strlen($password) < 6) {
            echo json_encode(['success' => false, 'message' => 'كلمة المرور يجب أن تكون 6 أحرف على الأقل']);
            exit;
        }
        
        if ($password !== $confirm_password) {
            echo json_encode(['success' => false, 'message' => 'كلمتا المرور غير متطابقتين']);
            exit;
        }
        
        $result = registerUser([
            'full_name' => $full_name,
            'email' => $email,
            'phone' => $phone,
            'password' => $password,
            'invite_code' => $invite_code
        ]);
        
        echo json_encode($result);
        exit;
    }
    
    // الرمز السري
    if (isset($_POST['secret_code'])) {
        $secret_code = $_POST['secret_code'] ?? '';
        
        if (empty($secret_code)) {
            echo json_encode(['success' => false, 'message' => 'الرجاء إدخال الرمز السري']);
            exit;
        }
        
        $result = loginWithSecretCode($secret_code);
        echo json_encode($result);
        exit;
    }
    
    echo json_encode(['success' => false, 'message' => 'طلب غير صحيح']);
    exit;
}

// توليد CSRF token للأمان
$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>تسجيل الدخول - SOL</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #000000 0%, #0a0a0a 100%);
            min-height: 100vh;
            font-family: 'Tajawal', sans-serif;
            color: white;
            position: relative;
            overflow-x: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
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

        .top-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            display: flex;
            align-items: center;
            padding: 10px 15px;
            z-index: 2000;
            background: transparent;
            pointer-events: none;
        }

        .logo-section {
            display: flex;
            align-items: center;
            gap: 6px;
            pointer-events: auto;
        }

        .logo-img {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        .logo-img:hover {
            transform: scale(1.05);
        }

        .site-name {
            font-size: 1.2rem;
            font-weight: 700;
            background: linear-gradient(135deg, #F7931A, #FFB347);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 0 2px 5px rgba(247, 147, 26, 0.3);
            letter-spacing: 1px;
        }

        .main-container {
            position: relative;
            z-index: 1;
            max-width: 450px;
            width: 100%;
            margin: 80px 15px 30px;
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        .auth-card {
            background: rgba(20, 20, 20, 0.7);
            backdrop-filter: blur(15px);
            border-radius: 32px;
            border: 1px solid rgba(247, 147, 26, 0.15);
            box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.5);
            overflow: hidden;
            width: 100%;
        }

        .auth-header {
            padding: 25px 25px 15px;
            text-align: center;
        }

        .auth-header h1 {
            font-size: 32px;
            font-weight: 900;
            background: linear-gradient(135deg, #F7931A, #FFB347);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 5px;
        }

        .auth-header p {
            color: #888;
            font-size: 14px;
        }

        .tabs-container {
            display: flex;
            gap: 10px;
            padding: 0 25px;
            margin-bottom: 20px;
        }

        .tab-btn {
            flex: 1;
            background: transparent;
            border: 1px solid rgba(247, 147, 26, 0.2);
            color: #888;
            padding: 12px;
            border-radius: 40px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-family: 'Tajawal', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .tab-btn i {
            font-size: 16px;
        }

        .tab-btn.active {
            background: linear-gradient(135deg, #F7931A, #FFB347);
            color: black;
            border-color: #F7931A;
        }

        .tab-btn:hover:not(.active) {
            background: rgba(247, 147, 26, 0.1);
            color: white;
        }

        .tab-content {
            padding: 0 25px 25px;
        }

        .form-container {
            display: none;
        }

        .form-container.active {
            display: block;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-label {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #aaa;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .form-label i {
            color: #F7931A;
            font-size: 14px;
        }

        .input-container {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(247, 147, 26, 0.2);
            border-radius: 16px;
            padding: 14px 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
        }

        .input-container:focus-within {
            border-color: #F7931A;
            background: rgba(0, 0, 0, 0.5);
        }

        .input-icon {
            color: #F7931A;
            font-size: 16px;
            width: 20px;
        }

        .form-input {
            flex: 1;
            background: transparent;
            border: none;
            color: white;
            font-size: 15px;
            font-family: 'Tajawal', sans-serif;
            width: 100%;
        }

        .form-input:focus {
            outline: none;
        }

        .form-input::placeholder {
            color: #555;
        }

        .options-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 15px 0 20px;
        }

        .checkbox-container {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #aaa;
            font-size: 14px;
            cursor: pointer;
        }

        .checkbox-container input {
            display: none;
        }

        .checkmark {
            width: 18px;
            height: 18px;
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(247, 147, 26, 0.3);
            border-radius: 5px;
            display: inline-block;
            position: relative;
        }

        .checkbox-container input:checked + .checkmark {
            background: #F7931A;
            border-color: #F7931A;
        }

        .checkbox-container input:checked + .checkmark::after {
            content: '\f00c';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            color: black;
            font-size: 12px;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        .forgot-link {
            color: #F7931A;
            font-size: 14px;
            text-decoration: none;
            transition: color 0.2s;
            cursor: pointer;
        }

        .forgot-link:hover {
            color: #FFB347;
        }

        .auth-btn {
            width: 100%;
            background: linear-gradient(135deg, #F7931A, #FFB347);
            color: black;
            border: none;
            padding: 16px;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .auth-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(247, 147, 26, 0.3);
        }

        .auth-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        .custom-toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            left: 20px;
            background: rgba(20, 20, 20, 0.98);
            backdrop-filter: blur(15px);
            border-right: 4px solid #F7931A;
            border-radius: 16px;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.6);
            transform: translateY(150%);
            transition: transform 0.3s ease;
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
            background: rgba(247, 147, 26, 0.15);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .toast-icon i {
            font-size: 24px;
            color: #F7931A;
        }

        .toast-content {
            flex: 1;
        }

        .toast-title {
            font-size: 16px;
            font-weight: 700;
            color: white;
            margin-bottom: 4px;
        }

        .toast-message {
            font-size: 14px;
            color: #aaa;
            line-height: 1.4;
        }

        .toast-close {
            color: #888;
            cursor: pointer;
            padding: 8px;
            transition: color 0.2s;
            flex-shrink: 0;
        }

        .toast-close:hover {
            color: #F7931A;
        }

        .secret-dialog {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) scale(0.9);
            background: rgba(20, 20, 20, 0.98);
            backdrop-filter: blur(15px);
            border-radius: 28px;
            padding: 30px;
            border: 1px solid rgba(247, 147, 26, 0.3);
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.6);
            z-index: 10000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            max-width: 400px;
            width: 90%;
        }

        .secret-dialog.show {
            opacity: 1;
            visibility: visible;
            transform: translate(-50%, -50%) scale(1);
        }

        .dialog-icon {
            width: 70px;
            height: 70px;
            background: rgba(247, 147, 26, 0.15);
            border-radius: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        .dialog-icon i {
            font-size: 32px;
            color: #F7931A;
        }

        .dialog-title {
            font-size: 22px;
            font-weight: 900;
            text-align: center;
            color: white;
            margin-bottom: 15px;
        }

        .dialog-message {
            text-align: center;
            color: #aaa;
            font-size: 14px;
            margin-bottom: 25px;
            line-height: 1.6;
        }

        .secret-input-container {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(247, 147, 26, 0.2);
            border-radius: 16px;
            padding: 14px 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            direction: ltr;
        }

        .secret-input {
            flex: 1;
            background: transparent;
            border: none;
            color: white;
            font-size: 18px;
            font-family: 'Tajawal', monospace;
            text-align: center;
            letter-spacing: 2px;
        }

        .secret-input:focus {
            outline: none;
        }

        .dialog-actions {
            display: flex;
            gap: 15px;
        }

        .dialog-btn {
            flex: 1;
            padding: 14px;
            border-radius: 40px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
            font-family: 'Tajawal', sans-serif;
        }

        .dialog-btn.confirm {
            background: linear-gradient(135deg, #F7931A, #FFB347);
            color: black;
        }

        .dialog-btn.cancel {
            background: transparent;
            border: 1px solid rgba(247, 147, 26, 0.3);
            color: #F7931A;
        }

        .dialog-btn:hover {
            transform: translateY(-2px);
        }

        .dialog-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .overlay.show {
            opacity: 1;
            visibility: visible;
        }

        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(0, 0, 0, 0.3);
            border-top-color: black;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        @media (max-width: 480px) {
            .main-container {
                margin: 70px 12px 20px;
            }

            .auth-header h1 {
                font-size: 28px;
            }

            .tabs-container {
                padding: 0 20px;
            }

            .tab-btn {
                padding: 10px;
                font-size: 14px;
            }

            .tab-content {
                padding: 0 20px 20px;
            }

            .options-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }

            .dialog-title {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="top-header">
        <div class="logo-section">
            <img class="logo-img" src="https://i.ibb.co/v4sSPCZb/solana-sol-icon-svg-download-png-5795323.png" alt="SOL Logo">
            <span class="site-name">SOL</span>
        </div>
    </div>

    <div class="main-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1>مرحباً بك</h1>
                <p>قم بتسجيل الدخول أو إنشاء حساب جديد</p>
            </div>

            <div class="tabs-container">
                <button class="tab-btn active" id="loginTab" onclick="switchTab('login')">
                    <i class="fas fa-sign-in-alt"></i>
                    تسجيل الدخول
                </button>
                <button class="tab-btn" id="registerTab" onclick="switchTab('register')">
                    <i class="fas fa-user-plus"></i>
                    حساب جديد
                </button>
            </div>

            <div class="tab-content">
                <!-- نموذج تسجيل الدخول -->
                <div class="form-container active" id="loginForm">
                    <form id="loginFormElement" onsubmit="event.preventDefault(); handleLogin();">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        
                        <div class="form-group">
                            <div class="form-label">
                                <i class="fas fa-envelope"></i>
                                البريد الإلكتروني
                            </div>
                            <div class="input-container">
                                <i class="fas fa-envelope input-icon"></i>
                                <input type="email" class="form-input" id="loginEmail" placeholder="أدخل بريدك الإلكتروني" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="form-label">
                                <i class="fas fa-lock"></i>
                                كلمة المرور
                            </div>
                            <div class="input-container">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" class="form-input" id="loginPassword" placeholder="أدخل كلمة المرور" required>
                            </div>
                        </div>

                        <div class="options-row">
                            <label class="checkbox-container">
                                <input type="checkbox" id="rememberMe">
                                <span class="checkmark"></span>
                                <span>تذكرني</span>
                            </label>
                            <span class="forgot-link" onclick="showSecretDialog()">نسيت كلمة المرور؟</span>
                        </div>

                        <button type="submit" class="auth-btn" id="loginBtn">
                            <i class="fas fa-sign-in-alt"></i>
                            تسجيل الدخول
                        </button>
                    </form>
                </div>

                <!-- نموذج تسجيل حساب جديد -->
                <div class="form-container" id="registerForm">
                    <form id="registerFormElement" onsubmit="event.preventDefault(); handleRegister();">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        
                        <div class="form-group">
                            <div class="form-label">
                                <i class="fas fa-user"></i>
                                الاسم الكامل
                            </div>
                            <div class="input-container">
                                <i class="fas fa-user input-icon"></i>
                                <input type="text" class="form-input" id="registerName" placeholder="أدخل اسمك الكامل" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="form-label">
                                <i class="fas fa-envelope"></i>
                                البريد الإلكتروني
                            </div>
                            <div class="input-container">
                                <i class="fas fa-envelope input-icon"></i>
                                <input type="email" class="form-input" id="registerEmail" placeholder="أدخل بريدك الإلكتروني" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="form-label">
                                <i class="fas fa-phone"></i>
                                رقم الهاتف
                            </div>
                            <div class="input-container">
                                <i class="fas fa-phone input-icon"></i>
                                <input type="tel" class="form-input" id="registerPhone" placeholder="أدخل رقم هاتفك" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="form-label">
                                <i class="fas fa-gift"></i>
                                كود الدعوة (اختياري)
                            </div>
                            <div class="input-container">
                                <i class="fas fa-gift input-icon"></i>
                                <input type="text" class="form-input" id="inviteCode" placeholder="أدخل كود الدعوة إن وجد">
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="form-label">
                                <i class="fas fa-lock"></i>
                                كلمة المرور
                            </div>
                            <div class="input-container">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" class="form-input" id="registerPassword" placeholder="أدخل كلمة المرور" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="form-label">
                                <i class="fas fa-check-circle"></i>
                                تأكيد كلمة المرور
                            </div>
                            <div class="input-container">
                                <i class="fas fa-check-circle input-icon"></i>
                                <input type="password" class="form-input" id="registerConfirmPassword" placeholder="أعد إدخال كلمة المرور" required>
                            </div>
                        </div>

                        <button type="submit" class="auth-btn" id="registerBtn">
                            <i class="fas fa-user-plus"></i>
                            إنشاء حساب
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- طبقة التعتيم -->
    <div id="overlay" class="overlay" onclick="hideSecretDialog()"></div>

    <!-- نافذة الرمز السري -->
    <div id="secretDialog" class="secret-dialog">
        <div class="dialog-icon">
            <i class="fas fa-lock"></i>
        </div>
        <div class="dialog-title">الرمز السري</div>
        <div class="dialog-message">
            أدخل الرمز السري للدخول مباشرة إلى حسابك
        </div>
        
        <div class="secret-input-container">
            <input type="text" class="secret-input" id="secretCode" placeholder="أدخل الرمز السري" maxlength="20">
        </div>

        <div class="dialog-actions">
            <button class="dialog-btn confirm" onclick="verifySecretCode()" id="secretBtn">تأكيد</button>
            <button class="dialog-btn cancel" onclick="hideSecretDialog()">إلغاء</button>
        </div>
    </div>

    <!-- نافذة الإشعار المخصصة -->
    <div id="customToast" class="custom-toast">
        <div class="toast-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="toast-content">
            <div class="toast-title" id="toastTitle">تم</div>
            <div class="toast-message" id="toastMessage">تمت العملية بنجاح</div>
        </div>
        <div class="toast-close" onclick="hideToast()">
            <i class="fas fa-times"></i>
        </div>
    </div>

    <script>
        // التبديل بين التبويبات
        function switchTab(tab) {
            document.getElementById('loginTab').classList.toggle('active', tab === 'login');
            document.getElementById('registerTab').classList.toggle('active', tab === 'register');
            document.getElementById('loginForm').classList.toggle('active', tab === 'login');
            document.getElementById('registerForm').classList.toggle('active', tab === 'register');
        }

        // إظهار نافذة الرمز السري
        function showSecretDialog() {
            document.getElementById('overlay').classList.add('show');
            document.getElementById('secretDialog').classList.add('show');
            setTimeout(() => document.getElementById('secretCode').focus(), 300);
        }

        // إخفاء نافذة الرمز السري
        function hideSecretDialog() {
            document.getElementById('overlay').classList.remove('show');
            document.getElementById('secretDialog').classList.remove('show');
            document.getElementById('secretCode').value = '';
        }

        // التحقق من الرمز السري
        async function verifySecretCode() {
            const secretCode = document.getElementById('secretCode').value.trim();
            
            if (!secretCode) {
                showToast('الرجاء إدخال الرمز السري', 'error');
                return;
            }

            const btn = document.getElementById('secretBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span class="loading-spinner"></span>';
            btn.disabled = true;

            try {
                const formData = new FormData();
                formData.append('secret_code', secretCode);

                const response = await fetch('login.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    hideSecretDialog();
                    showToast('✅ تم التحقق بنجاح! جاري تسجيل الدخول...', 'success');
                    setTimeout(() => {
                        window.location.href = 'dashboard.php';
                    }, 1500);
                } else {
                    showToast(result.message, 'error');
                }
            } catch (error) {
                showToast('حدث خطأ في الاتصال', 'error');
            } finally {
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        }

        // معالجة تسجيل الدخول
        async function handleLogin() {
            const email = document.getElementById('loginEmail').value.trim();
            const password = document.getElementById('loginPassword').value.trim();
            const remember = document.getElementById('rememberMe').checked;

            if (!email || !password) {
                showToast('الرجاء إدخال البريد الإلكتروني وكلمة المرور', 'error');
                return;
            }

            const btn = document.getElementById('loginBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span class="loading-spinner"></span> جاري تسجيل الدخول...';
            btn.disabled = true;

            try {
                const formData = new FormData();
                formData.append('login', '1');
                formData.append('email', email);
                formData.append('password', password);
                if (remember) formData.append('remember', '1');

                const response = await fetch('login.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    showToast(result.message, 'success');
                    setTimeout(() => {
                        window.location.href = 'dashboard.php';
                    }, 1500);
                } else {
                    showToast(result.message, 'error');
                }
            } catch (error) {
                showToast('حدث خطأ في الاتصال', 'error');
            } finally {
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        }

        // معالجة تسجيل حساب جديد
        async function handleRegister() {
            const name = document.getElementById('registerName').value.trim();
            const email = document.getElementById('registerEmail').value.trim();
            const phone = document.getElementById('registerPhone').value.trim();
            const inviteCode = document.getElementById('inviteCode').value.trim();
            const password = document.getElementById('registerPassword').value.trim();
            const confirmPassword = document.getElementById('registerConfirmPassword').value.trim();

            if (!name || !email || !phone || !password || !confirmPassword) {
                showToast('الرجاء ملء جميع الحقول الإجبارية', 'error');
                return;
            }

            if (password !== confirmPassword) {
                showToast('كلمتا المرور غير متطابقتين', 'error');
                return;
            }

            const btn = document.getElementById('registerBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span class="loading-spinner"></span> جاري إنشاء الحساب...';
            btn.disabled = true;

            try {
                const formData = new FormData();
                formData.append('register', '1');
                formData.append('full_name', name);
                formData.append('email', email);
                formData.append('phone', phone);
                formData.append('password', password);
                formData.append('confirm_password', confirmPassword);
                if (inviteCode) formData.append('invite_code', inviteCode);

                const response = await fetch('login.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    showToast(result.message, 'success');
                    setTimeout(() => {
                        switchTab('login');
                        document.getElementById('registerFormElement').reset();
                    }, 2000);
                } else {
                    showToast(result.message, 'error');
                }
            } catch (error) {
                showToast('حدث خطأ في الاتصال', 'error');
            } finally {
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        }

        // إظهار الإشعار
        function showToast(message, type = 'success') {
            const toast = document.getElementById('customToast');
            const title = document.getElementById('toastTitle');
            const msg = document.getElementById('toastMessage');
            const icon = toast.querySelector('.toast-icon i');
            
            if (type === 'success') {
                title.textContent = 'تم';
                icon.className = 'fas fa-check-circle';
                toast.style.borderRightColor = '#F7931A';
            } else {
                title.textContent = 'خطأ';
                icon.className = 'fas fa-exclamation-circle';
                toast.style.borderRightColor = '#dc3545';
            }
            
            msg.textContent = message;
            toast.classList.add('show');
            
            setTimeout(hideToast, 4000);
        }

        function hideToast() {
            document.getElementById('customToast').classList.remove('show');
        }

        // منع إغلاق النافذة عند النقر داخلها
        document.getElementById('secretDialog').addEventListener('click', e => e.stopPropagation());

        // التحقق عند الضغط على Enter
        document.querySelectorAll('.form-input').forEach(input => {
            input.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (document.getElementById('loginForm').classList.contains('active')) {
                        handleLogin();
                    } else {
                        handleRegister();
                    }
                }
            });
        });

        document.getElementById('secretCode').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                verifySecretCode();
            }
        });
    </script>
</body>
</html>