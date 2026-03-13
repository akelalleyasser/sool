<?php
// =====================================================
// الصفحة الرئيسية - لوحة التحكم
// =====================================================

define('ACCESS_ALLOWED', true);
require_once 'config.php';
require_once 'auth.php';
require_once 'languages.php';
require_once 'theme.php';
include 'header.php';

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

// جلب الإشعارات
$notifications_sql = "SELECT * FROM notifications WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 5";
$notifications_result = $conn->query($notifications_sql);
$notifications = [];
while ($row = $notifications_result->fetch_assoc()) {
    $notifications[] = $row;
}

// جلب خطة الاستثمار النشطة
$plan_sql = "SELECT * FROM investment_plans WHERE user_id = $user_id AND status = 'active' ORDER BY created_at DESC LIMIT 1";
$plan_result = $conn->query($plan_sql);
$active_plan = $plan_result->fetch_assoc();

// جلب آخر 3 معاملات
$transactions_sql = "SELECT * FROM transactions WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 3";
$transactions_result = $conn->query($transactions_sql);
$transactions = [];
while ($row = $transactions_result->fetch_assoc()) {
    $transactions[] = $row;
}

// حساب عدد الإشعارات غير المقروءة
$unread_count = getUnreadCount($conn, $user_id);

// رابط الإحالة مع الدومين
$referral_link = "https://sol.kesug.com/register.php?ref=" . $user['referral_code'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SOL - الرئيسية</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Tajawal', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #000000 0%, #0a0a0a 100%);
            min-height: 100vh;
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
            max-width: 600px;
            margin: 20px auto 80px;
            padding: 0 15px;
        }

        /* ===== أزرار الإجراءات السريعة ===== */
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
        }

        .action-btn {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 14px;
            border-radius: 20px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            text-decoration: none;
            color: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }

        .action-btn i {
            font-size: 16px;
        }

        .action-btn.deposit {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
        }

        .action-btn.withdraw {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }

        .action-btn.transfer {
            background: linear-gradient(135deg, #F7931A, #FFB347);
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(247,147,26,0.3);
        }

        /* ===== بطاقات الرصيد ===== */
        .cards-row {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
        }

        .info-card {
            flex: 1;
            background: rgba(20, 20, 20, 0.7);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 15px;
            border: 1px solid rgba(247, 147, 26, 0.15);
        }

        .card-icon {
            width: 40px;
            height: 40px;
            background: rgba(247, 147, 26, 0.15);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
        }

        .card-icon i {
            font-size: 18px;
            color: #F7931A;
        }

        .card-label {
            color: #888;
            font-size: 12px;
            margin-bottom: 5px;
        }

        .card-value {
            font-size: 18px;
            font-weight: 700;
            color: white;
        }

        .card-value small {
            font-size: 10px;
            color: #F7931A;
            margin-right: 3px;
        }

        /* ===== قسم الإحالات ===== */
        .referral-section {
            background: rgba(247, 147, 26, 0.1);
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid rgba(247, 147, 26, 0.2);
        }

        .referral-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }

        .referral-title i {
            font-size: 24px;
            color: #F7931A;
        }

        .referral-title h3 {
            font-size: 18px;
            color: white;
        }

        .referral-link-box {
            background: rgba(0,0,0,0.3);
            border-radius: 15px;
            padding: 12px 15px;
            border: 1px solid rgba(247, 147, 26, 0.3);
        }

        .referral-link {
            color: #F7931A;
            font-size: 14px;
            direction: ltr;
            text-align: left;
            word-break: break-all;
            margin-bottom: 10px;
            font-family: monospace;
        }

        .copy-btn {
            background: linear-gradient(135deg, #F7931A, #FFB347);
            color: black;
            border: none;
            padding: 8px 15px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
            justify-content: center;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .copy-btn:hover {
            transform: scale(1.02);
        }

        .referral-stats {
            display: flex;
            justify-content: space-between;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        .referral-stats span {
            color: #888;
        }

        .referral-stats strong {
            color: #F7931A;
        }

        .section-title {
            font-size: 18px;
            font-weight: 700;
            color: white;
            margin: 25px 0 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .section-title i {
            color: #F7931A;
        }

        .plan-card {
            background: rgba(20, 20, 20, 0.7);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 20px;
            border: 1px solid rgba(247, 147, 26, 0.2);
        }

        .plan-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .plan-name {
            font-size: 18px;
            font-weight: 700;
            color: #F7931A;
        }

        .plan-status {
            background: rgba(46, 204, 113, 0.15);
            color: #27ae60;
            padding: 4px 12px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
        }

        .plan-details {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 15px;
        }

        .detail-label {
            color: #888;
            font-size: 11px;
            margin-bottom: 5px;
        }

        .detail-value {
            font-size: 16px;
            font-weight: 700;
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

        .transaction-item {
            background: rgba(20, 20, 20, 0.5);
            border-radius: 15px;
            padding: 15px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border: 1px solid rgba(247, 147, 26, 0.1);
        }

        .transaction-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .transaction-icon {
            width: 40px;
            height: 40px;
            background: rgba(247, 147, 26, 0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .transaction-icon i {
            color: #F7931A;
            font-size: 16px;
        }

        .transaction-details h4 {
            font-size: 14px;
            margin-bottom: 3px;
        }

        .transaction-details p {
            font-size: 11px;
            color: #888;
        }

        .transaction-amount {
            text-align: left;
        }

        .amount-value {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 3px;
        }

        .amount-positive {
            color: #4CAF50;
        }

        .amount-negative {
            color: #f44336;
        }

        .transaction-status {
            font-size: 11px;
            padding: 3px 8px;
            border-radius: 20px;
            display: inline-block;
        }

        .status-success {
            background: rgba(76, 175, 80, 0.1);
            color: #4CAF50;
        }

        .status-pending {
            background: rgba(247, 147, 26, 0.1);
            color: #F7931A;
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
            bottom: 80px;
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
            display: none; /* مخفي افتراضياً */
        }

        .custom-toast.show {
            display: flex;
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

        @media (max-width: 480px) {
            .cards-row {
                gap: 8px;
            }
            .card-value {
                font-size: 16px;
            }
            .referral-link {
                font-size: 12px;
            }
        }
    </style>
</head>
<body>
    <!-- الهيدر يأتي من header.php -->

    <div class="main-container">
        <!-- أزرار الإجراءات السريعة -->
        <div class="action-buttons">
            <a href="deposit.php" class="action-btn deposit">
                <i class="fas fa-arrow-down"></i> إيداع
            </a>
            <a href="withdraw.php" class="action-btn withdraw">
                <i class="fas fa-arrow-up"></i> سحب
            </a>
            <a href="transfer.php" class="action-btn transfer">
                <i class="fas fa-exchange-alt"></i> تحويل
            </a>
        </div>

        <!-- بطاقات الرصيد -->
        <div class="cards-row">
            <div class="info-card">
                <div class="card-icon">
                    <i class="fas fa-wallet"></i>
                </div>
                <div class="card-label">الرصيد الحالي</div>
                <div class="card-value"><?php echo number_format($user['balance'], 2); ?> <small>USDT</small></div>
            </div>
            
            <div class="info-card">
                <div class="card-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="card-label">إجمالي الأرباح</div>
                <div class="card-value"><?php echo number_format($user['total_profit'], 2); ?> <small>USDT</small></div>
            </div>
        </div>

        <!-- بطاقات الأرباح -->
        <div class="cards-row">
            <div class="info-card">
                <div class="card-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="card-label">أرباح معلقة</div>
                <div class="card-value"><?php echo number_format($user['pending_profit'], 2); ?> <small>USDT</small></div>
            </div>
            
            <div class="info-card">
                <div class="card-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="card-label">أرباح مسحوبة</div>
                <div class="card-value"><?php echo number_format($user['withdrawn_profit'], 2); ?> <small>USDT</small></div>
            </div>
        </div>

        <!-- قسم الإحالات -->
        <div class="referral-section">
            <div class="referral-title">
                <i class="fas fa-gift"></i>
                <h3>رابط الإحالة</h3>
            </div>
            <p style="color: #aaa; margin-bottom: 15px; font-size: 13px;">
                شارك هذا الرابط لتحصل على <strong style="color: #F7931A;">5% فوراً</strong>
            </p>
            
            <div class="referral-link-box">
                <div class="referral-link" id="referralLink"><?php echo $referral_link; ?></div>
                <button class="copy-btn" onclick="copyReferralLink()">
                    <i class="fas fa-copy"></i> نسخ الرابط
                </button>
            </div>
            
            <div class="referral-stats">
                <span>عدد الإحالات: <strong><?php echo $user['referral_count']; ?></strong></span>
                <span>الأرباح: <strong><?php echo number_format($user['referral_earnings'], 2); ?> USDT</strong></span>
            </div>
        </div>

        <!-- الخطة النشطة -->
        <?php if ($active_plan): ?>
        <div class="section-title">
            <i class="fas fa-rocket"></i> خطتك النشطة
        </div>
        
        <div class="plan-card">
            <div class="plan-header">
                <span class="plan-name"><?php echo $active_plan['plan_name']; ?></span>
                <span class="plan-status">نشطة</span>
            </div>
            
            <div class="plan-details">
                <div>
                    <div class="detail-label">المبلغ</div>
                    <div class="detail-value"><?php echo number_format($active_plan['amount'], 2); ?> USDT</div>
                </div>
                <div>
                    <div class="detail-label">الربح اليومي</div>
                    <div class="detail-value"><?php echo number_format($active_plan['daily_profit'], 2); ?> USDT</div>
                </div>
                <div>
                    <div class="detail-label">الأيام المتبقية</div>
                    <div class="detail-value"><?php echo $active_plan['days_left']; ?></div>
                </div>
            </div>
            
            <?php $progress = (($active_plan['total_days'] - $active_plan['days_left']) / $active_plan['total_days']) * 100; ?>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo $progress; ?>%"></div>
            </div>
        </div>
        <?php else: ?>
        <div style="text-align: center; padding: 30px; background: rgba(20,20,20,0.5); border-radius: 20px; margin: 20px 0;">
            <i class="fas fa-chart-line" style="font-size: 40px; color: #F7931A; opacity: 0.3; margin-bottom: 15px;"></i>
            <p style="color: #888; margin-bottom: 15px;">لا توجد خطة نشطة</p>
            <a href="investment.php" style="background: linear-gradient(135deg, #F7931A, #FFB347); color: black; padding: 12px 30px; border-radius: 30px; text-decoration: none; font-weight: 600;">استثمر الآن</a>
        </div>
        <?php endif; ?>

        <!-- آخر المعاملات -->
        <div class="section-title">
            <i class="fas fa-history"></i> آخر المعاملات
        </div>

        <?php if (empty($transactions)): ?>
        <div class="no-data" style="text-align: center; color: #888; padding: 30px;">
            <i class="fas fa-exchange-alt" style="font-size: 30px; opacity: 0.3;"></i>
            <p style="margin-top: 10px;">لا توجد معاملات</p>
        </div>
        <?php else: ?>
            <?php foreach ($transactions as $tx): ?>
            <div class="transaction-item">
                <div class="transaction-info">
                    <div class="transaction-icon">
                        <?php
                        $icon = 'fa-exchange-alt';
                        if ($tx['transaction_type'] == 'deposit') $icon = 'fa-arrow-down';
                        elseif ($tx['transaction_type'] == 'withdrawal') $icon = 'fa-arrow-up';
                        elseif ($tx['transaction_type'] == 'profit') $icon = 'fa-chart-line';
                        elseif ($tx['transaction_type'] == 'referral') $icon = 'fa-gift';
                        ?>
                        <i class="fas <?php echo $icon; ?>"></i>
                    </div>
                    <div class="transaction-details">
                        <h4>
                            <?php
                            if ($tx['transaction_type'] == 'deposit') echo 'إيداع';
                            elseif ($tx['transaction_type'] == 'withdrawal') echo 'سحب';
                            elseif ($tx['transaction_type'] == 'transfer') echo 'تحويل';
                            elseif ($tx['transaction_type'] == 'profit') echo 'أرباح';
                            elseif ($tx['transaction_type'] == 'referral') echo 'إحالة';
                            ?>
                        </h4>
                        <p><?php echo timeAgo($tx['created_at']); ?></p>
                    </div>
                </div>
                <div class="transaction-amount">
                    <div class="amount-value <?php echo ($tx['transaction_type'] == 'withdrawal') ? 'amount-negative' : 'amount-positive'; ?>">
                        <?php echo ($tx['transaction_type'] == 'withdrawal') ? '-' : '+'; ?><?php echo number_format($tx['amount'], 2); ?> USDT
                    </div>
                    <span class="transaction-status status-<?php echo $tx['status']; ?>">
                        <?php
                        if ($tx['status'] == 'success') echo 'مكتمل';
                        elseif ($tx['status'] == 'pending') echo 'قيد الانتظار';
                        else echo 'فشل';
                        ?>
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- القائمة السفلية -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-btn active"><i class="fas fa-home"></i><span>الرئيسية</span></a>
        <a href="markets.php" class="nav-btn"><i class="fas fa-chart-bar"></i><span>الأسواق</span></a>
        <a href="investment.php" class="nav-btn"><i class="fas fa-chart-line"></i><span>الاستثمار</span></a>
        <a href="records.php" class="nav-btn"><i class="fas fa-history"></i><span>السجلات</span></a>
        <a href="account.php" class="nav-btn"><i class="fas fa-user"></i><span>حسابي</span></a>
    </div>

    <!-- نافذة الإشعار -->
    <div id="customToast" class="custom-toast">
        <div class="toast-icon"><i class="fas fa-check-circle"></i></div>
        <div class="toast-content">
            <div class="toast-title" id="toastTitle">تم</div>
            <div class="toast-message" id="toastMessage"></div>
        </div>
        <div class="toast-close" onclick="hideToast()"><i class="fas fa-times"></i></div>
    </div>

    <!-- نافذة الدعم -->
    <div id="supportModal" class="support-modal">
        <div class="support-modal-content">
            <div class="support-modal-header">
                <h3>📬 الدعم الفني</h3>
                <span class="close-support" onclick="closeSupportModal()">&times;</span>
            </div>
            <form id="supportForm">
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> نوع المشكلة</label>
                    <select id="issueType" class="support-select" required>
                        <option value="">-- اختر --</option>
                        <option value="💰 إيداع">💰 إيداع</option>
                        <option value="💸 سحب">💸 سحب</option>
                        <option value="🔄 تحويل">🔄 تحويل</option>
                        <option value="📊 أرباح">📊 أرباح</option>
                        <option value="🎁 إحالات">🎁 إحالات</option>
                        <option value="🔧 أخرى">🔧 أخرى</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-pencil-alt"></i> الوصف</label>
                    <textarea id="issueDescription" class="support-textarea" rows="4" required></textarea>
                </div>
                <div class="support-actions">
                    <button type="submit" class="support-send-btn" id="sendSupportBtn">إرسال</button>
                    <button type="button" class="support-cancel-btn" onclick="closeSupportModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <style>
        /* أنماط نافذة الدعم */
        .support-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            z-index: 10000;
            justify-content: center;
            align-items: center;
        }
        .support-modal.show { display: flex; }
        .support-modal-content {
            background: #1a1a1a;
            border-radius: 20px;
            width: 90%;
            max-width: 500px;
            padding: 25px;
            border: 2px solid #F7931A;
        }
        .support-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(247,147,26,0.3);
        }
        .support-modal-header h3 { color: #F7931A; }
        .close-support {
            color: #888;
            font-size: 28px;
            cursor: pointer;
        }
        .close-support:hover { color: #F7931A; }
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #888;
            margin-bottom: 8px;
        }
        .support-select, .support-textarea {
            width: 100%;
            padding: 12px;
            background: #2a2a2a;
            border: 1px solid rgba(247,147,26,0.3);
            border-radius: 10px;
            color: white;
        }
        .support-actions {
            display: flex;
            gap: 10px;
        }
        .support-send-btn {
            flex: 2;
            padding: 14px;
            background: linear-gradient(135deg, #F7931A, #FFB347);
            color: black;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
        }
        .support-cancel-btn {
            flex: 1;
            padding: 14px;
            background: transparent;
            border: 1px solid rgba(247,147,26,0.3);
            color: #888;
            border-radius: 10px;
            cursor: pointer;
        }
    </style>

    <script>
        function copyReferralLink() {
            const text = document.getElementById('referralLink').textContent;
            navigator.clipboard.writeText(text).then(() => showToast('تم نسخ الرابط')).catch(() => showToast('فشل النسخ', 'error'));
        }

        function showToast(message, type = 'success') {
            const toast = document.getElementById('customToast');
            document.getElementById('toastTitle').innerText = type === 'success' ? 'تم' : 'خطأ';
            document.getElementById('toastMessage').innerText = message;
            toast.style.borderRightColor = type === 'success' ? '#F7931A' : '#dc3545';
            toast.classList.add('show');
            setTimeout(() => toast.classList.remove('show'), 3000);
        }

        function hideToast() {
            document.getElementById('customToast').classList.remove('show');
        }

        // دوال الدعم
        function openSupportModal() {
            document.getElementById('supportModal').classList.add('show');
        }

        function closeSupportModal() {
            document.getElementById('supportModal').classList.remove('show');
            document.getElementById('supportForm').reset();
        }

        document.getElementById('supportForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const issueType = document.getElementById('issueType').value;
            const description = document.getElementById('issueDescription').value;
            
            if (!issueType || !description) {
                showToast('❌ الرجاء ملء جميع الحقول', 'error');
                return;
            }
            
            const btn = document.getElementById('sendSupportBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span class="loading-spinner"></span> جاري الإرسال...';
            btn.disabled = true;
            
            try {
                const formData = new FormData();
                formData.append('issue_type', issueType);
                formData.append('description', description);
                
                const response = await fetch('submit_ticket.php', { method: 'POST', body: formData });
                const result = await response.json();
                
                if (result.success) {
                    showToast(result.message, 'success');
                    closeSupportModal();
                } else {
                    showToast(result.message, 'error');
                }
            } catch (error) {
                showToast('❌ حدث خطأ في الاتصال', 'error');
            } finally {
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            const supportBtn = document.querySelector('.support-btn');
            if (supportBtn) {
                supportBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    openSupportModal();
                });
            }
        });
    </script>
</body>
</html>