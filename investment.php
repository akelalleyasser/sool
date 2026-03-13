<?php
// =====================================================
// صفحة الاستثمار - نسخة مبسطة ومضمونة
// =====================================================

// إيقاف عرض الأخطاء (لأنها تسبب مشكلة في JSON)
ini_set('display_errors', 0);
error_reporting(0);

define('ACCESS_ALLOWED', true);
require_once 'config.php';
require_once 'auth.php';

// التحقق من تسجيل الدخول
requireLogin();

// جلب بيانات المستخدم الحالي
$user = getCurrentUser();

if (!$user) {
    logoutUser();
    header('Location: login.php');
    exit;
}

$user_id = $user['id'];
$user_balance = $user['balance'];

// جلب الخطط المتاحة
$plans_sql = "SELECT * FROM available_plans WHERE is_active = 1 ORDER BY min_amount ASC";
$plans_result = $conn->query($plans_sql);
$available_plans = [];
while ($row = $plans_result->fetch_assoc()) {
    $available_plans[] = $row;
}

// جلب خطط المستخدم النشطة
$user_plans_sql = "SELECT * FROM investment_plans 
                   WHERE user_id = $user_id AND status = 'active' 
                   ORDER BY created_at DESC";
$user_plans_result = $conn->query($user_plans_sql);
$user_plans = [];
while ($row = $user_plans_result->fetch_assoc()) {
    $user_plans[] = $row;
}

// جلب آخر 5 أرباح للمستخدم
$profits_sql = "SELECT ip.*, ip_plan.plan_name 
                FROM investment_profits ip
                JOIN investment_plans ip_plan ON ip.plan_id = ip_plan.id
                WHERE ip.user_id = $user_id 
                ORDER BY ip.created_at DESC 
                LIMIT 5";
$profits_result = $conn->query($profits_sql);
$recent_profits = [];
while ($row = $profits_result->fetch_assoc()) {
    $recent_profits[] = $row;
}

// =====================================================
// معالجة طلبات AJAX
// =====================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    header('Content-Type: application/json');
    
    // حساب الأرباح المتوقعة
    if (isset($_POST['calculate'])) {
        $plan_id = intval($_POST['plan_id'] ?? 0);
        $amount = floatval($_POST['amount'] ?? 0);
        
        // جلب بيانات الخطة
        $plan = null;
        foreach ($available_plans as $p) {
            if ($p['id'] == $plan_id) {
                $plan = $p;
                break;
            }
        }
        
        if (!$plan) {
            echo json_encode(['success' => false, 'message' => 'الخطة غير موجودة']);
            exit;
        }
        
        if ($amount < $plan['min_amount'] || $amount > $plan['max_amount']) {
            echo json_encode([
                'success' => false, 
                'message' => 'المبلغ خارج النطاق المسموح',
                'min' => $plan['min_amount'],
                'max' => $plan['max_amount']
            ]);
            exit;
        }
        
        $daily_profit = ($amount * $plan['profit_percent'] / 100);
        $monthly_profit = $daily_profit * 30;
        $total_profit = $daily_profit * $plan['duration_days'];
        
        echo json_encode([
            'success' => true,
            'daily' => round($daily_profit, 2),
            'monthly' => round($monthly_profit, 2),
            'total' => round($total_profit, 2)
        ]);
        exit;
    }
    
    // الاشتراك في خطة جديدة
    if (isset($_POST['subscribe'])) {
        $plan_id = intval($_POST['plan_id'] ?? 0);
        $amount = floatval($_POST['amount'] ?? 0);
        
        // جلب بيانات الخطة
        $plan = null;
        foreach ($available_plans as $p) {
            if ($p['id'] == $plan_id) {
                $plan = $p;
                break;
            }
        }
        
        if (!$plan) {
            echo json_encode(['success' => false, 'message' => 'الخطة غير موجودة']);
            exit;
        }
        
        // التحقق من المبلغ
        if ($amount < $plan['min_amount'] || $amount > $plan['max_amount']) {
            echo json_encode(['success' => false, 'message' => 'المبلغ خارج النطاق المسموح']);
            exit;
        }
        
        if ($amount > $user_balance) {
            echo json_encode(['success' => false, 'message' => 'الرصيد غير كافي']);
            exit;
        }
        
        // حساب الربح اليومي
        $daily_profit = ($amount * $plan['profit_percent'] / 100);
        
        // بدء المعاملة
        $conn->begin_transaction();
        
        try {
            // إنشاء الخطة الجديدة
            $insert_sql = "INSERT INTO investment_plans 
                          (user_id, plan_name, amount, profit_percent, daily_profit, total_days, days_left, status) 
                          VALUES 
                          ($user_id, '{$plan['name']}', $amount, {$plan['profit_percent']}, $daily_profit, {$plan['duration_days']}, {$plan['duration_days']}, 'active')";
            
            if (!$conn->query($insert_sql)) {
                throw new Exception($conn->error);
            }
            
            // خصم المبلغ من الرصيد
            $new_balance = $user_balance - $amount;
            $conn->query("UPDATE users SET balance = $new_balance WHERE id = $user_id");
            
            // تسجيل المعاملة
            $tracking = 'INV' . date('Ymd') . rand(1000, 9999);
            $desc = "اشتراك في خطة {$plan['name']} بمبلغ $amount USDT";
            
            $tx_sql = "INSERT INTO transactions (user_id, transaction_type, amount, fee, total_amount, status, description, tracking_number) 
                       VALUES ($user_id, 'investment', $amount, 0, $amount, 'success', '$desc', '$tracking')";
            
            if (!$conn->query($tx_sql)) {
                throw new Exception($conn->error);
            }
            
            // إضافة إشعار
            $conn->query("INSERT INTO notifications (user_id, title, message, icon) 
                         VALUES ($user_id, 'اشتراك في خطة استثمارية', 'تم الاشتراك في خطة {$plan['name']} بمبلغ $amount USDT', 'fa-chart-line')");
            
            $conn->commit();
            
            echo json_encode([
                'success' => true, 
                'message' => 'تم الاشتراك في الخطة بنجاح',
                'new_balance' => $new_balance
            ]);
            
        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'حدث خطأ: ' . $e->getMessage()]);
        }
        exit;
    }
    
    echo json_encode(['success' => false, 'message' => 'طلب غير صحيح']);
    exit;
}

// جلب عدد الإشعارات غير المقروءة
$unread_count = 0;
if (function_exists('getUnreadCount')) {
    $unread_count = getUnreadCount($conn, $user_id);
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الاستثمار - SOL</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #000000 0%, #0a0a0a 100%);
            min-height: 100vh;
            font-family: 'Tajawal', sans-serif;
            color: white;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 20% 50%, rgba(247, 147, 26, 0.03) 0%, transparent 50%),
                        radial-gradient(circle at 80% 80%, rgba(247, 147, 26, 0.03) 0%, transparent 50%);
            pointer-events: none;
            z-index: 0;
        }

        .main-container {
            position: relative;
            z-index: 1;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px 15px 80px;
        }

        .page-title {
            text-align: center;
            margin: 0 0 30px;
        }

        .page-title h1 {
            font-size: 42px;
            font-weight: 900;
            background: linear-gradient(135deg, #F7931A, #FFB347);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
        }

        .page-title p {
            color: #888;
            font-size: 16px;
        }

        .page-title p span {
            color: #F7931A;
            font-weight: 700;
        }

        .balance-card {
            background: rgba(20, 20, 20, 0.7);
            backdrop-filter: blur(15px);
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 30px;
            border: 1px solid rgba(247, 147, 26, 0.2);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .balance-label {
            color: #888;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .balance-label i {
            color: #F7931A;
        }

        .balance-value {
            font-size: 24px;
            font-weight: 700;
            color: #F7931A;
        }

        .section-title {
            font-size: 22px;
            font-weight: 700;
            margin: 30px 0 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            color: #F7931A;
        }

        .plans-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .plan-card {
            background: rgba(20, 20, 20, 0.7);
            backdrop-filter: blur(15px);
            border-radius: 28px;
            padding: 25px;
            border: 1px solid rgba(247, 147, 26, 0.15);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .plan-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #F7931A, #FFB347);
        }

        .plan-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(247, 147, 26, 0.2);
        }

        .plan-name {
            font-size: 22px;
            font-weight: 700;
            color: #F7931A;
            margin-bottom: 15px;
        }

        .plan-range {
            background: rgba(247, 147, 26, 0.1);
            border-radius: 15px;
            padding: 15px;
            margin-bottom: 20px;
            text-align: center;
        }

        .range-label {
            color: #888;
            font-size: 12px;
            margin-bottom: 5px;
        }

        .range-value {
            font-size: 20px;
            font-weight: 700;
            color: white;
        }

        .range-value small {
            font-size: 12px;
            color: #F7931A;
        }

        .plan-details {
            margin-bottom: 20px;
        }

        .detail-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .detail-label {
            color: #888;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .detail-label i {
            color: #F7931A;
        }

        .detail-value {
            font-weight: 600;
            color: white;
        }

        .detail-value.highlight {
            color: #F7931A;
            font-size: 18px;
        }

        .plan-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .calculate-btn {
            flex: 1;
            background: rgba(247, 147, 26, 0.1);
            border: 1px solid rgba(247, 147, 26, 0.3);
            color: #F7931A;
            padding: 12px;
            border-radius: 15px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .calculate-btn:hover {
            background: rgba(247, 147, 26, 0.2);
        }

        .subscribe-btn {
            flex: 1;
            background: linear-gradient(135deg, #F7931A, #FFB347);
            color: black;
            border: none;
            padding: 12px;
            border-radius: 15px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .subscribe-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(247, 147, 26, 0.3);
        }

        .calculation-box {
            background: rgba(0, 0, 0, 0.3);
            border-radius: 15px;
            padding: 15px;
            margin-top: 15px;
            border: 1px solid rgba(247, 147, 26, 0.2);
            display: none;
        }

        .calculation-box.show {
            display: block;
        }

        .calc-input {
            width: 100%;
            background: rgba(0, 0, 0, 0.5);
            border: 1px solid rgba(247, 147, 26, 0.3);
            border-radius: 12px;
            padding: 12px;
            color: white;
            font-size: 16px;
            margin-bottom: 10px;
        }

        .calc-input:focus {
            outline: none;
            border-color: #F7931A;
        }

        .calc-result {
            text-align: center;
            padding: 15px;
            background: rgba(247, 147, 26, 0.05);
            border-radius: 12px;
        }

        .calc-result p {
            color: #888;
            font-size: 14px;
            margin-bottom: 5px;
        }

        .calc-result .result-number {
            color: #F7931A;
            font-size: 24px;
            font-weight: 700;
        }

        .user-plans {
            margin-top: 40px;
        }

        .user-plan-card {
            background: rgba(20, 20, 20, 0.5);
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 15px;
            border: 1px solid rgba(247, 147, 26, 0.1);
        }

        .user-plan-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .user-plan-name {
            font-size: 18px;
            font-weight: 700;
            color: #F7931A;
        }

        .user-plan-status {
            background: rgba(46, 204, 113, 0.15);
            color: #27ae60;
            padding: 4px 12px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
        }

        .user-plan-details {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 15px;
        }

        .user-plan-detail {
            text-align: center;
        }

        .detail-label-small {
            color: #888;
            font-size: 11px;
            margin-bottom: 5px;
        }

        .detail-value-small {
            font-size: 16px;
            font-weight: 600;
            color: white;
        }

        .progress-bar {
            width: 100%;
            height: 6px;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #F7931A, #FFB347);
            border-radius: 10px;
        }

        .profits-section {
            margin-top: 40px;
        }

        .profit-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: rgba(20,20,20,0.3);
            border-radius: 12px;
            margin-bottom: 10px;
            border: 1px solid rgba(247,147,26,0.1);
        }

        .profit-info h4 {
            font-size: 16px;
            margin-bottom: 5px;
        }

        .profit-info p {
            font-size: 12px;
            color: #888;
        }

        .profit-amount {
            color: #4CAF50;
            font-weight: 700;
            font-size: 16px;
        }

        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            display: flex;
            background: rgba(20, 20, 20, 0.95);
            backdrop-filter: blur(15px);
            padding: 8px 5px;
            border-top: 1px solid rgba(247, 147, 26, 0.3);
            z-index: 1000;
            justify-content: space-around;
        }

        .nav-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            color: #888;
            text-decoration: none;
            font-size: 11px;
            transition: all 0.3s;
            padding: 5px 10px;
            border-radius: 10px;
        }

        .nav-btn i {
            font-size: 18px;
        }

        .nav-btn.active {
            color: #F7931A;
            background: rgba(247, 147, 26, 0.1);
        }

        .custom-toast {
            position: fixed;
            bottom: 100px;
            right: 20px;
            left: 20px;
            background: rgba(20,20,20,0.98);
            backdrop-filter: blur(15px);
            border-right: 4px solid #F7931A;
            border-radius: 16px;
            padding: 16px;
            display: flex;
            align-items: center;
            gap: 15px;
            transform: translateY(150%);
            transition: transform 0.3s;
            z-index: 9999;
            max-width: 400px;
            margin: 0 auto;
        }

        .custom-toast.show {
            transform: translateY(0);
        }

        .toast-icon {
            width: 48px;
            height: 48px;
            background: rgba(247,147,26,0.15);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .toast-icon i {
            font-size: 24px;
            color: #F7931A;
        }

        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(0,0,0,0.3);
            border-top-color: black;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        @media (max-width: 768px) {
            .user-plan-details {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .page-title h1 {
                font-size: 32px;
            }
            .plan-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>

    <?php include 'header.php'; ?>

    <div class="main-container">
        <div class="page-title">
            <h1>الاستثمار</h1>
            <p>اختر الخطة المناسبة <span>وحقق أرباحك اليومية</span></p>
        </div>

        <!-- بطاقة الرصيد -->
        <div class="balance-card">
            <span class="balance-label">
                <i class="fas fa-wallet"></i>
                الرصيد المتاح
            </span>
            <span class="balance-value"><?php echo number_format($user_balance, 2); ?> USDT</span>
        </div>

        <!-- الخطط المتاحة -->
        <div class="section-title">
            <i class="fas fa-chart-line"></i>
            الخطط الاستثمارية المتاحة
        </div>

        <div class="plans-grid">
            <?php foreach ($available_plans as $index => $plan): ?>
            <div class="plan-card" id="plan-<?php echo $plan['id']; ?>">
                <div class="plan-name"><?php echo $plan['name']; ?></div>
                
                <div class="plan-range">
                    <div class="range-label">نطاق الاستثمار</div>
                    <div class="range-value">
                        <?php echo number_format($plan['min_amount']); ?> - <?php echo number_format($plan['max_amount']); ?> <small>USDT</small>
                    </div>
                </div>

                <div class="plan-details">
                    <div class="detail-item">
                        <span class="detail-label"><i class="fas fa-percent"></i> العائد اليومي</span>
                        <span class="detail-value highlight"><?php echo $plan['profit_percent']; ?>%</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label"><i class="far fa-calendar-alt"></i> مدة الخطة</span>
                        <span class="detail-value"><?php echo $plan['duration_days']; ?> يوم</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label"><i class="fas fa-clock"></i> السحب</span>
                        <span class="detail-value">يومي</span>
                    </div>
                </div>

                <!-- قسم حساب الأرباح -->
                <div class="calculation-box" id="calc-<?php echo $plan['id']; ?>">
                    <input type="number" class="calc-input" id="amount-<?php echo $plan['id']; ?>" 
                           placeholder="أدخل المبلغ" min="<?php echo $plan['min_amount']; ?>" max="<?php echo $plan['max_amount']; ?>">
                    <div class="calc-result" id="result-<?php echo $plan['id']; ?>">
                        <p>أرباحك اليومية المتوقعة</p>
                        <div class="result-number">0.00 USDT</div>
                    </div>
                </div>

                <!-- أزرار الإجراءات -->
                <div class="plan-actions">
                    <button class="calculate-btn" onclick="toggleCalculate(<?php echo $plan['id']; ?>)">
                        <i class="fas fa-calculator"></i> حساب
                    </button>
                    <button class="subscribe-btn" onclick="subscribePlan(<?php echo $plan['id']; ?>)">
                        <i class="fas fa-check-circle"></i> اشتراك
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- خطط المستخدم النشطة -->
        <?php if (!empty($user_plans)): ?>
        <div class="section-title">
            <i class="fas fa-rocket"></i>
            خططك الاستثمارية النشطة
        </div>

        <div class="user-plans">
            <?php foreach ($user_plans as $plan): ?>
            <div class="user-plan-card">
                <div class="user-plan-header">
                    <span class="user-plan-name"><?php echo $plan['plan_name']; ?></span>
                    <span class="user-plan-status">نشطة</span>
                </div>

                <div class="user-plan-details">
                    <div class="user-plan-detail">
                        <div class="detail-label-small">المبلغ</div>
                        <div class="detail-value-small"><?php echo number_format($plan['amount'], 2); ?> USDT</div>
                    </div>
                    <div class="user-plan-detail">
                        <div class="detail-label-small">الربح اليومي</div>
                        <div class="detail-value-small"><?php echo number_format($plan['daily_profit'], 2); ?> USDT</div>
                    </div>
                    <div class="user-plan-detail">
                        <div class="detail-label-small">الأيام المتبقية</div>
                        <div class="detail-value-small"><?php echo $plan['days_left']; ?> / <?php echo $plan['total_days']; ?></div>
                    </div>
                    <div class="user-plan-detail">
                        <div class="detail-label-small">إجمالي متوقع</div>
                        <div class="detail-value-small"><?php echo number_format($plan['amount'] + ($plan['daily_profit'] * $plan['total_days']), 2); ?> USDT</div>
                    </div>
                </div>

                <?php 
                $progress = (($plan['total_days'] - $plan['days_left']) / $plan['total_days']) * 100;
                ?>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?php echo $progress; ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- آخر الأرباح -->
        <?php if (!empty($recent_profits)): ?>
        <div class="section-title">
            <i class="fas fa-history"></i>
            آخر الأرباح المضافة
        </div>

        <div class="profits-section">
            <?php foreach ($recent_profits as $profit): ?>
            <div class="profit-item">
                <div class="profit-info">
                    <h4><?php echo number_format($profit['amount'], 2); ?> USDT</h4>
                    <p><?php echo $profit['plan_name']; ?> • <?php echo timeAgo($profit['created_at']); ?></p>
                </div>
                <span class="profit-amount">+<?php echo number_format($profit['amount'], 2); ?> USDT</span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- القائمة السفلية -->
    <?php include 'navbar.php'; ?>

    <!-- نافذة الإشعار -->
    <div id="customToast" class="custom-toast">
        <div class="toast-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="toast-content">
            <div class="toast-title" id="toastTitle">تم</div>
            <div class="toast-message" id="toastMessage"></div>
        </div>
        <div class="toast-close" onclick="hideToast()">
            <i class="fas fa-times"></i>
        </div>
    </div>

    <script>
        let currentPlanId = null;

        function toggleCalculate(planId) {
            const calcBox = document.getElementById('calc-' + planId);
            
            // إخفاء باقي صناديق الحساب
            document.querySelectorAll('.calculation-box').forEach(box => {
                if (box.id !== 'calc-' + planId) {
                    box.classList.remove('show');
                }
            });
            
            calcBox.classList.toggle('show');
            
            if (calcBox.classList.contains('show')) {
                currentPlanId = planId;
                const input = document.getElementById('amount-' + planId);
                input.focus();
                
                // إضافة مستمع الحدث للحساب المباشر
                input.addEventListener('input', function() {
                    calculateProfit(planId);
                });
            }
        }

        async function calculateProfit(planId) {
            const amount = document.getElementById('amount-' + planId).value;
            const resultDiv = document.getElementById('result-' + planId);
            
            if (!amount || amount <= 0) {
                resultDiv.innerHTML = '<p>أرباحك اليومية المتوقعة</p><div class="result-number">0.00 USDT</div>';
                return;
            }

            // إظهار مؤشر التحميل
            resultDiv.innerHTML = '<p style="color: #888;">جاري الحساب...</p><div class="result-number"><i class="fas fa-spinner fa-spin"></i></div>';

            try {
                const formData = new FormData();
                formData.append('calculate', '1');
                formData.append('plan_id', planId);
                formData.append('amount', amount);

                const response = await fetch('investment.php', {
                    method: 'POST',
                    body: formData
                });

                if (!response.ok) {
                    throw new Error(`خطأ في الخادم (${response.status})`);
                }

                const result = await response.json();

                if (result.success) {
                    resultDiv.innerHTML = `
                        <p style="color: #888;">الربح اليومي</p>
                        <div class="result-number">${result.daily} USDT</div>
                        <p style="color: #888; font-size: 12px; margin-top: 5px;">
                            شهرياً: ${result.monthly} USDT | إجمالي: ${result.total} USDT
                        </p>
                    `;
                } else {
                    if (result.min && result.max) {
                        resultDiv.innerHTML = `
                            <p style="color: #e74c3c;">
                                المبلغ بين ${result.min} و ${result.max} USDT
                            </p>
                        `;
                    } else {
                        resultDiv.innerHTML = `<p style="color: #e74c3c;">${result.message}</p>`;
                    }
                }
            } catch (error) {
                console.error('Error:', error);
                resultDiv.innerHTML = `<p style="color: #e74c3c;">حدث خطأ في الاتصال: ${error.message}</p>`;
            }
        }

        async function subscribePlan(planId) {
            const amount = document.getElementById('amount-' + planId)?.value;
            
            if (!amount || amount <= 0) {
                showToast('الرجاء إدخال مبلغ الاستثمار', 'error');
                return;
            }

            const btn = event.target.closest('button');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span class="loading-spinner"></span>';
            btn.disabled = true;

            try {
                const formData = new FormData();
                formData.append('subscribe', '1');
                formData.append('plan_id', planId);
                formData.append('amount', amount);

                const response = await fetch('investment.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    showToast(result.message, 'success');
                    
                    // تحديث الرصيد
                    document.querySelector('.balance-value').textContent = 
                        result.new_balance.toFixed(2) + ' USDT';
                    
                    setTimeout(() => location.reload(), 2000);
                } else {
                    showToast(result.message, 'error');
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
            } catch (error) {
                showToast('حدث خطأ في الاتصال', 'error');
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        }

        function showToast(message, type = 'success') {
            const toast = document.getElementById('customToast');
            const title = document.getElementById('toastTitle');
            const msg = document.getElementById('toastMessage');
            const icon = toast.querySelector('.toast-icon i');
            
            if (type === 'success') {
                title.textContent = 'تم';
                icon.className = 'fas fa-check-circle';
                toast.style.borderRightColor = '#F7931A';
            } else {
                title.textContent = 'خطأ';
                icon.className = 'fas fa-exclamation-circle';
                toast.style.borderRightColor = '#dc3545';
            }
            
            msg.textContent = message;
            toast.classList.add('show');
            
            setTimeout(hideToast, 3000);
        }

        function hideToast() {
            document.getElementById('customToast').classList.remove('show');
        }
    </script>
</body>
</html>