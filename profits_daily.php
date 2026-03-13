<?php
// =====================================================
// صفحة إدارة الأرباح اليومية - للأدمن
// =====================================================

define('ACCESS_ALLOWED', true);
require_once '../config.php';
require_once '../auth.php';

// التحقق من أن المستخدم أدمن
requireLogin();
$admin = getCurrentUser();

if ($admin['account_number'] !== 'ADMIN001') {
    header('Location: ../dashboard.php');
    exit;
}

// جلب آخر 20 ربح
$profits_sql = "SELECT p.*, u.full_name, u.account_number 
                FROM investment_profits p
                LEFT JOIN users u ON p.user_id = u.id
                ORDER BY p.created_at DESC 
                LIMIT 20";
$profits_result = $conn->query($profits_sql);

// جلب سجل التشغيل
$log_sql = "SELECT * FROM profit_log ORDER BY created_at DESC LIMIT 10";
$log_result = $conn->query($log_sql);

// إحصائيات سريعة
$stats = [];

// عدد الخطط النشطة
$result = $conn->query("SELECT COUNT(*) as count FROM investment_plans WHERE status = 'active'");
$stats['active_plans'] = $result->fetch_assoc()['count'];

// إجمالي الأرباح المدفوعة اليوم
$result = $conn->query("SELECT SUM(amount) as total FROM investment_profits WHERE profit_date = CURDATE()");
$stats['today_profits'] = $result->fetch_assoc()['total'] ?? 0;

// إجمالي الأرباح الكلي
$result = $conn->query("SELECT SUM(amount) as total FROM investment_profits");
$stats['total_profits'] = $result->fetch_assoc()['total'] ?? 0;

// آخر تشغيل
$result = $conn->query("SELECT * FROM profit_log ORDER BY id DESC LIMIT 1");
$last_run = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الأرباح اليومية - SOL Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Tajawal', sans-serif; }
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 30px;
            padding: 30px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }
        h1 {
            color: #333;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        h1 i { color: #667eea; }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-radius: 20px;
            padding: 25px;
            text-align: center;
        }
        .stat-card:nth-child(2) { background: linear-gradient(135deg, #4CAF50, #45a049); }
        .stat-card:nth-child(3) { background: linear-gradient(135deg, #FF9800, #F44336); }
        .stat-card:nth-child(4) { background: linear-gradient(135deg, #9C27B0, #673AB7); }
        .stat-value {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .stat-label {
            font-size: 14px;
            opacity: 0.9;
        }
        .last-run {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .run-btn {
            background: linear-gradient(135deg, #4CAF50, #45a049);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 30px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .run-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .table-container {
            overflow-x: auto;
            margin-bottom: 30px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: #f8f9fa;
            padding: 15px 10px;
            text-align: right;
            color: #333;
        }
        td {
            padding: 12px 10px;
            border-bottom: 1px solid #f0f0f0;
        }
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-success { background: rgba(76,175,80,0.1); color: #4CAF50; }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #667eea;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-link"><i class="fas fa-arrow-right"></i> العودة للرئيسية</a>
        
        <h1><i class="fas fa-calendar-day"></i> إدارة الأرباح اليومية</h1>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['active_plans']; ?></div>
                <div class="stat-label">خطط نشطة</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo number_format($stats['today_profits'], 2); ?> USDT</div>
                <div class="stat-label">أرباح اليوم</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo number_format($stats['total_profits'], 2); ?> USDT</div>
                <div class="stat-label">إجمالي الأرباح</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $last_run ? date('H:i', strtotime($last_run['last_run'])) : '--'; ?></div>
                <div class="stat-label">آخر تشغيل</div>
            </div>
        </div>
        
        <div class="last-run">
            <div>
                <strong>آخر تشغيل:</strong> 
                <?php echo $last_run ? date('Y-m-d H:i:s', strtotime($last_run['last_run'])) : 'لم يتم'; ?>
                <br>
                <strong>التاريخ:</strong> <?php echo date('Y-m-d'); ?>
            </div>
            <button class="run-btn" onclick="runDailyProfit()" id="runBtn">
                <i class="fas fa-play"></i> تشغيل الأرباح اليومية
            </button>
        </div>
        
        <div id="result" style="margin-bottom: 20px; display: none;"></div>
        
        <h2 style="margin-bottom: 20px;">📊 آخر الأرباح المضافة</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>المستخدم</th>
                        <th>رقم الحساب</th>
                        <th>المبلغ</th>
                        <th>تاريخ الربح</th>
                        <th>تاريخ الإضافة</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($profits_result && $profits_result->num_rows > 0): ?>
                        <?php while ($profit = $profits_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $profit['full_name'] ?? 'مستخدم #' . $profit['user_id']; ?></td>
                            <td><?php echo $profit['account_number'] ?? '---'; ?></td>
                            <td><?php echo number_format($profit['amount'], 2); ?> USDT</td>
                            <td><?php echo $profit['profit_date']; ?></td>
                            <td><?php echo date('Y-m-d H:i', strtotime($profit['created_at'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: #888; padding: 40px;">
                                <i class="fas fa-clock" style="font-size: 40px; opacity: 0.3; margin-bottom: 10px;"></i>
                                <p>لا توجد أرباح بعد</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <h2 style="margin-bottom: 20px;">📋 سجل التشغيل</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>وقت التشغيل</th>
                        <th>الحالة</th>
                        <th>الخطط المعالجة</th>
                        <th>إجمالي الأرباح</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($log_result && $log_result->num_rows > 0): ?>
                        <?php while ($log = $log_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $log['last_run'] ? date('Y-m-d H:i:s', strtotime($log['last_run'])) : '-'; ?></td>
                            <td><span class="badge badge-success"><?php echo $log['status']; ?></span></td>
                            <td><?php echo $log['plans_processed']; ?></td>
                            <td><?php echo number_format($log['total_profit'], 2); ?> USDT</td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align: center;">لا يوجد سجل</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
    async function runDailyProfit() {
        const btn = document.getElementById('runBtn');
        const resultDiv = document.getElementById('result');
        
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري التشغيل...';
        btn.disabled = true;
        resultDiv.style.display = 'none';
        
        try {
            const response = await fetch('/investment_daily.php');
            const data = await response.json();
            
            resultDiv.style.display = 'block';
            
            if (data.success) {
                resultDiv.innerHTML = `
                    <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 10px;">
                        <i class="fas fa-check-circle"></i> ${data.message}<br>
                        💰 إجمالي الأرباح: ${data.total_profit} USDT<br>
                        📊 الخطط المعالجة: ${data.plans_processed}
                    </div>
                `;
                setTimeout(() => location.reload(), 2000);
            } else {
                resultDiv.innerHTML = `
                    <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 10px;">
                        <i class="fas fa-exclamation-circle"></i> ${data.message || data.error}<br>
                        ⏱️ آخر تشغيل: ${data.last_run || ''}
                    </div>
                `;
            }
        } catch (error) {
            resultDiv.innerHTML = '<div style="background: #f8d7da; color: #721c24; padding: 15px;">خطأ في الاتصال</div>';
        } finally {
            btn.innerHTML = '<i class="fas fa-play"></i> تشغيل الأرباح اليومية';
            btn.disabled = false;
        }
    }
    </script>
</body>
</html>