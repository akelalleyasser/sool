<?php
// =====================================================
// إدارة الاستثمارات
// =====================================================

define('ACCESS_ALLOWED', true);
require_once '../config.php';
require_once '../auth.php';

requireLogin();
$admin = getCurrentUser();

if ($admin['account_number'] !== 'ADMIN001') {
    header('Location: ../dashboard.php');
    exit;
}

// جلب جميع الاستثمارات
$investments = $conn->query("SELECT i.*, u.full_name, u.email, u.account_number 
                             FROM investment_plans i 
                             LEFT JOIN users u ON i.user_id = u.id 
                             ORDER BY i.created_at DESC");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>الاستثمارات - SOL Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Tajawal', sans-serif; }
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 30px;
            padding: 30px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #333;
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .header h1 i { color: #667eea; }
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th {
            text-align: right;
            padding: 15px 10px;
            background: #f8f9fa;
            color: #333;
        }
        td {
            padding: 15px 10px;
            border-bottom: 1px solid #f0f0f0;
        }
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-active { background: rgba(76,175,80,0.1); color: #4CAF50; }
        .status-completed { background: rgba(52,152,219,0.1); color: #3498db; }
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
        
        <div class="header">
            <h1><i class="fas fa-chart-line"></i> الاستثمارات</h1>
        </div>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>المستخدم</th>
                        <th>الخطة</th>
                        <th>المبلغ</th>
                        <th>الربح اليومي</th>
                        <th>الأيام المتبقية</th>
                        <th>الحالة</th>
                        <th>تاريخ الاشتراك</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($inv = $investments->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div><?php echo htmlspecialchars($inv['full_name']); ?></div>
                            <small style="color:#888;"><?php echo $inv['account_number']; ?></small>
                        </td>
                        <td><?php echo $inv['plan_name']; ?></td>
                        <td><?php echo number_format($inv['amount'], 2); ?> USDT</td>
                        <td><?php echo number_format($inv['daily_profit'], 2); ?> USDT</td>
                        <td><?php echo $inv['days_left']; ?> / <?php echo $inv['total_days']; ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $inv['status']; ?>">
                                <?php echo $inv['status'] == 'active' ? 'نشط' : 'مكتمل'; ?>
                            </span>
                        </td>
                        <td><?php echo date('Y-m-d', strtotime($inv['created_at'])); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>