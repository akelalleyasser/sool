<?php
// =====================================================
// لوحة تحكم الأدمن الرئيسية
// =====================================================

define('ACCESS_ALLOWED', true);
require_once '../config.php';
require_once '../auth.php';

// التحقق من تسجيل الدخول
requireLogin();
$admin = getCurrentUser();

// التحقق من أن المستخدم أدمن (رقم حساب خاص)
if ($admin['account_number'] !== 'ADMIN001') {
    header('Location: ../dashboard.php');
    exit;
}

// إحصائيات سريعة
$stats = [];

// عدد المستخدمين
$result = $conn->query("SELECT COUNT(*) as count FROM users");
$stats['total_users'] = $result->fetch_assoc()['count'];

// المستخدمين النشطين اليوم
$result = $conn->query("SELECT COUNT(*) as count FROM users WHERE last_login >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
$stats['active_today'] = $result->fetch_assoc()['count'];

// المستخدمين الموثقين (KYC)
$result = $conn->query("SELECT COUNT(*) as count FROM users WHERE is_kyc_verified = 1");
$stats['verified_users'] = $result->fetch_assoc()['count'];

// إجمالي الرصيد في المنصة
$result = $conn->query("SELECT SUM(balance) as total FROM users");
$stats['total_balance'] = $result->fetch_assoc()['total'] ?? 0;

// إجمالي الأرباح المدفوعة
$result = $conn->query("SELECT SUM(total_profit) as total FROM users");
$stats['total_profits'] = $result->fetch_assoc()['total'] ?? 0;

// عدد المعاملات اليوم
$result = $conn->query("SELECT COUNT(*) as count FROM transactions WHERE DATE(created_at) = CURDATE()");
$stats['today_transactions'] = $result->fetch_assoc()['count'];

// طلبات السحب المعلقة
$result = $conn->query("SELECT COUNT(*) as count FROM withdrawals WHERE status = 'pending'");
$stats['pending_withdrawals'] = $result->fetch_assoc()['count'];

// التذاكر الجديدة
$result = $conn->query("SELECT COUNT(*) as count FROM support_tickets WHERE status = 'new'");
$stats['new_tickets'] = $result->fetch_assoc()['count'];

// آخر 5 مستخدمين مسجلين
$recent_users = $conn->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");

// آخر 5 معاملات
$recent_transactions = $conn->query("SELECT t.*, u.full_name FROM transactions t LEFT JOIN users u ON t.user_id = u.id ORDER BY t.created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الأدمن - SOL</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Tajawal', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        /* ===== القائمة الجانبية ===== */
        .sidebar {
            position: fixed;
            top: 0;
            right: 0;
            width: 280px;
            height: 100vh;
            background: linear-gradient(135deg, #1e1e2f 0%, #2d2d3a 100%);
            box-shadow: -5px 0 20px rgba(0,0,0,0.2);
            padding: 30px 0;
            overflow-y: auto;
            z-index: 1000;
        }

        .sidebar-header {
            text-align: center;
            padding: 0 20px 30px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header h2 {
            color: #fff;
            font-size: 24px;
            margin-bottom: 5px;
        }

        .sidebar-header h2 span {
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .sidebar-header p {
            color: #888;
            font-size: 14px;
        }

        .admin-badge {
            background: rgba(102, 126, 234, 0.2);
            border: 1px solid #667eea;
            color: #667eea;
            padding: 5px 15px;
            border-radius: 30px;
            font-size: 12px;
            display: inline-block;
            margin-top: 10px;
        }

        .sidebar-menu {
            padding: 20px;
        }

        .menu-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            color: #888;
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s;
            margin-bottom: 5px;
        }

        .menu-item i {
            width: 24px;
            font-size: 18px;
        }

        .menu-item:hover {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
        }

        .menu-item.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .menu-item .badge {
            background: #ff4757;
            color: white;
            padding: 2px 8px;
            border-radius: 30px;
            font-size: 10px;
            margin-right: auto;
        }

        /* ===== المحتوى الرئيسي ===== */
        .main-content {
            margin-right: 280px;
            padding: 30px;
        }

        .top-bar {
            background: white;
            border-radius: 20px;
            padding: 15px 25px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .page-title h1 {
            font-size: 24px;
            color: #333;
        }

        .page-title p {
            color: #888;
            font-size: 14px;
            margin-top: 5px;
        }

        .admin-profile {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .admin-avatar {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
            font-weight: 700;
        }

        .admin-info h4 {
            color: #333;
            font-size: 16px;
        }

        .admin-info p {
            color: #888;
            font-size: 13px;
        }

        /* ===== بطاقات الإحصائيات ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
            border-radius: 50%;
            transform: translate(30px, -30px);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }

        .stat-icon i {
            font-size: 30px;
            color: white;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #888;
            font-size: 14px;
        }

        .stat-change {
            position: absolute;
            top: 20px;
            left: 20px;
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
            padding: 5px 10px;
            border-radius: 30px;
            font-size: 12px;
        }

        /* ===== أقسام المحتوى ===== */
        .content-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .content-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .card-header h3 {
            color: #333;
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-header h3 i {
            color: #667eea;
        }

        .card-header a {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
        }

        .user-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .user-item:last-child {
            border-bottom: none;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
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
            font-weight: 600;
        }

        .user-details h4 {
            color: #333;
            font-size: 15px;
            margin-bottom: 3px;
        }

        .user-details p {
            color: #888;
            font-size: 12px;
        }

        .user-badge {
            padding: 4px 12px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-verified {
            background: rgba(76, 175, 80, 0.1);
            color: #4CAF50;
        }

        .badge-pending {
            background: rgba(247, 147, 26, 0.1);
            color: #F7931A;
        }

        .transaction-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .transaction-icon {
            width: 40px;
            height: 40px;
            background: rgba(102, 126, 234, 0.1);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #667eea;
        }

        .transaction-details h4 {
            color: #333;
            font-size: 14px;
            margin-bottom: 3px;
        }

        .transaction-details p {
            color: #888;
            font-size: 11px;
        }

        .transaction-amount {
            font-weight: 700;
        }

        .amount-positive { color: #4CAF50; }
        .amount-negative { color: #f44336; }

        /* ===== روابط سريعة ===== */
        .quick-links {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }

        .quick-link {
            background: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            text-decoration: none;
            transition: all 0.3s;
        }

        .quick-link:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }

        .quick-link i {
            font-size: 30px;
            color: #667eea;
            margin-bottom: 10px;
        }

        .quick-link span {
            display: block;
            color: #333;
            font-weight: 600;
            font-size: 14px;
        }

        /* ===== للأجهزة المتوسطة ===== */
        @media (max-width: 1024px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(100%);
                transition: transform 0.3s;
            }
            .sidebar.show {
                transform: translateX(0);
            }
            .main-content {
                margin-right: 0;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- القائمة الجانبية -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2><span>SOL</span> Admin</h2>
            <p>لوحة التحكم</p>
            <div class="admin-badge">
                <i class="fas fa-crown"></i> 
                <a href="payment_methods.php" class="menu-item">
    <i class="fas fa-credit-card"></i>
    <span>طرق الدفع</span>
                </a>مدير النظام
            </div>
            <a href="profits.php" class="menu-item">
    <i class="fas fa-chart-line"></i>
    <span>إدارة الأرباح</span>
            </a>
        </div>
        <!-- روابط سريعة -->
<div class="quick-links">
    <a href="users.php" class="quick-link">
        <i class="fas fa-users"></i>
        <span>المستخدمين</span>
        <a href="payment_methods.php" class="quick-link">
    <i class="fas fa-credit-card"></i>
    <span>طرق الدفع</span>
        </a>
    </a>
    <a href="withdrawals.php" class="quick-link">
        <i class="fas fa-arrow-up"></i>
        <span>السحوبات</span>
    </a>
    <a href="kyc.php" class="quick-link">
        <i class="fas fa-id-card"></i>
        <span>طلبات KYC</span>
    </a>
    <a href="investments.php" class="quick-link">
        <i class="fas fa-chart-line"></i>
        <span>الاستثمارات</span>
    </a>
    <a href="transactions.php" class="quick-link">
        <i class="fas fa-exchange-alt"></i>
        <span>المعاملات</span>
    </a>
    <a href="tickets.php" class="quick-link">
        <i class="fas fa-headset"></i>
        <span>الدعم</span>
    </a>
        </div>
        
        <div class="sidebar-menu">
            <a href="index.php" class="menu-item active">
                <i class="fas fa-home"></i>
                <span>الرئيسية</span>
            </a>
            <a href="users.php" class="menu-item">
                <i class="fas fa-users"></i>
                <span>المستخدمين</span>
                <span class="badge"><?php echo $stats['total_users']; ?></span>
            </a>
            <a href="transactions.php" class="menu-item">
                <i class="fas fa-exchange-alt"></i>
                <span>المعاملات</span>
            </a>
            <a href="withdrawals.php" class="menu-item">
                <i class="fas fa-arrow-up"></i>
                <span>طلبات السحب</span>
                <?php if ($stats['pending_withdrawals'] > 0): ?>
                <span class="badge"><?php echo $stats['pending_withdrawals']; ?></span>
                <?php endif; ?>
            </a>
            <a href="deposits.php" class="menu-item">
                <i class="fas fa-arrow-down"></i>
                <span>الإيداعات</span>
            </a>
            <a href="investments.php" class="menu-item">
                <i class="fas fa-chart-line"></i>
                <span>الاستثمارات</span>
            </a>
            <a href="kyc.php" class="menu-item">
                <i class="fas fa-id-card"></i>
                <span>طلبات KYC</span>
            </a>
            <a href="tickets.php" class="menu-item">
                <i class="fas fa-headset"></i>
                <span>الدعم الفني</span>
                <?php if ($stats['new_tickets'] > 0): ?>
                <span class="badge"><?php echo $stats['new_tickets']; ?></span>
                <?php endif; ?>
            </a>
            <a href="settings.php" class="menu-item">
                <i class="fas fa-cog"></i>
                <span>الإعدادات</span>
            </a>
            <a href="../logout.php" class="menu-item" style="margin-top: 20px; color: #ff4757;">
                <i class="fas fa-sign-out-alt"></i>
                <span>تسجيل خروج</span>
            </a>
        </div>
    </div>

    <!-- المحتوى الرئيسي -->
    <div class="main-content">
        <!-- الشريط العلوي -->
        <div class="top-bar">
            <div class="page-title">
                <h1>مرحباً بك في لوحة التحكم</h1>
                <p>آخر تحديث: <?php echo date('Y-m-d H:i:s'); ?></p>
            </div>
            <div class="admin-profile">
                <div class="admin-info">
                    <h4><?php echo $admin['full_name']; ?></h4>
                    <p>مدير النظام</p>
                </div>
                <div class="admin-avatar">
                    <?php echo substr($admin['full_name'], 0, 1); ?>
                </div>
            </div>
        </div>

        <!-- بطاقات الإحصائيات -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['total_users']); ?></div>
                <div class="stat-label">إجمالي المستخدمين</div>
                <div class="stat-change">
                    <i class="fas fa-arrow-up"></i> <?php echo $stats['active_today']; ?> نشط اليوم
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-wallet"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['total_balance'], 2); ?> USDT</div>
                <div class="stat-label">إجمالي الرصيد</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['total_profits'], 2); ?> USDT</div>
                <div class="stat-label">إجمالي الأرباح</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-value"><?php echo $stats['verified_users']; ?></div>
                <div class="stat-label">مستخدمين موثقين</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-value"><?php echo $stats['pending_withdrawals']; ?></div>
                <div class="stat-label">طلبات سحب معلقة</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-headset"></i>
                </div>
                <div class="stat-value"><?php echo $stats['new_tickets']; ?></div>
                <div class="stat-label">تذاكر دعم جديدة</div>
            </div>
        </div>

        <!-- آخر المستخدمين والمعاملات -->
        <div class="content-grid">
            <!-- آخر المستخدمين -->
            <div class="content-card">
                <div class="card-header">
                    <h3><i class="fas fa-user-plus"></i> آخر المستخدمين</h3>
                    <a href="users.php">عرض الكل <i class="fas fa-arrow-left"></i></a>
                </div>
                
                <?php while ($user = $recent_users->fetch_assoc()): ?>
                <div class="user-item">
                    <div class="user-info">
                        <div class="user-avatar">
                            <?php echo substr($user['full_name'], 0, 1); ?>
                        </div>
                        <div class="user-details">
                            <h4><?php echo htmlspecialchars($user['full_name']); ?></h4>
                            <p><?php echo $user['email']; ?></p>
                        </div>
                    </div>
                    <span class="user-badge <?php echo $user['is_kyc_verified'] ? 'badge-verified' : 'badge-pending'; ?>">
                        <?php echo $user['is_kyc_verified'] ? 'موثق' : 'غير موثق'; ?>
                    </span>
                </div>
                <?php endwhile; ?>
            </div>

            <!-- آخر المعاملات -->
            <div class="content-card">
                <div class="card-header">
                    <h3><i class="fas fa-history"></i> آخر المعاملات</h3>
                    <a href="transactions.php">عرض الكل <i class="fas fa-arrow-left"></i></a>
                </div>
                
                <?php while ($tx = $recent_transactions->fetch_assoc()): ?>
                <div class="transaction-item">
                    <div class="transaction-icon">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <div class="transaction-details">
                        <h4><?php echo htmlspecialchars($tx['full_name'] ?? 'مستخدم'); ?></h4>
                        <p><?php echo $tx['transaction_type']; ?> • <?php echo timeAgo($tx['created_at']); ?></p>
                    </div>
                    <div class="transaction-amount <?php echo ($tx['transaction_type'] == 'withdrawal') ? 'amount-negative' : 'amount-positive'; ?>">
                        <?php echo ($tx['transaction_type'] == 'withdrawal') ? '-' : '+'; ?><?php echo number_format($tx['amount'], 2); ?> USDT
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- روابط سريعة -->
        <div class="quick-links">
            <a href="users.php" class="quick-link">
                <i class="fas fa-users"></i>
                <span>إدارة المستخدمين</span>
            </a>
            <a href="withdrawals.php" class="quick-link">
                <i class="fas fa-arrow-up"></i>
                <span>طلبات السحب</span>
            </a>
            <a href="tickets.php" class="quick-link">
                <i class="fas fa-headset"></i>
                <span>الدعم الفني</span>
            </a>
            <a href="kyc.php" class="quick-link">
                <i class="fas fa-id-card"></i>
                <span>طلبات KYC</span>
            </a>
            <a href="investments.php" class="quick-link">
                <i class="fas fa-chart-line"></i>
                <span>الاستثمارات</span>
            </a>
            <a href="settings.php" class="quick-link">
                <i class="fas fa-cog"></i>
                <span>الإعدادات</span>
            </a>
        </div>
    </div>
</body>
</html>