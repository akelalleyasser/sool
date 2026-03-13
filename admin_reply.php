<?php
// =====================================================
// رد الأدمن على التذكرة - نسخة مستقرة تماماً
// =====================================================

// إظهار الأخطاء لمساعدتنا في التشخيص (يمكنك إزالتها بعد التثبيت)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// تعريف الثابت للسماح بالوصول
define('ACCESS_ALLOWED', true);

// تضمين الملفات المطلوبة مع مسارات مطلقة
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

header('Content-Type: application/json');

// التحقق من الجلسة
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'الرجاء تسجيل الدخول أولاً']);
    exit;
}

// جلب بيانات المستخدم الحالي
$user_id = $_SESSION['user_id'];
$user_sql = "SELECT * FROM users WHERE id = $user_id";
$user_result = $conn->query($user_sql);

if ($user_result->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => 'المستخدم غير موجود']);
    exit;
}

$user = $user_result->fetch_assoc();

// التحقق من أن المستخدم أدمن (رقم الحساب ADMIN001)
if ($user['account_number'] !== 'ADMIN001') {
    echo json_encode(['success' => false, 'message' => 'غير مصرح لك بهذا الإجراء']);
    exit;
}

// التحقق من أن الطلب POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'طريقة طلب غير صحيحة']);
    exit;
}

// استلام البيانات
$ticket_id = isset($_POST['ticket_id']) ? intval($_POST['ticket_id']) : 0;
$reply = isset($_POST['reply']) ? trim($_POST['reply']) : '';

if ($ticket_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'معرف التذكرة غير صحيح']);
    exit;
}

if (empty($reply)) {
    echo json_encode(['success' => false, 'message' => 'الرجاء كتابة الرد']);
    exit;
}

// جلب معلومات التذكرة
$ticket_sql = "SELECT * FROM support_tickets WHERE id = $ticket_id";
$ticket_result = $conn->query($ticket_sql);

if (!$ticket_result || $ticket_result->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => 'التذكرة غير موجودة']);
    exit;
}

$ticket = $ticket_result->fetch_assoc();
$ticket_user_id = intval($ticket['user_id']);

// تحديث التذكرة
$reply_escaped = $conn->real_escape_string($reply);
$update_sql = "UPDATE support_tickets SET 
               admin_reply = '$reply_escaped', 
               status = 'replied', 
               updated_at = NOW() 
               WHERE id = $ticket_id";

if ($conn->query($update_sql)) {
    // إضافة إشعار للمستخدم مع رابط للتذكرة
$notify_sql = "INSERT INTO notifications (user_id, ticket_id, title, message, icon) 
               VALUES ($ticket_user_id, $ticket_id, '📬 رد على تذكرتك', 'تم الرد على تذكرتك رقم #$ticket_id', 'fa-envelope-open-text')";
    $conn->query($notify_sql);
    
    echo json_encode(['success' => true, 'message' => '✅ تم إرسال الرد بنجاح']);
} else {
    echo json_encode(['success' => false, 'message' => '❌ حدث خطأ في قاعدة البيانات: ' . $conn->error]);
}
?>