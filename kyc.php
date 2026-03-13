<?php
// =====================================================
// إدارة طلبات التحقق KYC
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

// الموافقة على طلب KYC
if (isset($_GET['approve'])) {
    $id = intval($_GET['approve']);
    $conn->query("UPDATE kyc_requests SET status = 'approved', reviewed_at = NOW() WHERE id = $id");
    $conn->query("UPDATE users SET is_kyc_verified = 1 WHERE id = (SELECT user_id FROM kyc_requests WHERE id = $id)");
    header('Location: kyc.php');
    exit;
}

// رفض طلب KYC
if (isset($_GET['reject'])) {
    $id = intval($_GET['reject']);
    $conn->query("UPDATE kyc_requests SET status = 'rejected', reviewed_at = NOW() WHERE id = $id");
    header('Location: kyc.php');
    exit;
}

// جلب جميع طلبات KYC
$kyc_requests = $conn->query("SELECT k.*, u.full_name, u.email, u.account_number 
                              FROM kyc_requests k 
                              LEFT JOIN users u ON k.user_id = u.id 
                              ORDER BY FIELD(k.status, 'pending', 'approved', 'rejected'), k.created_at DESC");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>طلبات التحقق KYC - SOL Admin</title>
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
        .status-approved { background: rgba(76,175,80,0.1); color: #4CAF50; }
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
        .btn-view { background: #667eea; color: white; }
        .btn-approve { background: #4CAF50; color: white; }
        .btn-reject { background: #f44336; color: white; }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #667eea;
            text-decoration: none;
        }
        .image-link {
            color: #667eea;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-link"><i class="fas fa-arrow-right"></i> العودة للرئيسية</a>
        
        <div class="header">
            <h1><i class="fas fa-id-card"></i> طلبات التحقق KYC</h1>
            <?php
            $pending = $conn->query("SELECT COUNT(*) as count FROM kyc_requests WHERE status = 'pending'")->fetch_assoc()['count'];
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
                        <th>الاسم الكامل</th>
                        <th>نوع الهوية</th>
                        <th>رقم الهوية</th>
                        <th>الصور</th>
                        <th>الحالة</th>
                        <th>تاريخ الطلب</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($kyc = $kyc_requests->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div><?php echo htmlspecialchars($kyc['full_name']); ?></div>
                            <small style="color:#888;"><?php echo $kyc['email']; ?></small>
                        </td>
                        <td><?php echo htmlspecialchars($kyc['full_name']); ?></td>
                        <td><?php echo $kyc['id_type']; ?></td>
                        <td><?php echo $kyc['id_number']; ?></td>
                        <td>
                            <a href="../uploads/<?php echo $kyc['front_image']; ?>" target="_blank" class="image-link">أمامي</a> |
                            <a href="../uploads/<?php echo $kyc['back_image']; ?>" target="_blank" class="image-link">خلفي</a> |
                            <a href="../uploads/<?php echo $kyc['selfie_image']; ?>" target="_blank" class="image-link">سيلفي</a>
                        </td>
                        <td>
                            <span class="status-badge status-<?php echo $kyc['status']; ?>">
                                <?php 
                                if ($kyc['status'] == 'pending') echo 'قيد الانتظار';
                                elseif ($kyc['status'] == 'approved') echo 'مقبول';
                                else echo 'مرفوض';
                                ?>
                            </span>
                        </td>
                        <td><?php echo date('Y-m-d', strtotime($kyc['created_at'])); ?></td>
                        <td>
                            <div class="actions">
                                <?php if ($kyc['status'] == 'pending'): ?>
                                    <a href="?approve=<?php echo $kyc['id']; ?>" class="btn btn-approve" onclick="return confirm('موافقة على الطلب؟')"><i class="fas fa-check"></i> قبول</a>
                                    <a href="?reject=<?php echo $kyc['id']; ?>" class="btn btn-reject" onclick="return confirm('رفض الطلب؟')"><i class="fas fa-times"></i> رفض</a>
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