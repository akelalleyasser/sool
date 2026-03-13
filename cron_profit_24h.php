<?php
// =====================================================
// ملف الأرباح اليومية - للتشغيل التلقائي
// =====================================================

// منع الوصول المباشر
define('ACCESS_ALLOWED', true);
require_once 'config.php';

$today = date('Y-m-d');
$processed_count = 0;
$total_profit = 0;

// بدء المعاملة
$conn->begin_transaction();

try {
    // جلب جميع الخطط النشطة
    $plans_sql = "SELECT * FROM investment_plans WHERE status = 'active' AND days_left > 0";
    $plans_result = $conn->query($plans_sql);
    
    while ($plan = $plans_result->fetch_assoc()) {
        $user_id = $plan['user_id'];
        $plan_id = $plan['id'];
        $profit = floatval($plan['daily_profit']);
        
        // التحقق من عدم إضافة ربح اليوم مسبقاً
        $check_sql = "SELECT id FROM investment_profits 
                      WHERE user_id = $user_id AND plan_id = $plan_id AND profit_date = '$today'";
        $check_result = $conn->query($check_sql);
        
        if ($check_result->num_rows == 0) {
            // إضافة الربح اليومي
            $insert_sql = "INSERT INTO investment_profits (user_id, plan_id, amount, profit_date) 
                           VALUES ($user_id, $plan_id, $profit, '$today')";
            $conn->query($insert_sql);
            
            // تحديث رصيد المستخدم
            $conn->query("UPDATE users SET balance = balance + $profit WHERE id = $user_id");
            $conn->query("UPDATE users SET total_profit = total_profit + $profit WHERE id = $user_id");
            $conn->query("UPDATE users SET pending_profit = pending_profit + $profit WHERE id = $user_id");
            
            $processed_count++;
            $total_profit += $profit;
        }
    }
    
    // تحديث الأيام المتبقية
    $conn->query("UPDATE investment_plans SET days_left = days_left - 1 WHERE status = 'active' AND days_left > 0");
    $conn->query("UPDATE investment_plans SET status = 'completed' WHERE days_left <= 0 AND status = 'active'");
    
    // تسجيل العملية
    $conn->query("INSERT INTO profit_log (last_run, status, plans_processed, total_profit) 
                  VALUES (NOW(), 'success', $processed_count, $total_profit)");
    
    $conn->commit();
    
    // إرجاع نتيجة JSON
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => "✅ تمت إضافة $processed_count أرباح",
        'total' => $total_profit,
        'date' => $today
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>