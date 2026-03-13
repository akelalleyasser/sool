<?php
// =====================================================
// Webhook handler لاستقبال إشعارات OxaPay
// =====================================================

require_once 'config.php';
require_once 'auth.php';
require_once 'OxaPayAPI.php';

// قراءة البيانات الواردة
$payload = file_get_contents('php://input');
$data = json_decode($payload, true);
$headers = getallheaders();

// التحقق من التوقيع
$signature = $headers['HMAC-SHA512'] ?? '';
$oxapay = new OxaPayAPI();

if (!$oxapay->verifyWebhookSignature($payload, $signature)) {
    http_response_code(401);
    die('Invalid signature');
}

// تسجيل الوصول للتصحيح
file_put_contents('oxapay_log.txt', date('Y-m-d H:i:s') . "\n" . $payload . "\n\n", FILE_APPEND);

// معالجة حسب نوع الحدث
if (isset($data['status'])) {
    $status = $data['status'];
    $txId = $data['txID'] ?? '';
    $address = $data['address'] ?? '';
    $amount = floatval($data['amount'] ?? 0);
    $currency = $data['currency'] ?? 'USDT';
    $network = $data['network'] ?? '';
    
    // البحث عن العنوان في قاعدة البيانات
    $address_sql = "SELECT * FROM deposit_addresses WHERE address = '$address'";
    $address_result = $conn->query($address_sql);
    
    if ($address_result && $address_result->num_rows > 0) {
        $addr = $address_result->fetch_assoc();
        $user_id = $addr['user_id'];
        
        // تسجيل المعاملة
        $insert_sql = "INSERT INTO deposit_transactions 
                       (user_id, address_id, tx_id, amount, currency, network, status, webhook_data) 
                       VALUES 
                       ($user_id, {$addr['id']}, '$txId', $amount, '$currency', '$network', '$status', '$payload')";
        $conn->query($insert_sql);
        
        // إذا كان الدفع مؤكداً
        if ($status == 'Paid' || $status == 'paid') {
            // تحديث رصيد المستخدم
            $conn->query("UPDATE users SET balance = balance + $amount WHERE id = $user_id");
            
            // تحديث حالة المعاملة
            $conn->query("UPDATE deposit_transactions SET status = 'paid', confirmed_at = NOW() 
                         WHERE tx_id = '$txId'");
            
            // إضافة إشعار للمستخدم
            $conn->query("INSERT INTO notifications (user_id, title, message, icon) 
                         VALUES ($user_id, '💰 إيداع ناجح', 'تم إضافة $amount USDT إلى رصيدك', 'fa-arrow-down')");
        }
    }
}

http_response_code(200);
echo 'OK';
?>