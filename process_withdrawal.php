<?php
// =====================================================
// معالجة طلبات السحب الفورية
// =====================================================

define('ACCESS_ALLOWED', true);
require_once 'config.php';
require_once 'auth.php';
require_once 'OxaPayWithdraw.php';

requireLogin();
$user = getCurrentUser();
$user_id = $user['id'];

header('Content-Type: application/json');

// التحقق من الطلب
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'طلب غير صحيح']);
    exit;
}

$amount = floatval($_POST['amount'] ?? 0);
$wallet_address = trim($_POST['wallet_address'] ?? '');
$network = $_POST['network'] ?? 'TRON';

// التحقق من المدخلات
if ($amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'المبلغ يجب أن يكون أكبر من صفر']);
    exit;
}

if (empty($wallet_address)) {
    echo json_encode(['success' => false, 'message' => 'عنوان المحفظة مطلوب']);
    exit;
}

// التحقق من أن المستخدم لديه رصيد كافي
$user_check = $conn->query("SELECT withdrawable_profit, balance FROM users WHERE id = $user_id");
$user_data = $user_check->fetch_assoc();

if ($user_data['withdrawable_profit'] < $amount) {
    echo json_encode(['success' => false, 'message' => 'الرصيد غير كافي']);
    exit;
}

// بدء المعاملة
$conn->begin_transaction();

try {
    // حساب الرسوم
    $withdraw = new OxaPayWithdraw();
    $feeInfo = $withdraw->calculateFee($amount, $network);
    
    // التحقق من العنوان
    if (!$withdraw->validateAddress($wallet_address, $network)) {
        throw new Exception('عنوان المحفظة غير صحيح للشبكة المحددة');
    }
    
    // التحقق من رصيد المنصة
    $balanceCheck = $withdraw->checkBalance($amount, $network);
    if (!$balanceCheck['success']) {
        throw new Exception($balanceCheck['error']);
    }
    
    // تنفيذ السحب عبر OxaPay
    $result = $withdraw->autoWithdraw($wallet_address, $amount, $network, 'USDT');
    
    if (!$result['success'] || !isset($result['data']['data']['withdraw_id'])) {
        $errorMsg = $result['data']['message'] ?? 'فشل تنفيذ السحب';
        throw new Exception($errorMsg);
    }
    
    $tx_id = $result['data']['data']['withdraw_id'];
    
    // تحديث رصيد المستخدم
    $new_withdrawable = $user_data['withdrawable_profit'] - $amount;
    $new_balance = $user_data['balance'] - $amount;
    
    $conn->query("UPDATE users SET 
                 withdrawable_profit = $new_withdrawable,
                 balance = $new_balance,
                 withdrawn_profit = withdrawn_profit + $amount
                 WHERE id = $user_id");
    
    // تسجيل المعاملة
    $tracking = 'WITHDRAW_' . date('Ymd') . rand(1000, 9999);
    $conn->query("INSERT INTO transactions 
                 (user_id, transaction_type, amount, fee, total_amount, status, description, tracking_number) 
                 VALUES 
                 ($user_id, 'withdrawal', $amount, {$feeInfo['fee']}, {$feeInfo['net_amount']}, 'success', 'سحب فوري للأرباح', '$tracking')");
    
    // تسجيل في سجل السحوبات
    $conn->query("INSERT INTO auto_withdraw_log 
                 (user_id, amount, network, wallet_address, tx_id, status) 
                 VALUES 
                 ($user_id, $amount, '$network', '$wallet_address', '$tx_id', 'completed')");
    
    // إضافة إشعار للمستخدم
    $conn->query("INSERT INTO notifications 
                 (user_id, title, message, icon) 
                 VALUES 
                 ($user_id, '💰 سحب ناجح', 'تم سحب $amount USDT من أرباحك إلى محفظتك', 'fa-arrow-up')");
    
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'message' => "تم سحب $amount USDT بنجاح",
        'tx_id' => $tx_id,
        'new_balance' => $new_withdrawable
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    
    // تسجيل الفشل
    $conn->query("INSERT INTO auto_withdraw_log 
                 (user_id, amount, network, wallet_address, status, error_message) 
                 VALUES 
                 ($user_id, $amount, '$network', '$wallet_address', 'failed', '{$e->getMessage()}')");
    
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>