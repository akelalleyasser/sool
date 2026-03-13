<?php
// =====================================================
// إدارة المعاملات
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

// جلب جميع المعاملات
$transactions = $conn->query("SELECT t.*, u.full_name, u.account_number 
                              FROM transactions t 
                              LEFT JOIN users u ON t.user_id = u.id 
                              ORDER BY t.created_at DESC 
                              LIMIT 500");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>المعاملات - SOL Admin</title>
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
        .header h1 {
            color: #333;
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 30px;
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
        .type-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .type-deposit { background: rgba(76,175,80,0.1); color: #4CAF50; }
        .type-withdrawal { background: rgba(244,67,54,0.1); color: #f44336; }
        .type-transfer { background: rgba(52,152,219,0.1); color: #3498db; }
        .type-profit { background: rgba(247,147,26,0.1); color: #F7931A; }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #667eea;
            text-decoration: none;
        }
        .amount-positive { color: #4CAF50; font-weight: 600; }
        .amount-negative { color: #f44336; font-weight: 600; }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-link"><i class="fas fa-arrow-right"></i> العودة للرئيسية</a>
        
        <div class="header">
            <h1><i class="fas fa-exchange-alt"></i> المعاملات</h1>
        </div>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>المستخدم</th>
                        <th>نوع المعاملة</th>
                        <th>المبلغ</th>
                        <th>الرسوم</th>
                        <th>الصافي</th>
                        <th>الحالة</th>
                        <th>رقم التتبع</th>
                        <th>التاريخ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($tx = $transactions->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div><?php echo htmlspecialchars($tx['full_name'] ?? 'مستخدم'); ?></div>
                            <small style="color:#888;"><?php echo $tx['account_number']; ?></small>
                        </td>
                        <td>
                            <span class="type-badge type-<?php echo $tx['transaction_type']; ?>">
                                <?php 
                                if ($tx['transaction_type'] == 'deposit') echo 'إيداع';
                                elseif ($tx['transaction_type'] == 'withdrawal') echo 'سحب';
                                elseif ($tx['transaction_type'] == 'transfer') echo 'تحويل';
                                elseif ($tx['transaction_type'] == 'profit') echo 'أرباح';
                                else echo $tx['transaction_type'];
                                ?>
                            </span>
                        </td>
                        <td class="<?php echo ($tx['transaction_type'] == 'withdrawal') ? 'amount-negative' : 'amount-positive'; ?>">
                            <?php echo number_format($tx['amount'], 2); ?> USDT
                        </td>
                        <td><?php echo number_format($tx['fee'], 2); ?> USDT</td>
                        <td><?php echo number_format($tx['total_amount'], 2); ?> USDT</td>
                        <td><?php echo $tx['status']; ?></td>
                        <td><small><?php echo $tx['tracking_number']; ?></small></td>
                        <td><?php echo date('Y-m-d H:i', strtotime($tx['created_at'])); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>