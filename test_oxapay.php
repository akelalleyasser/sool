<?php
// =====================================================
// اختبار اتصال OxaPay
// =====================================================

require_once 'oxapay_config.php';
require_once 'OxaPayAPI.php';

echo "<h2>🔧 اختبار OxaPay</h2>";

$oxapay = new OxaPayApi();

// اختبار إنشاء عنوان
echo "<h3>📌 اختبار إنشاء عنوان:</h3>";
$result = $oxapay->generateStaticAddress('TRON', 'TEST_' . time(), 'test@example.com');

if ($result['success']) {
    echo "<p style='color:green;'>✅ نجح الاتصال</p>";
    echo "<pre>";
    print_r($result['data']);
    echo "</pre>";
} else {
    echo "<p style='color:red;'>❌ فشل: " . ($result['error'] ?? 'خطأ غير معروف') . "</p>";
    echo "<pre>";
    print_r($result);
    echo "</pre>";
}
?>