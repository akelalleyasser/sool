<?php
// =====================================================
// إدارة المستخدمين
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

// حذف مستخدم
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM users WHERE id = $id AND account_number != 'ADMIN001'");
    header('Location: users.php');
    exit;
}

// بحث عن مستخدم
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$where = '';
if ($search) {
    $where = "WHERE full_name LIKE '%$search%' OR email LIKE '%$search%' OR account_number LIKE '%$search%'";
}

$users = $conn->query("SELECT * FROM users $where ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إدارة المستخدمين - SOL Admin</title>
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
        .search-box {
            display: flex;
            gap: 10px;
        }
        .search-box input {
            padding: 12px 20px;
            border: 2px solid #f0f0f0;
            border-radius: 30px;
            width: 300px;
            font-family: 'Tajawal', sans-serif;
        }
        .search-box button {
            padding: 12px 25px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 30px;
            cursor: pointer;
        }
        .table-container {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            text-align: right;
            padding: 15px 10px;
            background: #f8f9fa;
            color: #333;
            font-weight: 600;
        }
        td {
            padding: 15px 10px;
            border-bottom: 1px solid #f0f0f0;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-success { background: rgba(76,175,80,0.1); color: #4CAF50; }
        .badge-warning { background: rgba(247,147,26,0.1); color: #F7931A; }
        .badge-danger { background: rgba(244,67,54,0.1); color: #f44336; }
        .actions {
            display: flex;
            gap: 10px;
        }
        .btn {
            padding: 6px 12px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .btn-view { background: #667eea; color: white; }
        .btn-delete { background: #ff4757; color: white; }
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
            <h1><i class="fas fa-users"></i> إدارة المستخدمين</h1>
            <form class="search-box" method="GET">
                <input type="text" name="search" placeholder="بحث بالاسم أو البريد أو رقم الحساب..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit"><i class="fas fa-search"></i> بحث</button>
            </form>
        </div>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>المستخدم</th>
                        <th>رقم الحساب</th>
                        <th>الرصيد</th>
                        <th>إجمالي الأرباح</th>
                        <th>الإحالات</th>
                        <th>الحالة</th>
                        <th>تاريخ التسجيل</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $users->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div class="user-info">
                                <div class="user-avatar"><?php echo substr($user['full_name'], 0, 1); ?></div>
                                <div>
                                    <div><?php echo htmlspecialchars($user['full_name']); ?></div>
                                    <small style="color:#888;"><?php echo $user['email']; ?></small>
                                </div>
                            </div>
                        </td>
                        <td><?php echo $user['account_number']; ?></td>
                        <td><?php echo number_format($user['balance'], 2); ?> USDT</td>
                        <td><?php echo number_format($user['total_profit'], 2); ?> USDT</td>
                        <td><?php echo $user['referral_count']; ?></td>
                        <td>
                            <span class="badge <?php echo $user['is_kyc_verified'] ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo $user['is_kyc_verified'] ? 'موثق' : 'غير موثق'; ?>
                            </span>
                        </td>
                        <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                        <td>
                            <div class="actions">
                                <a href="user_details.php?id=<?php echo $user['id']; ?>" class="btn btn-view"><i class="fas fa-eye"></i></a>
                                <?php if ($user['account_number'] !== 'ADMIN001'): ?>
                                <a href="?delete=<?php echo $user['id']; ?>" class="btn btn-delete" onclick="return confirm('حذف المستخدم؟')"><i class="fas fa-trash"></i></a>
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