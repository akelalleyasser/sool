<?php
// =====================================================
// ملف إضافة الأرباح التلقائية - كل 24 ساعة
// =====================================================

// منع الوصول المباشر
define('ACCESS_ALLOWED', true);
require_once 'config.php';

// تعيين وقت البدء
$start_time = microtime(true);
$current_time = time();
$today = date('Y-m-d');

// التحقق من آخر مرة تم فيها التشغيل
$log_sql = "SELECT * FROM profit_log ORDER BY id DESC LIMIT 1";
$log_result = $conn->query($log_sql);
$log = $log_result->fetch_assoc();

// إذا تم التشغيل خلال آخر 23 ساعة، نخرج (منع التكرار)
if ($log && $log['last_run']) {
    $last_run_time = strtotime($log['last_run']);
    $time_diff = $current_time - $last_run_time;
    
    if ($time_diff < 82800) { // أقل من 23 ساعة
        $response = [
            'success' => false,
            'message' => 'تم التشغيل مؤخراً',
            'last_run' => date('Y-m-d H:i:s', $last_run_time),
            'next_run' => date('Y-m-d H:i:s', $last_run_time + 86400)
        ];
        echo json_encode($response);
        exit;
    }
}

// بدء المعاملة
$conn->begin_transaction();

try {
    $processed_count = 0;
    $total_profit = 0;
    
    // جلب جميع الخطط النشطة
    $plans_sql = "SELECT * FROM investment_plans WHERE status = 'active' AND days_left > 0";
    $plans_result = $conn->query($plans_sql);
    
    if (!$plans_result) {
        throw new Exception("خطأ في جلب الخطط: " . $conn->error);
    }
    
    $plans_count = $plans_result->num_rows;
    
    while ($plan = $plans_result->fetch_assoc()) {
        $user_id = $plan['user_id'];
        $plan_id = $plan['id'];
        $profit = floatval($plan['daily_profit']);
        $plan_name = $plan['plan_name'];
        
        // التحقق من عدم إضافة ربح اليوم مسبقاً
        $check_sql = "SELECT id FROM investment_profits 
                      WHERE user_id = $user_id AND plan_id = $plan_id AND profit_date = '$today'";
        $check_result = $conn->query($check_sql);
        
        if ($check_result->num_rows == 0) {
            // إضافة الربح اليومي
            $insert_sql = "INSERT INTO investment_profits (user_id, plan_id, amount, profit_date) 
                           VALUES ($user_id, $plan_id, $profit, '$today')";
            
            if (!$conn->query($insert_sql)) {
                throw new Exception("خطأ في إضافة الربح: " . $conn->error);
            }
            
            // تحديث رصيد المستخدم
            $update_balance_sql = "UPDATE users SET balance = balance + $profit WHERE id = $user_id";
            if (!$conn->query($update_balance_sql)) {
                throw new Exception("خطأ في تحديث الرصيد: " . $conn->error);
            }
            
            // تحديث إجمالي الأرباح
            $update_profit_sql = "UPDATE users SET total_profit = total_profit + $profit WHERE id = $user_id";
            if (!$conn->query($update_profit_sql)) {
                throw new Exception("خطأ في تحديث إجمالي الأرباح: " . $conn->error);
            }
            
            // تحديث الأرباح المعلقة
            $update_pending_sql = "UPDATE users SET pending_profit = pending_profit + $profit WHERE id = $user_id";
            if (!$conn->query($update_pending_sql)) {
                throw new Exception("خطأ في تحديث الأرباح المعلقة: " . $conn->error);
            }
            
            // تسجيل المعاملة
            $tracking = 'PRF' . date('Ymd') . rand(1000, 9999);
            $desc = "أرباح يومية من خطة $plan_name";
            
            $tx_sql = "INSERT INTO transactions (user_id, transaction_type, amount, fee, total_amount, status, description, tracking_number) 
                       VALUES ($user_id, 'profit', $profit, 0, $profit, 'success', '$desc', '$tracking')";
            
            if (!$conn->query($tx_sql)) {
                throw new Exception("خطأ في تسجيل المعاملة: " . $conn->error);
            }
            
            // إضافة إشعار
            $notify_sql = "INSERT INTO notifications (user_id, title, message, icon) 
                           VALUES ($user_id, '💰 أرباح يومية', 'تم إضافة $profit USDT أرباح من خطتك الاستثمارية', 'fa-chart-line')";
            
            if (!$conn->query($notify_sql)) {
                throw new Exception("خطأ في إضافة الإشعار: " . $conn->error);
            }
            
            $processed_count++;
            $total_profit += $profit;
        }
    }
    
    // تحديث الأيام المتبقية للخطط
    $update_days_sql = "UPDATE investment_plans SET days_left = days_left - 1 WHERE status = 'active' AND days_left > 0";
    $conn->query($update_days_sql);
    
    // إنهاء الخطط المنتهية
    $complete_plans_sql = "UPDATE investment_plans SET status = 'completed', completed_at = NOW() WHERE days_left <= 0 AND status = 'active'";
    $conn->query($complete_plans_sql);
    
    // تحديث سجل التشغيل
    $update_log_sql = "INSERT INTO profit_log (last_run, status, plans_processed, total_profit) 
                       VALUES (NOW(), 'success', $processed_count, $total_profit)";
    $conn->query($update_log_sql);
    
    $conn->commit();
    
    $execution_time = round(microtime(true) - $start_time, 2);
    
    echo json_encode([
        'success' => true,
        'message' => "✅ تمت إضافة أرباح $processed_count خطة",
        'total_profit' => $total_profit,
        'plans_processed' => $processed_count,
        'execution_time' => $execution_time . ' ثانية',
        'date' => $today,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    
    error_log("خطأ في cron_profit: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>