<?php
// =====================================================
// صفحة التحويل الداخلي بين حسابات المنصة
// =====================================================

define('ACCESS_ALLOWED', true);
require_once 'config.php';
require_once 'auth.php';
require_once 'languages.php';
require_once 'theme.php';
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
$user_balance = $user['balance'];
$user_account = $user['account_number'];

// رقم حسابك الثابت (غيره لرقم حسابك الفعلي)
$your_account_number = 'S3821'; // ⬅️ غير هذا الرقم لرقم حسابك

// معالجة طلبات AJAX
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    header('Content-Type: application/json');
    
    // تنفيذ التحويل
    if (isset($_POST['transfer'])) {
        $to_account = $conn->real_escape_string($_POST['to_account'] ?? '');
        $amount = floatval($_POST['amount'] ?? 0);
        
        // التحقق من المدخلات
        if (empty($to_account)) {
            echo json_encode(['success' => false, 'message' => 'الرجاء إدخال رقم الحساب']);
            exit;
        }
        
        if ($amount < 0.01) {
            echo json_encode(['success' => false, 'message' => 'الحد الأدنى للتحويل هو 0.01 USDT']);
            exit;
        }
        
        if ($amount > $user_balance) {
            echo json_encode(['success' => false, 'message' => 'الرصيد غير كافي']);
            exit;
        }
        
        // منع التحويل لنفس الحساب
        if ($to_account === $user_account) {
            echo json_encode(['success' => false, 'message' => 'لا يمكن التحويل لنفس الحساب']);
            exit;
        }
        
        // البحث عن حساب المستلم
        $recipient = getUserByAccount($to_account);
        
        if (!$recipient) {
            echo json_encode(['success' => false, 'message' => 'رقم الحساب غير موجود']);
            exit;
        }
        
        $recipient_id = $recipient['id'];
        
        // بدء المعاملة
        $conn->begin_transaction();
        
        try {
            // إنشاء رقم تتبع فريد
            $tracking_number = generateTrackingNumber($conn);
            
            // خصم المبلغ من المرسل
            $new_sender_balance = $user_balance - $amount;
            $conn->query("UPDATE users SET balance = $new_sender_balance WHERE id = $user_id");
            
            // إضافة المبلغ للمستلم
            $new_recipient_balance = $recipient['balance'] + $amount;
            $conn->query("UPDATE users SET balance = $new_recipient_balance WHERE id = $recipient_id");
            
            // تسجيل معاملة المرسل
            $desc_sender = "تحويل إلى حساب $to_account";
            $tx_sender = "INSERT INTO transactions (user_id, transaction_type, amount, fee, total_amount, status, description, tracking_number, from_account, to_account) 
                         VALUES ($user_id, 'transfer', $amount, 0, $amount, 'success', '$desc_sender', '$tracking_number', '$user_account', '$to_account')";
            
            if (!$conn->query($tx_sender)) {
                throw new Exception($conn->error);
            }
            
            // تسجيل معاملة المستلم
            $desc_recipient = "تحويل وارد من حساب $user_account";
            $tx_recipient = "INSERT INTO transactions (user_id, transaction_type, amount, fee, total_amount, status, description, tracking_number, from_account, to_account) 
                            VALUES ($recipient_id, 'transfer', $amount, 0, $amount, 'success', '$desc_recipient', '$tracking_number', '$user_account', '$to_account')";
            
            if (!$conn->query($tx_recipient)) {
                throw new Exception($conn->error);
            }
            
            // إضافة إشعار للمرسل
            addNotification($conn, $user_id, 'تحويل صادر', "تم تحويل $amount USDT إلى حساب $to_account", 'fa-exchange-alt');
            
            // إضافة إشعار للمستلم
            addNotification($conn, $recipient_id, 'تحويل وارد', "استلمت $amount USDT من حساب $user_account", 'fa-exchange-alt');
            
            $conn->commit();
            
            echo json_encode([
                'success' => true, 
                'message' => 'تم التحويل بنجاح',
                'tracking' => $tracking_number,
                'new_balance' => $new_sender_balance
            ]);
            
        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'حدث خطأ: ' . $e->getMessage()]);
        }
        exit;
    }
    
    // البحث عن حساب للتحقق (للتحقق المسبق)
    if (isset($_POST['check_account'])) {
        $account = $conn->real_escape_string($_POST['account'] ?? '');
        
        if (empty($account)) {
            echo json_encode(['success' => false, 'message' => 'الرجاء إدخال رقم الحساب']);
            exit;
        }
        
        if ($account === $user_account) {
            echo json_encode(['success' => false, 'message' => 'هذا حسابك الشخصي']);
            exit;
        }
        
        $recipient = getUserByAccount($account);
        
        if ($recipient) {
            echo json_encode([
                'success' => true, 
                'message' => 'الحساب موجود',
                'name' => $recipient['full_name']
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'رقم الحساب غير موجود']);
        }
        exit;
    }
    
    echo json_encode(['success' => false, 'message' => 'طلب غير صحيح']);
    exit;
}

// جلب آخر 5 تحويلات للمستخدم
$transfers_sql = "SELECT * FROM transactions 
                  WHERE user_id = $user_id AND transaction_type = 'transfer' 
                  ORDER BY created_at DESC LIMIT 5";
$transfers_result = $conn->query($transfers_sql);

// جلب عدد الإشعارات غير المقروءة
$unread_count = getUnreadCount($conn, $user_id);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>تحويل داخلي - SOL</title>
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
            justify-content: space-between;
            padding: 12px 15px;
            z-index: 2000;
            background: transparent;
            pointer-events: none;
        }

        .left-section {
            display: flex;
            align-items: center;
            gap: 8px;
            pointer-events: auto;
        }

        .back-btn {
            background: rgba(247, 147, 26, 0.15);
            border: 1px solid rgba(247, 147, 26, 0.3);
            color: #F7931A;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }

        .back-btn:hover {
            background: #F7931A;
            color: black;
            transform: scale(1.1);
        }

        .logo-img {
            width: 32px;
            height: 32px;
            border-radius: 8px;
        }

        .site-name {
            font-size: 1.2rem;
            font-weight: 700;
            background: linear-gradient(135deg, #F7931A, #FFB347);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .notification-section {
            pointer-events: auto;
            position: relative;
        }

        .notification-icon {
            width: 40px;
            height: 40px;
            background: rgba(247, 147, 26, 0.15);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(247, 147, 26, 0.3);
            text-decoration: none;
            color: #F7931A;
            position: relative;
        }

        .notification-icon:hover {
            background: #F7931A;
            color: black;
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 0.6rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            border: 2px solid white;
        }

        .main-container {
            position: relative;
            z-index: 1;
            max-width: 700px;
            margin: 80px auto 30px;
            padding: 0 15px;
        }

        .page-title {
            text-align: center;
            margin-bottom: 20px;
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

        /* ===== كارت رقم حسابك ===== */
        .your-account-card {
            background: linear-gradient(135deg, rgba(247, 147, 26, 0.15), rgba(255, 179, 71, 0.15));
            backdrop-filter: blur(15px);
            border-radius: 20px;
            padding: 15px 20px;
            margin-bottom: 20px;
            border: 2px solid #F7931A;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 10px 30px rgba(247, 147, 26, 0.2);
        }

        .your-account-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .your-account-icon {
            width: 50px;
            height: 50px;
            background: rgba(247, 147, 26, 0.2);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .your-account-icon i {
            font-size: 24px;
            color: #F7931A;
        }

        .your-account-text h3 {
            font-size: 16px;
            color: #888;
            margin-bottom: 5px;
        }

        .your-account-number {
            font-size: 24px;
            font-weight: 900;
            color: #F7931A;
            letter-spacing: 2px;
            font-family: monospace;
        }

        .your-account-copy {
            background: rgba(247, 147, 26, 0.1);
            border: 1px solid rgba(247, 147, 26, 0.3);
            color: #F7931A;
            padding: 10px 20px;
            border-radius: 30px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .your-account-copy:hover {
            background: #F7931A;
            color: black;
        }

        .balance-card {
            background: rgba(20, 20, 20, 0.7);
            backdrop-filter: blur(15px);
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid rgba(247, 147, 26, 0.2);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .balance-label {
            color: #888;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .balance-label i {
            color: #F7931A;
        }

        .balance-value {
            font-size: 24px;
            font-weight: 700;
            color: #F7931A;
        }

        .transfer-card {
            background: rgba(20, 20, 20, 0.7);
            backdrop-filter: blur(15px);
            border-radius: 28px;
            border: 1px solid rgba(247, 147, 26, 0.15);
            box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.5);
            overflow: hidden;
            margin-bottom: 20px;
        }

        .card-header {
            padding: 20px 22px;
            display: flex;
            align-items: center;
            gap: 15px;
            border-bottom: 1px solid rgba(247, 147, 26, 0.15);
        }

        .header-icon {
            width: 52px;
            height: 52px;
            background: linear-gradient(135deg, rgba(247, 147, 26, 0.15), rgba(255, 179, 71, 0.15));
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .header-icon i {
            font-size: 24px;
            color: #F7931A;
        }

        .header-title h2 {
            font-size: 20px;
            font-weight: 700;
            color: white;
        }

        .card-body {
            padding: 22px;
        }

        .form-group {
            margin-bottom: 20px;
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
        }

        .input-container {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(247, 147, 26, 0.2);
            border-radius: 18px;
            padding: 16px 18px;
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
            width: 24px;
        }

        .form-input {
            flex: 1;
            background: transparent;
            border: none;
            color: white;
            font-size: 16px;
            font-family: 'Tajawal', sans-serif;
        }

        .form-input:focus {
            outline: none;
        }

        .form-input::placeholder {
            color: #555;
        }

        .check-account-btn {
            background: rgba(247, 147, 26, 0.1);
            border: 1px solid rgba(247, 147, 26, 0.3);
            color: #F7931A;
            padding: 8px 16px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            white-space: nowrap;
        }

        .check-account-btn:hover {
            background: #F7931A;
            color: black;
        }

        .account-info {
            margin-top: 10px;
            padding: 12px;
            background: rgba(247, 147, 26, 0.05);
            border-radius: 12px;
            border: 1px solid rgba(247, 147, 26, 0.2);
            display: none;
        }

        .account-info.show {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .account-info i {
            color: #4CAF50;
            font-size: 20px;
        }

        .account-info span {
            color: white;
        }

        .summary-box {
            background: rgba(247, 147, 26, 0.05);
            border-radius: 20px;
            padding: 18px;
            margin: 20px 0;
            border: 1px solid rgba(247, 147, 26, 0.2);
        }

        .summary-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .summary-row:last-child {
            border-bottom: none;
        }

        .summary-label {
            color: #aaa;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .summary-label i {
            color: #F7931A;
        }

        .summary-value {
            font-weight: 600;
            color: white;
            font-size: 16px;
        }

        .transfer-btn {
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

        .transfer-btn:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(247, 147, 26, 0.3);
        }

        .transfer-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .recent-transfers {
            background: rgba(20, 20, 20, 0.5);
            border-radius: 20px;
            padding: 20px;
        }

        .recent-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .recent-title i {
            color: #F7931A;
        }

        .transfer-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .transfer-item:last-child {
            border-bottom: none;
        }

        .transfer-info h4 {
            font-size: 16px;
            margin-bottom: 5px;
        }

        .transfer-info p {
            font-size: 12px;
            color: #888;
        }

        .transfer-amount {
            text-align: left;
        }

        .amount-sent {
            color: #f44336;
            font-weight: 700;
        }

        .amount-received {
            color: #4CAF50;
            font-weight: 700;
        }

        .transfer-tracking {
            font-size: 11px;
            color: #888;
            direction: ltr;
        }

        .confirm-dialog {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) scale(0.9);
            background: rgba(20,20,20,0.98);
            backdrop-filter: blur(15px);
            border-radius: 28px;
            padding: 30px;
            border: 1px solid rgba(247,147,26,0.3);
            box-shadow: 0 30px 60px rgba(0,0,0,0.6);
            z-index: 10000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s;
            max-width: 400px;
            width: 90%;
        }

        .confirm-dialog.show {
            opacity: 1;
            visibility: visible;
            transform: translate(-50%, -50%) scale(1);
        }

        .dialog-icon {
            width: 70px;
            height: 70px;
            background: rgba(247,147,26,0.15);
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
            margin-bottom: 20px;
        }

        .dialog-details {
            background: rgba(0,0,0,0.3);
            border-radius: 18px;
            padding: 18px;
            margin-bottom: 20px;
        }

        .dialog-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .dialog-row:last-child {
            border-bottom: none;
        }

        .dialog-label {
            color: #888;
        }

        .dialog-value {
            color: #F7931A;
            font-weight: 700;
        }

        .dialog-actions {
            display: flex;
            gap: 10px;
        }

        .dialog-btn {
            flex: 1;
            padding: 12px;
            border-radius: 40px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            font-family: 'Tajawal', sans-serif;
        }

        .dialog-btn.confirm {
            background: linear-gradient(135deg, #F7931A, #FFB347);
            color: black;
        }

        .dialog-btn.cancel {
            background: transparent;
            border: 1px solid rgba(247,147,26,0.3);
            color: #F7931A;
        }

        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.7);
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s;
        }

        .overlay.show {
            opacity: 1;
            visibility: visible;
        }

        .custom-toast {
            position: fixed;
            bottom: 20px;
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

        @media (max-width: 480px) {
            .page-title h1 {
                font-size: 32px;
            }
            .input-container {
                flex-wrap: wrap;
            }
            .check-account-btn {
                width: 100%;
                justify-content: center;
            }
            .your-account-card {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            .your-account-info {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <div class="page-title">
            <h1>تحويل داخلي</h1>
            <p>تحويل فوري بين حسابات المنصة</p>
        </div>

        <!-- ===== كارت رقم حسابك (الثابت) ===== -->
        <div class="your-account-card">
            <div class="your-account-info">
                <div class="your-account-icon">
                    <i class="fas fa-id-card"></i>
                </div>
                <div class="your-account-text">
                    <h3>رقم حسابك للتحويلات</h3>
                    <div class="your-account-number" id="yourAccountNumber"><?php echo $your_account_number; ?></div>
                </div>
            </div>
            <button class="your-account-copy" onclick="copyYourAccount()">
                <i class="fas fa-copy"></i> نسخ الرقم
            </button>
        </div>

        <!-- بطاقة الرصيد -->
        <div class="balance-card">
            <span class="balance-label">
                <i class="fas fa-wallet"></i>
                رصيدك الحالي
            </span>
            <span class="balance-value" id="currentBalance"><?php echo number_format($user_balance, 2); ?> USDT</span>
        </div>

        <!-- بطاقة التحويل -->
        <div class="transfer-card">
            <div class="card-header">
                <div class="header-icon">
                    <i class="fas fa-exchange-alt"></i>
                </div>
                <div class="header-title">
                    <h2>تحويل إلى حساب آخر</h2>
                </div>
            </div>
            
            <div class="card-body">
                <!-- رقم حساب المستلم -->
                <div class="form-group">
                    <div class="form-label">
                        <i class="fas fa-id-card"></i>
                        رقم حساب المستلم
                    </div>
                    <div class="input-container">
                        <i class="fas fa-hashtag input-icon"></i>
                        <input type="text" class="form-input" id="toAccount" placeholder="أدخل رقم الحساب (مثال: S1234)" maxlength="20">
                        <button class="check-account-btn" onclick="checkAccount()">
                            <i class="fas fa-search"></i> تحقق
                        </button>
                    </div>
                    <div id="accountInfo" class="account-info"></div>
                </div>

                <!-- المبلغ -->
                <div class="form-group">
                    <div class="form-label">
                        <i class="fas fa-dollar-sign"></i>
                        المبلغ (USDT)
                    </div>
                    <div class="input-container">
                        <i class="fas fa-dollar-sign input-icon"></i>
                        <input type="number" class="form-input" id="amount" placeholder="0.00" min="0.01" step="0.01" oninput="updateSummary()">
                    </div>
                </div>

                <!-- ملخص التحويل -->
                <div class="summary-box" id="summaryBox" style="display: none;">
                    <div class="summary-row">
                        <span class="summary-label"><i class="fas fa-hashtag"></i> رقم الحساب</span>
                        <span class="summary-value" id="summaryAccount">---</span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label"><i class="fas fa-dollar-sign"></i> المبلغ</span>
                        <span class="summary-value" id="summaryAmount">0.00 USDT</span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label"><i class="fas fa-check-circle"></i> الرسوم</span>
                        <span class="summary-value" style="color: #4CAF50;">مجاني</span>
                    </div>
                </div>

                <!-- زر التحويل -->
                <button class="transfer-btn" onclick="showConfirmDialog()" id="transferBtn" disabled>
                    <i class="fas fa-paper-plane"></i>
                    تأكيد التحويل
                </button>
            </div>
        </div>

        <!-- آخر التحويلات -->
        <?php if ($transfers_result->num_rows > 0): ?>
        <div class="recent-transfers">
            <div class="recent-title">
                <i class="fas fa-history"></i>
                آخر التحويلات
            </div>
            
            <?php while ($transfer = $transfers_result->fetch_assoc()): 
                $is_sent = ($transfer['from_account'] ?? '') === $user_account;
            ?>
            <div class="transfer-item">
                <div class="transfer-info">
                    <h4>
                        <?php if ($is_sent): ?>
                            إلى حساب <?php echo $transfer['to_account']; ?>
                        <?php else: ?>
                            من حساب <?php echo $transfer['from_account']; ?>
                        <?php endif; ?>
                    </h4>
                    <p><?php echo timeAgo($transfer['created_at']); ?></p>
                    <div class="transfer-tracking">رقم التتبع: <?php echo $transfer['tracking_number']; ?></div>
                </div>
                <div class="transfer-amount">
                    <span class="<?php echo $is_sent ? 'amount-sent' : 'amount-received'; ?>">
                        <?php echo $is_sent ? '-' : '+'; ?><?php echo number_format($transfer['amount'], 2); ?> USDT
                    </span>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- طبقة التعتيم -->
    <div id="overlay" class="overlay" onclick="hideConfirmDialog()"></div>

    <!-- نافذة تأكيد التحويل -->
    <div id="confirmDialog" class="confirm-dialog">
        <div class="dialog-icon">
            <i class="fas fa-exchange-alt"></i>
        </div>
        <div class="dialog-title">تأكيد التحويل</div>
        
        <div class="dialog-details">
            <div class="dialog-row">
                <span class="dialog-label">رقم الحساب</span>
                <span class="dialog-value" id="confirmAccount">---</span>
            </div>
            <div class="dialog-row">
                <span class="dialog-label">المبلغ</span>
                <span class="dialog-value" id="confirmAmount">0.00 USDT</span>
            </div>
        </div>

        <div class="dialog-actions">
            <button class="dialog-btn confirm" onclick="processTransfer()" id="confirmBtn">تأكيد</button>
            <button class="dialog-btn cancel" onclick="hideConfirmDialog()">إلغاء</button>
        </div>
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
        let currentBalance = <?php echo $user_balance; ?>;
        let verifiedAccount = null;
        const yourAccountNumber = '<?php echo $your_account_number; ?>';

        function copyYourAccount() {
            navigator.clipboard.writeText(yourAccountNumber).then(() => {
                showToast('✅ تم نسخ رقم حسابك');
            }).catch(() => {
                showToast('❌ فشل النسخ', 'error');
            });
        }

        function updateSummary() {
            const account = document.getElementById('toAccount').value.trim();
            const amount = document.getElementById('amount').value;

            document.getElementById('summaryAccount').textContent = account || '---';
            
            if (amount && !isNaN(amount) && amount > 0) {
                document.getElementById('summaryAmount').textContent = parseFloat(amount).toFixed(2) + ' USDT';
                document.getElementById('summaryBox').style.display = 'block';
            } else {
                document.getElementById('summaryBox').style.display = 'none';
            }

            // تمكين/تعطيل زر التحويل
            const transferBtn = document.getElementById('transferBtn');
            if (account && amount && verifiedAccount && parseFloat(amount) <= currentBalance) {
                transferBtn.disabled = false;
            } else {
                transferBtn.disabled = true;
            }
        }

        async function checkAccount() {
            const account = document.getElementById('toAccount').value.trim();
            const accountInfo = document.getElementById('accountInfo');
            
            if (!account) {
                showToast('الرجاء إدخال رقم الحساب', 'error');
                return;
            }

            if (account === yourAccountNumber) {
                accountInfo.innerHTML = `
                    <i class="fas fa-exclamation-circle" style="color: #F7931A;"></i>
                    <span>هذا رقم حسابك الشخصي</span>
                `;
                accountInfo.classList.add('show');
                verifiedAccount = null;
                updateSummary();
                return;
            }

            accountInfo.innerHTML = '<div style="text-align: center; color: #888;"><i class="fas fa-spinner fa-spin"></i> جاري التحقق...</div>';
            accountInfo.classList.add('show');

            try {
                const formData = new FormData();
                formData.append('check_account', '1');
                formData.append('account', account);

                const response = await fetch('transfer.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    verifiedAccount = account;
                    accountInfo.innerHTML = `
                        <i class="fas fa-check-circle" style="color: #4CAF50;"></i>
                        <span>${result.name} - الحساب موجود</span>
                    `;
                } else {
                    verifiedAccount = null;
                    accountInfo.innerHTML = `
                        <i class="fas fa-times-circle" style="color: #f44336;"></i>
                        <span>${result.message}</span>
                    `;
                }
                
                updateSummary();
                
            } catch (error) {
                verifiedAccount = null;
                accountInfo.innerHTML = `
                    <i class="fas fa-exclamation-circle" style="color: #f44336;"></i>
                    <span>حدث خطأ في الاتصال</span>
                `;
            }
        }

        function showConfirmDialog() {
            const account = document.getElementById('toAccount').value.trim();
            const amount = document.getElementById('amount').value;

            if (!verifiedAccount) {
                showToast('الرجاء التحقق من صحة الحساب أولاً', 'error');
                return;
            }

            if (!amount || parseFloat(amount) <= 0) {
                showToast('الرجاء إدخال مبلغ صحيح', 'error');
                return;
            }

            if (parseFloat(amount) > currentBalance) {
                showToast('الرصيد غير كافي', 'error');
                return;
            }

            document.getElementById('confirmAccount').textContent = account;
            document.getElementById('confirmAmount').textContent = parseFloat(amount).toFixed(2) + ' USDT';

            document.getElementById('overlay').classList.add('show');
            document.getElementById('confirmDialog').classList.add('show');
        }

        function hideConfirmDialog() {
            document.getElementById('overlay').classList.remove('show');
            document.getElementById('confirmDialog').classList.remove('show');
        }

        async function processTransfer() {
            const account = document.getElementById('toAccount').value.trim();
            const amount = document.getElementById('amount').value;

            const btn = document.getElementById('confirmBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span class="loading-spinner"></span> جاري التحويل...';
            btn.disabled = true;

            try {
                const formData = new FormData();
                formData.append('transfer', '1');
                formData.append('to_account', account);
                formData.append('amount', amount);

                const response = await fetch('transfer.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    hideConfirmDialog();
                    showToast(result.message + '\nرقم التتبع: ' + result.tracking, 'success');
                    
                    // تحديث الرصيد
                    currentBalance = result.new_balance;
                    document.getElementById('currentBalance').textContent = currentBalance.toFixed(2) + ' USDT';
                    
                    // تفريغ الحقول
                    document.getElementById('toAccount').value = '';
                    document.getElementById('amount').value = '';
                    document.getElementById('accountInfo').classList.remove('show');
                    document.getElementById('summaryBox').style.display = 'none';
                    document.getElementById('transferBtn').disabled = true;
                    
                    setTimeout(() => location.reload(), 2000);
                } else {
                    showToast(result.message, 'error');
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
            } catch (error) {
                showToast('حدث خطأ في الاتصال', 'error');
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        }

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
            
            setTimeout(hideToast, 3000);
        }

        function hideToast() {
            document.getElementById('customToast').classList.remove('show');
        }

        // منع إغلاق النافذة عند النقر داخلها
        document.getElementById('confirmDialog').addEventListener('click', e => e.stopPropagation());
    </script>
    <?php include 'navbar.php'; ?>
</body>
</html>