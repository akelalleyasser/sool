<?php
// =====================================================
// صفحة السجلات - عرض جميع المعاملات
// =====================================================

define('ACCESS_ALLOWED', true);
require_once 'config.php';
require_once 'auth.php';
require_once 'languages.php';
require_once 'theme.php';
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

// معالجة طلبات AJAX
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['get_transactions'])) {
    header('Content-Type: application/json');
    
    $type = $_POST['type'] ?? 'all';
    $date_range = $_POST['date_range'] ?? 'all';
    
    // بناء استعلام SQL حسب الفلاتر
    $where = "WHERE user_id = $user_id";
    
    // فلتر حسب النوع
    if ($type !== 'all') {
        $where .= " AND transaction_type = '$type'";
    }
    
    // فلتر حسب التاريخ
    if ($date_range !== 'all') {
        switch ($date_range) {
            case 'today':
                $where .= " AND DATE(created_at) = CURDATE()";
                break;
            case 'yesterday':
                $where .= " AND DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
                break;
            case 'week':
                $where .= " AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                break;
            case 'month':
                $where .= " AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                break;
            case 'year':
                $where .= " AND created_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
                break;
        }
    }
    
    // جلب المعاملات
    $sql = "SELECT * FROM transactions $where ORDER BY created_at DESC";
    $result = $conn->query($sql);
    
    $transactions = [];
    while ($row = $result->fetch_assoc()) {
        $transactions[] = $row;
    }
    
    echo json_encode(['success' => true, 'transactions' => $transactions]);
    exit;
}

// جلب جميع المعاملات للعرض الأول
$sql = "SELECT * FROM transactions WHERE user_id = $user_id ORDER BY created_at DESC";
$transactions_result = $conn->query($sql);

// جلب عدد الإشعارات غير المقروءة
$unread_count = getUnreadCount($conn, $user_id);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>السجلات - SOL</title>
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

        .top-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 15px;
            z-index: 2000;
            background: transparent;
            pointer-events: none;
        }

        .left-section {
            display: flex;
            align-items: center;
            gap: 8px;
            pointer-events: auto;
        }

        .back-btn {
            background: rgba(247, 147, 26, 0.15);
            border: 1px solid rgba(247, 147, 26, 0.3);
            color: #F7931A;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }

        .back-btn:hover {
            background: #F7931A;
            color: black;
            transform: scale(1.1);
        }

        .logo-img {
            width: 32px;
            height: 32px;
            border-radius: 8px;
        }

        .site-name {
            font-size: 1.2rem;
            font-weight: 700;
            background: linear-gradient(135deg, #F7931A, #FFB347);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .notification-section {
            pointer-events: auto;
            position: relative;
        }

        .notification-icon {
            width: 40px;
            height: 40px;
            background: rgba(247, 147, 26, 0.15);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(247, 147, 26, 0.3);
            text-decoration: none;
            color: #F7931A;
            position: relative;
        }

        .notification-icon:hover {
            background: #F7931A;
            color: black;
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 0.6rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            border: 2px solid white;
        }

        .main-container {
            position: relative;
            z-index: 1;
            max-width: 1200px;
            margin: 80px auto 30px;
            padding: 0 15px;
        }

        .page-title {
            text-align: center;
            margin-bottom: 30px;
        }

        .page-title h1 {
            font-size: 42px;
            font-weight: 900;
            background: linear-gradient(135deg, #F7931A, #FFB347);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 5px;
        }

        .filters-container {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            align-items: center;
            flex-wrap: wrap;
            background: rgba(20, 20, 20, 0.5);
            backdrop-filter: blur(10px);
            border-radius: 50px;
            padding: 15px;
        }

        .filter-group {
            flex: 1;
            min-width: 150px;
            background: rgba(0, 0, 0, 0.3);
            border-radius: 40px;
            padding: 12px 18px;
            border: 1px solid rgba(247, 147, 26, 0.2);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filter-group i {
            color: #F7931A;
            font-size: 14px;
        }

        .filter-group select {
            flex: 1;
            background: transparent;
            border: none;
            color: white;
            font-size: 14px;
            font-family: 'Tajawal', sans-serif;
            outline: none;
            cursor: pointer;
        }

        .filter-group select option {
            background: #1a1a1a;
        }

        .filter-actions {
            display: flex;
            gap: 8px;
        }

        .filter-btn {
            background: rgba(247, 147, 26, 0.1);
            border: 1px solid rgba(247, 147, 26, 0.3);
            color: #F7931A;
            padding: 12px 24px;
            border-radius: 40px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-btn:hover {
            background: #F7931A;
            color: black;
        }

        .table-container {
            background: rgba(20, 20, 20, 0.7);
            backdrop-filter: blur(15px);
            border-radius: 28px;
            border: 1px solid rgba(247, 147, 26, 0.15);
            padding: 20px;
            overflow-x: auto;
        }

        .records-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        .records-table th {
            text-align: right;
            padding: 15px 10px;
            color: #888;
            font-weight: 600;
            font-size: 14px;
            border-bottom: 2px solid rgba(247, 147, 26, 0.3);
        }

        .records-table td {
            padding: 15px 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            color: white;
        }

        .type-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
        }

        .type-deposit {
            background: rgba(76, 175, 80, 0.15);
            color: #4CAF50;
        }

        .type-withdrawal {
            background: rgba(244, 67, 54, 0.15);
            color: #f44336;
        }

        .type-transfer {
            background: rgba(52, 152, 219, 0.15);
            color: #3498db;
        }

        .type-profit {
            background: rgba(247, 147, 26, 0.15);
            color: #F7931A;
        }

        .type-referral {
            background: rgba(155, 89, 182, 0.15);
            color: #9b59b6;
        }

        .type-investment {
            background: rgba(247, 147, 26, 0.15);
            color: #F7931A;
        }

        .amount-positive {
            color: #4CAF50;
            font-weight: 700;
        }

        .amount-negative {
            color: #f44336;
            font-weight: 700;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 600;
        }

        .status-success {
            background: rgba(76, 175, 80, 0.15);
            color: #4CAF50;
        }

        .status-pending {
            background: rgba(247, 147, 26, 0.15);
            color: #F7931A;
        }

        .status-failed {
            background: rgba(244, 67, 54, 0.15);
            color: #f44336;
        }

        .status-cancelled {
            background: rgba(149, 165, 166, 0.15);
            color: #95a5a6;
        }

        .action-btn {
            background: rgba(247, 147, 26, 0.1);
            border: 1px solid rgba(247, 147, 26, 0.3);
            color: #F7931A;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .action-btn:hover {
            background: #F7931A;
            color: black;
        }

        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: #888;
        }

        .no-data i {
            font-size: 60px;
            color: #F7931A;
            opacity: 0.3;
            margin-bottom: 15px;
        }

        .loading {
            text-align: center;
            padding: 60px;
            color: #F7931A;
        }

        .loading-spinner {
            width: 40px;
            height: 40px;
            border: 3px solid rgba(247,147,26,0.1);
            border-top-color: #F7931A;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 15px;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .tracking-info {
            font-family: monospace;
            font-size: 11px;
            color: #888;
            cursor: pointer;
        }

        .tracking-info:hover {
            color: #F7931A;
        }

        @media (max-width: 768px) {
            .filters-container {
                flex-direction: column;
                border-radius: 30px;
            }
            
            .filter-group {
                width: 100%;
            }
            
            .filter-actions {
                width: 100%;
            }
            
            .filter-btn {
                flex: 1;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
        </div>
    </div>

    <div class="main-container">
        <div class="page-title">
            <h1>السجلات</h1>
        </div>

        <!-- فلاتر البحث -->
        <div class="filters-container">
            <div class="filter-group">
                <i class="fas fa-tag"></i>
                <select id="typeFilter">
                    <option value="all">جميع المعاملات</option>
                    <option value="deposit">إيداعات</option>
                    <option value="withdrawal">سحوبات</option>
                    <option value="transfer">تحويلات</option>
                    <option value="profit">أرباح</option>
                    <option value="referral">أرباح إحالات</option>
                    <option value="investment">استثمارات</option>
                </select>
            </div>
            
            <div class="filter-group">
                <i class="fas fa-calendar"></i>
                <select id="dateFilter">
                    <option value="all">كل الوقت</option>
                    <option value="today">اليوم</option>
                    <option value="yesterday">أمس</option>
                    <option value="week">آخر 7 أيام</option>
                    <option value="month">آخر 30 يوم</option>
                    <option value="year">آخر سنة</option>
                </select>
            </div>
            
            <div class="filter-actions">
                <button class="filter-btn" onclick="applyFilters()">
                    <i class="fas fa-filter"></i>
                    تطبيق
                </button>
                <button class="filter-btn" onclick="resetFilters()">
                    <i class="fas fa-redo-alt"></i>
                    إعادة
                </button>
            </div>
        </div>

        <!-- جدول المعاملات -->
        <div class="table-container">
            <table class="records-table" id="recordsTable">
                <thead>
                    <tr>
                        <th>نوع المعاملة</th>
                        <th>المبلغ</th>
                        <th>الرسوم</th>
                        <th>الصافي</th>
                        <th>الحالة</th>
                        <th>التاريخ</th>
                        <th>رقم التتبع</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody id="tableBody">
                    <?php if ($transactions_result->num_rows > 0): ?>
                        <?php while ($tx = $transactions_result->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <span class="type-badge type-<?php echo $tx['transaction_type']; ?>">
                                    <?php
                                    $icon = '';
                                    $text = '';
                                    switch($tx['transaction_type']) {
                                        case 'deposit':
                                            $icon = 'fa-arrow-down';
                                            $text = 'إيداع';
                                            break;
                                        case 'withdrawal':
                                            $icon = 'fa-arrow-up';
                                            $text = 'سحب';
                                            break;
                                        case 'transfer':
                                            $icon = 'fa-exchange-alt';
                                            $text = 'تحويل';
                                            break;
                                        case 'profit':
                                            $icon = 'fa-chart-line';
                                            $text = 'أرباح';
                                            break;
                                        case 'referral':
                                            $icon = 'fa-gift';
                                            $text = 'إحالة';
                                            break;
                                        case 'investment':
                                            $icon = 'fa-chart-pie';
                                            $text = 'استثمار';
                                            break;
                                    }
                                    ?>
                                    <i class="fas <?php echo $icon; ?>"></i>
                                    <?php echo $text; ?>
                                </span>
                            </td>
                            <td class="<?php echo ($tx['transaction_type'] == 'withdrawal') ? 'amount-negative' : 'amount-positive'; ?>">
                                <?php echo number_format($tx['amount'], 2); ?> USDT
                            </td>
                            <td><?php echo number_format($tx['fee'], 2); ?> USDT</td>
                            <td><?php echo number_format($tx['total_amount'], 2); ?> USDT</td>
                            <td>
                                <span class="status-badge status-<?php echo $tx['status']; ?>">
                                    <?php
                                    if ($tx['status'] == 'success') echo 'مكتمل';
                                    elseif ($tx['status'] == 'pending') echo 'قيد الانتظار';
                                    elseif ($tx['status'] == 'failed') echo 'فشل';
                                    else echo 'ملغي';
                                    ?>
                                </span>
                            </td>
                            <td><?php echo date('Y-m-d H:i', strtotime($tx['created_at'])); ?></td>
                            <td>
                                <?php if ($tx['tracking_number']): ?>
                                <span class="tracking-info" onclick="copyTracking('<?php echo $tx['tracking_number']; ?>')">
                                    <i class="fas fa-copy"></i> <?php echo substr($tx['tracking_number'], 0, 8); ?>...
                                </span>
                                <?php else: ?>
                                -
                                <?php endif; ?>
                            </td>
                            <td>
                                <button class="action-btn" onclick="viewDetails(<?php echo $tx['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8">
                                <div class="no-data">
                                    <i class="fas fa-history"></i>
                                    <p>لا توجد معاملات حتى الآن</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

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

    <style>
        .custom-toast {
            position: fixed;
            bottom: 20px;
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
    </style>

    <script>
        let currentTransactions = [];

        async function applyFilters() {
            const type = document.getElementById('typeFilter').value;
            const dateRange = document.getElementById('dateFilter').value;
            
            // عرض مؤشر التحميل
            document.getElementById('tableBody').innerHTML = `
                <tr>
                    <td colspan="8">
                        <div class="loading">
                            <div class="loading-spinner"></div>
                            <p>جاري تحميل البيانات...</p>
                        </div>
                    </td>
                </tr>
            `;

            try {
                const formData = new FormData();
                formData.append('get_transactions', '1');
                formData.append('type', type);
                formData.append('date_range', dateRange);

                const response = await fetch('records.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    currentTransactions = result.transactions;
                    displayTransactions(result.transactions);
                }
            } catch (error) {
                console.error('Error:', error);
            }
        }

        function resetFilters() {
            document.getElementById('typeFilter').value = 'all';
            document.getElementById('dateFilter').value = 'all';
            applyFilters();
        }

        function displayTransactions(transactions) {
            const tbody = document.getElementById('tableBody');
            
            if (!transactions || transactions.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="8">
                            <div class="no-data">
                                <i class="fas fa-history"></i>
                                <p>لا توجد معاملات تطابق البحث</p>
                            </div>
                        </td>
                    </tr>
                `;
                return;
            }

            let html = '';
            
            transactions.forEach(tx => {
                // تحديد نوع المعاملة
                let typeClass = '';
                let typeIcon = '';
                let typeText = '';
                
                switch(tx.transaction_type) {
                    case 'deposit':
                        typeClass = 'type-deposit';
                        typeIcon = 'fa-arrow-down';
                        typeText = 'إيداع';
                        break;
                    case 'withdrawal':
                        typeClass = 'type-withdrawal';
                        typeIcon = 'fa-arrow-up';
                        typeText = 'سحب';
                        break;
                    case 'transfer':
                        typeClass = 'type-transfer';
                        typeIcon = 'fa-exchange-alt';
                        typeText = 'تحويل';
                        break;
                    case 'profit':
                        typeClass = 'type-profit';
                        typeIcon = 'fa-chart-line';
                        typeText = 'أرباح';
                        break;
                    case 'referral':
                        typeClass = 'type-referral';
                        typeIcon = 'fa-gift';
                        typeText = 'إحالة';
                        break;
                    case 'investment':
                        typeClass = 'type-investment';
                        typeIcon = 'fa-chart-pie';
                        typeText = 'استثمار';
                        break;
                }
                
                // تحديد حالة المعاملة
                let statusClass = '';
                let statusText = '';
                
                switch(tx.status) {
                    case 'success':
                        statusClass = 'status-success';
                        statusText = 'مكتمل';
                        break;
                    case 'pending':
                        statusClass = 'status-pending';
                        statusText = 'قيد الانتظار';
                        break;
                    case 'failed':
                        statusClass = 'status-failed';
                        statusText = 'فشل';
                        break;
                    default:
                        statusClass = 'status-cancelled';
                        statusText = 'ملغي';
                }
                
                // تحديد لون المبلغ
                const amountClass = (tx.transaction_type == 'withdrawal') ? 'amount-negative' : 'amount-positive';
                
                html += `
                    <tr>
                        <td>
                            <span class="type-badge ${typeClass}">
                                <i class="fas ${typeIcon}"></i>
                                ${typeText}
                            </span>
                        </td>
                        <td class="${amountClass}">${parseFloat(tx.amount).toFixed(2)} USDT</td>
                        <td>${parseFloat(tx.fee).toFixed(2)} USDT</td>
                        <td>${parseFloat(tx.total_amount).toFixed(2)} USDT</td>
                        <td><span class="status-badge ${statusClass}">${statusText}</span></td>
                        <td>${new Date(tx.created_at).toLocaleString('ar-SA')}</td>
                        <td>
                            ${tx.tracking_number ? 
                                `<span class="tracking-info" onclick="copyTracking('${tx.tracking_number}')">
                                    <i class="fas fa-copy"></i> ${tx.tracking_number.substring(0, 8)}...
                                </span>` : 
                                '-'
                            }
                        </td>
                        <td>
                            <button class="action-btn" onclick="viewDetails(${tx.id})">
                                <i class="fas fa-eye"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });
            
            tbody.innerHTML = html;
        }

        function copyTracking(tracking) {
            navigator.clipboard.writeText(tracking).then(() => {
                showToast('تم نسخ رقم التتبع');
            }).catch(() => {
                showToast('فشل النسخ', 'error');
            });
        }

        function viewDetails(id) {
            const tx = currentTransactions.find(t => t.id == id);
            if (!tx) return;
            
            let details = 'تفاصيل المعاملة:\n\n';
            details += `النوع: ${tx.transaction_type}\n`;
            details += `المبلغ: ${tx.amount} USDT\n`;
            details += `الرسوم: ${tx.fee} USDT\n`;
            details += `الصافي: ${tx.total_amount} USDT\n`;
            details += `الحالة: ${tx.status}\n`;
            details += `التاريخ: ${new Date(tx.created_at).toLocaleString('ar-SA')}\n`;
            
            if (tx.tracking_number) {
                details += `رقم التتبع: ${tx.tracking_number}\n`;
            }
            
            if (tx.description) {
                details += `\nالوصف: ${tx.description}`;
            }
            
            alert(details);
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
    <?php include 'navbar.php'; ?>
</body>
</html>