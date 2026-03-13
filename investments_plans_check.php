<?php
// =====================================================
// ملف التحقق من الخطط الاستثمارية
// =====================================================

define('ACCESS_ALLOWED', true);
require_once 'config.php';

echo "<h2>🔍 التحقق من الخطط الاستثمارية</h2>";

// عرض جميع الخطط
$plans = $conn->query("SELECT * FROM investment_plans");
echo "<h3>📊 جميع الخطط (" . $plans->num_rows . ")</h3>";
echo "<table border='1' cellpadding='8' style='border-collapse: collapse;'>";
echo "<tr><th>ID</th><th>المستخدم</th><th>الخطة</th><th>المبلغ</th><th>الربح اليومي</th><th>الحالة</th><th>الأيام</th></tr>";
while ($plan = $plans->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$plan['id']}</td>";
    echo "<td>{$plan['user_id']}</td>";
    echo "<td>{$plan['plan_name']}</td>";
    echo "<td>{$plan['amount']} USDT</td>";
    echo "<td>{$plan['daily_profit']} USDT</td>";
    echo "<td>{$plan['status']}</td>";
    echo "<td>{$plan['days_left']}/{$plan['total_days']}</td>";
    echo "</tr>";
}
echo "</table>";

// عرض آخر 10 أرباح
$profits = $conn->query("SELECT * FROM investment_profits ORDER BY created_at DESC LIMIT 10");
echo "<h3>💰 آخر 10 أرباح</h3>";
if ($profits->num_rows > 0) {
    echo "<table border='1' cellpadding='8' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>المستخدم</th><th>الخطة</th><th>المبلغ</th><th>التاريخ</th></tr>";
    while ($profit = $profits->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$profit['id']}</td>";
        echo "<td>{$profit['user_id']}</td>";
        echo "<td>{$profit['plan_id']}</td>";
        echo "<td>{$profit['amount']} USDT</td>";
        echo "<td>{$profit['profit_date']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>لا توجد أرباح بعد</p>";
}
?>