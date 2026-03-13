<?php
// =====================================================
// ملف البحث عن المستخدمين
// =====================================================

define('ACCESS_ALLOWED', true);
require_once 'config.php';
require_once 'auth.php';

// التحقق من تسجيل الدخول
requireLogin();
$user = getCurrentUser();
$user_id = $user['id'];

header('Content-Type: application/json');

$q = isset($_GET['q']) ? trim($_GET['q']) : '';

// التحقق من طول الاستعلام
if (strlen($q) < 2) {
    echo json_encode([]);
    exit;
}

// تنظيف المدخلات
$q = $conn->real_escape_string($q);

// استعلام البحث
$sql = "SELECT id, full_name, account_number 
        FROM users 
        WHERE (full_name LIKE '%$q%' OR account_number LIKE '%$q%') 
        AND id != $user_id 
        LIMIT 10";

$result = $conn->query($sql);

if (!$result) {
    echo json_encode([]);
    exit;
}

// تجهيز النتائج
$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = [
        'id' => $row['id'],
        'full_name' => $row['full_name'],
        'account_number' => $row['account_number']
    ];
}

// إرجاع المصفوفة فقط
echo json_encode($users);
?>