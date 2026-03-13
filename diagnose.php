<?php
// =====================================================
// ملف تشخيص شامل للموقع
// =====================================================

define('ACCESS_ALLOWED', true);
require_once 'config.php';

echo "<!DOCTYPE html>
<html dir='rtl'>
<head>
    <meta charset='UTF-8'>
    <title>تشخيص الموقع - SOL</title>
    <style>
        body { font-family: 'Tajawal', sans-serif; background: #f0f2f5; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; background: white; border-radius: 20px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        h1 { color: #333; text-align: center; margin-bottom: 30px; }
        h2 { color: #444; margin: 20px 0 10px; border-bottom: 2px solid #667eea; padding-bottom: 5px; }
        .success { background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin: 5px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin: 5px 0; }
        .warning { background: #fff3cd; color: #856404; padding: 10px; border-radius: 5px; margin: 5px 0; }
        .info { background: #e7f3ff; color: #004085; padding: 10px; border-radius: 5px; margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th { background: #f8f9fa; padding: 10px; text-align: right; }
        td { padding: 8px; border-bottom: 1px solid #eee; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0; }
        .stat-card { background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 20px; border-radius: 10px; text-align: center; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔍 تشخيص موقع SOL</h1>
";

// =============================================
// 1. فحص الاتصال بقاعدة البيانات
// =============================================
echo "<h2>📊 1. فحص قاعدة البيانات</h2>";

if ($conn) {
    echo "<div class='success'>✅ الاتصال بقاعدة البيانات: ناجح</div>";
    
    // معلومات قاعدة البيانات
    $db_name = $conn->query("SELECT DATABASE() as db")->fetch_assoc()['db'];
    echo "<div class='info'>📁 اسم قاعدة البيانات: " . $db_name . "</div>";
    
    // عدد الجداول
    $tables = $conn->query("SHOW TABLES");
    echo "<div class='info'>📋 عدد الجداول: " . $tables->num_rows . "</div>";
} else {
    echo "<div class='error'>❌ فشل الاتصال بقاعدة البيانات</div>";
}

// =============================================
// 2. إحصائيات المستخدمين
// =============================================
echo "<h2>👥 2. إحصائيات المستخدمين</h2>";

$users_count = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
$active_today = $conn->query("SELECT COUNT(*) as c FROM users WHERE DATE(last_login) = CURDATE()")->fetch_assoc()['c'];
$admins = $conn->query("SELECT COUNT(*) as c FROM users WHERE account_number = 'ADMIN001'")->fetch_assoc()['c'];

echo "<div class='stats-grid'>";
echo "<div class='stat-card'><div style='font-size:28px;'>$users_count</div><div>إجمالي المستخدمين</div></div>";
echo "<div class='stat-card' style='background: linear-gradient(135deg, #4CAF50, #45a049);'><div style='font-size:28px;'>$active_today</div><div>نشط اليوم</div></div>";
echo "<div class='stat-card' style='background: linear-gradient(135deg, #FF9800, #F44336);'><div style='font-size:28px;'>$admins</div><div>حسابات أدمن</div></div>";
echo "</div>";

// عرض آخر 5 مستخدمين
$recent_users = $conn->query("SELECT id, full_name, email, account_number, created_at FROM users ORDER BY id DESC LIMIT 5");
echo "<h3>🆕 آخر المستخدمين</h3>";
echo "<table><tr><th>ID</th><th>الاسم</th><th>البريد</th><th>رقم الحساب</th></tr>";
while ($user = $recent_users->fetch_assoc()) {
    echo "<tr><td>{$user['id']}</td><td>{$user['full_name']}</td><td>{$user['email']}</td><td>{$user['account_number']}</td></tr>";
}
echo "</table>";

// =============================================
// 3. إحصائيات الاستثمار
// =============================================
echo "<h2>💰 3. إحصائيات الاستثمار</h2>";

$active_plans = $conn->query("SELECT COUNT(*) as c FROM investment_plans WHERE status = 'active'")->fetch_assoc()['c'];
$total_invested = $conn->query("SELECT SUM(amount) as t FROM investment_plans")->fetch_assoc()['t'] ?? 0;
$total_profits_paid = $conn->query("SELECT SUM(amount) as t FROM investment_profits")->fetch_assoc()['t'] ?? 0;

echo "<div class='stats-grid'>";
echo "<div class='stat-card' style='background: linear-gradient(135deg, #9C27B0, #673AB7);'><div style='font-size:28px;'>$active_plans</div><div>خطط نشطة</div></div>";
echo "<div class='stat-card' style='background: linear-gradient(135deg, #2196F3, #1976D2);'><div style='font-size:28px;'>" . number_format($total_invested, 2) . " USDT</div><div>إجمالي الاستثمارات</div></div>";
echo "<div class='stat-card' style='background: linear-gradient(135deg, #4CAF50, #45a049);'><div style='font-size:28px;'>" . number_format($total_profits_paid, 2) . " USDT</div><div>أرباح مدفوعة</div></div>";
echo "</div>";

// آخر 5 أرباح
$recent_profits = $conn->query("SELECT p.*, u.full_name FROM investment_profits p LEFT JOIN users u ON p.user_id = u.id ORDER BY p.id DESC LIMIT 5");
echo "<h3>💰 آخر الأرباح</h3>";
if ($recent_profits->num_rows > 0) {
    echo "<table><tr><th>المستخدم</th><th>المبلغ</th><th>التاريخ</th></tr>";
    while ($profit = $recent_profits->fetch_assoc()) {
        echo "<tr><td>{$profit['full_name']}</td><td>" . number_format($profit['amount'], 2) . " USDT</td><td>{$profit['created_at']}</td></tr>";
    }
    echo "</table>";
} else {
    echo "<div class='warning'>⚠️ لا توجد أرباح بعد</div>";
}

// =============================================
// 4. سجل تشغيل الأرباح
// =============================================
echo "<h2>⏰ 4. سجل تشغيل الأرباح</h2>";

// التحقق من وجود جدول profit_log
$table_check = $conn->query("SHOW TABLES LIKE 'profit_log'");
if ($table_check->num_rows == 0) {
    echo "<div class='error'>❌ جدول profit_log غير موجود</div>";
} else {
    $last_run = $conn->query("SELECT * FROM profit_log ORDER BY id DESC LIMIT 1")->fetch_assoc();
    if ($last_run) {
        echo "<div class='success'>✅ آخر تشغيل: " . $last_run['last_run'] . "</div>";
        echo "<div class='info'>📊 تمت معالجة " . $last_run['plans_processed'] . " خطط</div>";
        echo "<div class='info'>💰 إجمالي الأرباح: " . number_format($last_run['total_profit'], 2) . " USDT</div>";
    } else {
        echo "<div class='warning'>⚠️ لم يتم تشغيل الأرباح بعد</div>";
    }
}

// =============================================
// 5. فحص الملفات المهمة
// =============================================
echo "<h2>📁 5. فحص الملفات المهمة</h2>";

$important_files = [
    'config.php', 'auth.php', 'login.php', 'dashboard.php', 'messages.php',
    'api/messages.php', 'navbar.php', 'header.php', 'languages.php', 'theme.php',
    'admin/index.php', 'admin/users.php'
];

echo "<table><tr><th>الملف</th><th>الحالة</th></tr>";
foreach ($important_files as $file) {
    if (file_exists($file)) {
        echo "<tr><td>$file</td><td><span class='success'>✅ موجود</span></td></tr>";
    } else {
        echo "<tr><td>$file</td><td><span class='error'>❌ غير موجود</span></td></tr>";
    }
}
echo "</table>";

// =============================================
// 6. معلومات النظام
// =============================================
echo "<h2>🖥️ 6. معلومات النظام</h2>";

echo "<div class='info'>📅 تاريخ اليوم: " . date('Y-m-d H:i:s') . "</div>";
echo "<div class='info'>🌐 رابط الموقع: https://sol.kesug.com</div>";
echo "<div class='info'>🔧 إصدار PHP: " . phpversion() . "</div>";
echo "<div class='info'>🗄️ إصدار MySQL: " . $conn->server_info . "</div>";

echo "</div></body></html>";
?>