<?php
// اختبار بسيط للاتصال بقاعدة البيانات
define('ACCESS_ALLOWED', true);
require_once 'config.php';

echo "<h2>اختبار الاتصال بقاعدة البيانات</h2>";

if ($conn) {
    echo "<p style='color:green;'>✅ الاتصال بقاعدة البيانات ناجح</p>";
    
    $result = $conn->query("SHOW TABLES");
    echo "<p>📊 الجداول الموجودة:</p><ul>";
    while ($row = $result->fetch_array()) {
        echo "<li>" . $row[0] . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color:red;'>❌ فشل الاتصال</p>";
}
?>