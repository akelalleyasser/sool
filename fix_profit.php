<?php
// =====================================================
// تشغيل الأرباح يدوياً - حل فوري
// =====================================================

define('ACCESS_ALLOWED', true);
require_once 'config.php';

echo "<h2>🔧 تشغيل الأرباح يدوياً</h2>";

$today = date('Y-m-d');
$processed = 0;
$total = 0;

// جلب جميع الخطط النشطة
$plans = $conn->query("SELECT * FROM investment_plans WHERE status = 'active' AND days_left > 0");

if ($plans->num_rows == 0) {
    die("<p style='color:red;'>❌ لا توجد خطط نشطة!</p>");
}

echo "<p>✅ تم العثور على " . $plans->num_rows . " خطط نشطة</p>";

while ($plan = $plans->fetch_assoc()) {
    $user_id = $plan['user_id'];
    $plan_id = $plan['id'];
    $profit = $plan['daily_profit'];
    
    echo "<p>➡️ معالجة خطة: {$plan['plan_name']} - ربح يومي: $profit USDT</p>";
    
    // إضافة الربح
    $insert = $conn->query("INSERT INTO investment_profits (user_id, plan_id, amount, profit_date) 
                            VALUES ($user_id, $plan_id, $profit, '$today')");
    
    if ($insert) {
        // تحديث رصيد المستخدم
        $conn->query("UPDATE users SET balance = balance + $profit WHERE id = $user_id");
        $conn->query("UPDATE users SET total_profit = total_profit + $profit WHERE id = $user_id");
        
        $processed++;
        $total += $profit;
        echo "<p style='color:green;'>✅ تمت إضافة $profit USDT للمستخدم $user_id</p>";
    }
}

// إنشاء جدول سجل التشغيل إذا لم يكن موجوداً
$conn->query("CREATE TABLE IF NOT EXISTS profit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    last_run TIMESTAMP NULL,
    status VARCHAR(50),
    plans_processed INT DEFAULT 0,
    total_profit DECIMAL(15,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// تسجيل التشغيل
$conn->query("INSERT INTO profit_log (last_run, status, plans_processed, total_profit) 
              VALUES (NOW(), 'success', $processed, $total)");

echo "<p style='color:green; font-size:18px; font-weight:bold;'>✅ تمت إضافة $processed أرباح بإجمالي $total USDT</p>";
echo "<p>🔄 حدث الصفحة بعد 3 ثواني...</p>";
echo "<script>setTimeout(() => location.href = 'diagnose.php', 3000);</script>";
?>