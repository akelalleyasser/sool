<?php
// =====================================================
// ملف تشغيل الأرباح الفعلي - كل 5 دقائق
// =====================================================

// إظهار الأخطاء للتشخيص
error_reporting(E_ALL);
ini_set('display_errors', 1);

define('ACCESS_ALLOWED', true);
require_once 'config.php';

// بدء المعاملة
$conn->begin_transaction();

try {
    // إنشاء جدول الأرباح إذا لم يكن موجوداً
    $conn->query("CREATE TABLE IF NOT EXISTS investment_profits_5min (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        plan_id INT NOT NULL,
        amount DECIMAL(15,4) NOT NULL,
        profit_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user (user_id),
        INDEX idx_plan (plan_id),
        INDEX idx_time (profit_time)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // جلب جميع الخطط النشطة
    $plans_sql = "SELECT * FROM investment_plans WHERE status = 'active' AND days_left > 0";
    $plans_result = $conn->query($plans_sql);
    
    if (!$plans_result) {
        throw new Exception("خطأ في جلب الخطط: " . $conn->error);
    }
    
    $processed_count = 0;
    $total_profit = 0;
    $profit_factor = 1 / 288; // جزء من 288 من الربح اليومي
    
    while ($plan = $plans_result->fetch_assoc()) {
        $user_id = $plan['user_id'];
        $plan_id = $plan['id'];
        $daily_profit = floatval($plan['daily_profit']);
        $profit_5min = round($daily_profit * $profit_factor, 4);
        $plan_name = $plan['plan_name'];
        
        // التحقق من عدم إضافة ربح في آخر 5 دقائق
        $check_sql = "SELECT id FROM investment_profits_5min 
                      WHERE user_id = $user_id AND plan_id = $plan_id 
                      AND profit_time > DATE_SUB(NOW(), INTERVAL 5 MINUTE)";
        $check_result = $conn->query($check_sql);
        
        if ($check_result->num_rows == 0) {
            // إضافة الربح
            $insert_sql = "INSERT INTO investment_profits_5min (user_id, plan_id, amount, profit_time) 
                           VALUES ($user_id, $plan_id, $profit_5min, NOW())";
            if (!$conn->query($insert_sql)) {
                throw new Exception("خطأ في إضافة الربح: " . $conn->error);
            }
            
            // تحديث رصيد المستخدم
            $conn->query("UPDATE users SET balance = balance + $profit_5min WHERE id = $user_id");
            $conn->query("UPDATE users SET total_profit = total_profit + $profit_5min WHERE id = $user_id");
            $conn->query("UPDATE users SET pending_profit = pending_profit + $profit_5min WHERE id = $user_id");
            
            // تسجيل المعاملة
            $tracking = 'PRF5_' . date('YmdHis') . rand(100, 999);
            $conn->query("INSERT INTO transactions (user_id, transaction_type, amount, fee, total_amount, status, description, tracking_number) 
                         VALUES ($user_id, 'profit', $profit_5min, 0, $profit_5min, 'success', 'أرباح كل 5 دقائق من خطة $plan_name', '$tracking')");
            
            // إضافة إشعار
            $conn->query("INSERT INTO notifications (user_id, title, message, icon) 
                         VALUES ($user_id, '⚡ أرباح كل 5 دقائق', 'تم إضافة $profit_5min USDT أرباح', 'fa-chart-line')");
            
            $processed_count++;
            $total_profit += $profit_5min;
        }
    }
    
    // تحديث الأيام المتبقية للخطط (مرة واحدة في اليوم)
    if (date('H:i') == '00:00') {
        $conn->query("UPDATE investment_plans SET days_left = days_left - 1 WHERE status = 'active' AND days_left > 0");
        $conn->query("UPDATE investment_plans SET status = 'completed' WHERE days_left <= 0");
    }
    
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'message' => "✅ تمت إضافة $processed_count أرباح",
        'total' => $total_profit,
        'time' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>