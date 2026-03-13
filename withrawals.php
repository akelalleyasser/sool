<?php
// =====================================================
// إدارة طلبات السحب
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

// تحديث حالة السحب
if (isset($_GET['approve'])) {
    $id = intval($_GET['approve']);
    $conn->query("UPDATE withdrawals SET status = 'approved', processed_at = NOW() WHERE id = $id");
    header('Location: withdrawals.php');
    exit;
}

if (isset($_GET['reject'])) {
    $id = intval($_GET['reject']);
    $conn->query("UPDATE withdrawals SET status = 'rejected', processed_at = NOW() WHERE id = $id");
    header('Location: withdrawals.php');
    exit;
}

if (isset($_GET['complete'])) {
    $id = intval($_GET['complete']);
    $conn->query("UPDATE withdrawals SET status = 'completed', processed_at = NOW() WHERE id = $id");
    header('Location: withdrawals.php');
    exit;
}

$withdrawals = $conn->query("SELECT w.*, u.full_name, u.email FROM withdrawals w LEFT JOIN users u ON w.user_id = u.id ORDER BY FIELD(w.status, 'pending', 'approved', 'completed', 'rejected'), w.created_at DESC");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>طلبات السحب - SOL Admin</title>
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
        .pending-count {
            background: #ff4757;
            color: white;
            padding: 5px 15px;
            border-radius: 30px;
            font-size: 14px;
        }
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
        .status-pending { background: rgba(247,147,26,0.1); color: #F7931A; }
        .status-approved { background: rgba(52,152,219,0.1); color: #3498db; }
        .status-completed { background: rgba(76,175,80,0.1); color: #4CAF50; }
        .status-rejected { background: rgba(244,67,54,0.1); color: #f44336; }
        .actions {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        .btn {
            padding: 6px 12px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 11px;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }
        .btn-approve { background: #3498db; color: white; }
        .btn-complete { background: #4CAF50; color: white; }
        .btn-reject { background: #f44336; color: white; }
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
            <h1><i class="fas fa-arrow-up"></i> طلبات السحب</h1>
            <?php
            $pending = $conn->query("SELECT COUNT(*) as count FROM withdrawals WHERE status = 'pending'")->fetch_assoc()['count'];
            if ($pending > 0):
            ?>
            <span class="pending-count"><?php echo $pending; ?> طلبات معلقة</span>
            <?php endif; ?>
        </div>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>المستخدم</th>
                        <th>المبلغ</th>
                        <th>الشبكة</th>
                        <th>العنوان</th>
                        <th>الرسوم</th>
                        <th>المستلم</th>
                        <th>الحالة</th>
                        <th>التاريخ</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($w = $withdrawals->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div><?php echo htmlspecialchars($w['full_name']); ?></div>
                            <small style="color:#888;"><?php echo $w['email']; ?></small>
                        </td>
                        <td><?php echo number_format($w['amount'], 2); ?> USDT</td>
                        <td><?php echo $w['network']; ?></td>
                        <td><small><?php echo substr($w['wallet_address'], 0, 10); ?>...</small></td>
                        <td><?php echo number_format($w['fee'], 2); ?> USDT</td>
                        <td><?php echo number_format($w['receive_amount'], 2); ?> USDT</td>
                        <td>
                            <span class="status-badge status-<?php echo $w['status']; ?>">
                                <?php 
                                if ($w['status'] == 'pending') echo 'قيد الانتظار';
                                elseif ($w['status'] == 'approved') echo 'تمت الموافقة';
                                elseif ($w['status'] == 'completed') echo 'مكتمل';
                                else echo 'مرفوض';
                                ?>
                            </span>
                        </td>
                        <td><?php echo date('Y-m-d', strtotime($w['created_at'])); ?></td>
                        <td>
                            <div class="actions">
                                <?php if ($w['status'] == 'pending'): ?>
                                    <a href="?approve=<?php echo $w['id']; ?>" class="btn btn-approve" onclick="return confirm('موافقة على السحب؟')"><i class="fas fa-check"></i> موافقة</a>
                                    <a href="?reject=<?php echo $w['id']; ?>" class="btn btn-reject" onclick="return confirm('رفض السحب؟')"><i class="fas fa-times"></i> رفض</a>
                                <?php elseif ($w['status'] == 'approved'): ?>
                                    <a href="?complete=<?php echo $w['id']; ?>" class="btn btn-complete" onclick="return confirm('تأكيد إتمام السحب؟')"><i class="fas fa-check-double"></i> إتمام</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>