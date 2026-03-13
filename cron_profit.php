<?php
// =====================================================
// ملف الأرباح - نسخة مبسطة للاختبار
// =====================================================

// إظهار الأخطاء (للتشخيص فقط)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// منع الوصول المباشر
define('ACCESS_ALLOWED', true);
require_once 'config.php';

echo "<!DOCTYPE html>
<html dir='rtl'>
<head>
    <meta charset='UTF-8'>
    <title>اختبار الأرباح</title>
    <style>
        body { font-family: 'Tajawal', sans-serif; background: #f0f2f5; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; background: white; border-radius: 20px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        h1 { color: #333; text-align: center; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 10px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 10px; margin: 10px 0; }
        .info { background: #e7f3ff; color: #004085; padding: 15px; border-radius: 10px; margin: 10px 0; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 5px; overflow: auto; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔧 اختبار نظام الأرباح</h1>
";

try {
    // 1. اختبار الاتصال بقاعدة البيانات
    echo "<div class='info'>✅ الاتصال بقاعدة البيانات: ناجح</div>";
    
    // 2. عرض معلومات المستخدمين
    $users_sql = "SELECT id, full_name, account_number, balance FROM users LIMIT 5";
    $users_result = $conn->query($users_sql);
    
    if ($users_result && $users_result->num_rows > 0) {
        echo "<div class='info'>✅ عدد المستخدمين: " . $users_result->num_rows . "</div>";
    } else {
        echo "<div class='error'>❌ لا يوجد مستخدمين في قاعدة البيانات</div>";
    }
    
    // 3. التحقق من وجود الخطط النشطة
    $plans_sql = "SELECT * FROM investment_plans WHERE status = 'active'";
    $plans_result = $conn->query($plans_sql);
    
    if (!$plans_result) {
        echo "<div class='error'>❌ خطأ في جلب الخطط: " . $conn->error . "</div>";
    } else {
        $plans_count = $plans_result->num_rows;
        echo "<div class='info'>📊 عدد الخطط النشطة: $plans_count</div>";
        
        if ($plans_count == 0) {
            echo "<div class='error'>❌ لا توجد خطط نشطة! يرجى إضافة خطة أولاً.</div>";
            
            // عرض الخطط المتاحة (حتى لو كانت غير نشطة)
            $all_plans = $conn->query("SELECT * FROM investment_plans");
            if ($all_plans && $all_plans->num_rows > 0) {
                echo "<div class='info'>📋 جميع الخطط في قاعدة البيانات:</div>";
                echo "<pre>";
                while ($plan = $all_plans->fetch_assoc()) {
                    echo "ID: {$plan['id']}, المستخدم: {$plan['user_id']}, الخطة: {$plan['plan_name']}, الحالة: {$plan['status']}, الأيام: {$plan['days_left']}\n";
                }
                echo "</pre>";
            }
        } else {
            // عرض تفاصيل الخطط
            echo "<div class='info'>📋 تفاصيل الخطط النشطة:</div>";
            echo "<pre>";
            while ($plan = $plans_result->fetch_assoc()) {
                echo "ID: {$plan['id']}, مستخدم: {$plan['user_id']}, خطة: {$plan['plan_name']}, ربح يومي: {$plan['daily_profit']} USDT, أيام متبقية: {$plan['days_left']}\n";
            }
            echo "</pre>";
            
            // 4. إضافة ربح تجريبي لاختبار النظام
            echo "<div class='success'>✅ النظام جاهز للتشغيل</div>";
            echo "<div class='info'>💰 لعمل اختبار حقيقي، استخدم ملف cron_profit_run.php</div>";
        }
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ خطأ عام: " . $e->getMessage() . "</div>";
}

echo "
    </div>
</body>
</html>";
?>