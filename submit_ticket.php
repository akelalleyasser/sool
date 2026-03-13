<?php
// =====================================================
// استلام تذكرة الدعم وحفظها في قاعدة البيانات
// =====================================================

define('ACCESS_ALLOWED', true);
require_once 'config.php';
require_once 'auth.php';

header('Content-Type: application/json');

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'الرجاء تسجيل الدخول أولاً']);
    exit;
}

$user = getCurrentUser();
$user_id = $user['id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'طريقة طلب غير صحيحة']);
    exit;
}

// استلام البيانات
$issue_type = $conn->real_escape_string($_POST['issue_type'] ?? '');
$description = $conn->real_escape_string($_POST['description'] ?? '');

// التحقق من البيانات
if (empty($issue_type) || empty($description)) {
    echo json_encode(['success' => false, 'message' => 'الرجاء ملء جميع الحقول']);
    exit;
}

// حفظ التذكرة في قاعدة البيانات
$sql = "INSERT INTO support_tickets 
        (user_id, user_name, user_email, user_account, issue_type, description, status) 
        VALUES 
        ($user_id, '{$user['full_name']}', '{$user['email']}', '{$user['account_number']}', '$issue_type', '$description', 'new')";

if ($conn->query($sql)) {
    $ticket_id = $conn->insert_id;
    
    // إضافة إشعار للمستخدم بتأكيد الاستلام
    addNotification($conn, $user_id, '📬 تذكرة دعم', 
                   "تم استلام تذكرتك رقم #$ticket_id. سنقوم بالرد عليك قريباً", 
                   'fa-headset');
    
    echo json_encode([
        'success' => true, 
        'message' => '✅ تم إرسال تذكرتك بنجاح',
        'ticket_id' => $ticket_id
    ]);
} else {
    echo json_encode(['success' => false, 'message' => '❌ حدث خطأ في حفظ التذكرة']);
}
?>