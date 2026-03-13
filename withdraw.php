<?php
// =====================================================
// صفحة طلب السحب الفوري - تصميم احترافي
// =====================================================

define('ACCESS_ALLOWED', true);
require_once 'config.php';
require_once 'auth.php';
require_once 'OxaPayWithdraw.php';

requireLogin();
$user = getCurrentUser();
$user_id = $user['id'];

// إنشاء كائن OxaPay
$withdraw = new OxaPayWithdraw();

// جلب آخر 10 سحوبات
$logs_sql = "SELECT * FROM auto_withdraw_log WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 10";
$logs_result = $conn->query($logs_sql);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سحب الأرباح - SOL</title>
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts - Tajawal -->
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Tajawal', sans-serif;
        }

        body {
            background: #000000;
            min-height: 100vh;
            padding: 20px;
            padding-bottom: 80px;
            position: relative;
        }

        /* خلفية متحركة - ألوان الموقع الأساسية */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 20% 50%, rgba(247, 147, 26, 0.1) 0%, transparent 50%),
                        radial-gradient(circle at 80% 80%, rgba(247, 147, 26, 0.1) 0%, transparent 50%);
            z-index: 0;
        }

        .container {
            max-width: 500px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        /* الهيدر - بألوان الموقع */
        .header {
            text-align: center;
            margin-bottom: 25px;
            padding: 15px;
        }

        .header h1 {
            font-size: 32px;
            font-weight: 900;
            background: linear-gradient(135deg, #F7931A, #FFB347);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 5px;
        }

        .header p {
            color: #888;
            font-size: 14px;
        }

        .header p i {
            color: #F7931A;
            margin-left: 5px;
        }

        /* بطاقة الرصيد - أصغر وأنيق */
        .balance-mini-card {
            background: rgba(20, 20, 20, 0.8);
            backdrop-filter: blur(10px);
            border: 1px solid #F7931A;
            border-radius: 50px;
            padding: 15px 25px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 5px 20px rgba(247, 147, 26, 0.2);
        }

        .balance-mini-icon {
            width: 45px;
            height: 45px;
            background: rgba(247, 147, 26, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .balance-mini-icon i {
            font-size: 20px;
            color: #F7931A;
        }

        .balance-mini-info {
            flex: 1;
            margin-right: 15px;
        }

        .balance-mini-label {
            color: #888;
            font-size: 12px;
            margin-bottom: 3px;
        }

        .balance-mini-amount {
            display: flex;
            align-items: baseline;
            gap: 5px;
        }

        .balance-mini-amount span {
            font-size: 24px;
            font-weight: 700;
            color: #F7931A;
        }

        .balance-mini-amount small {
            color: #666;
            font-size: 14px;
        }

        .balance-mini-note {
            color: #888;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .balance-mini-note i {
            color: #F7931A;
            font-size: 12px;
        }

        /* نموذج السحب */
        .withdraw-card {
            background: rgba(20, 20, 20, 0.9);
            backdrop-filter: blur(10px);
            border: 1px solid #F7931A;
            border-radius: 30px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        }

        .withdraw-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }

        .withdraw-title i {
            font-size: 24px;
            color: #F7931A;
        }

        .withdraw-title h2 {
            color: #fff;
            font-size: 20px;
            font-weight: 700;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            color: #888;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-label i {
            margin-left: 5px;
            color: #F7931A;
        }

        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            right: 15px;
            color: #666;
            font-size: 16px;
        }

        .form-input, .form-select {
            width: 100%;
            padding: 12px 45px 12px 15px;
            background: #111;
            border: 1px solid #333;
            border-radius: 15px;
            color: #fff;
            font-size: 15px;
            transition: all 0.3s ease;
        }

        .form-input:focus, .form-select:focus {
            outline: none;
            border-color: #F7931A;
            background: #1a1a1a;
        }

        .form-input::placeholder {
            color: #444;
        }

        /* رسوم السحب */
        .fee-breakdown {
            background: #111;
            border: 1px solid #333;
            border-radius: 15px;
            padding: 15px;
            margin: 20px 0;
        }

        .fee-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px dashed #333;
        }

        .fee-item:last-child {
            border-bottom: none;
        }

        .fee-label {
            color: #888;
            font-size: 14px;
        }

        .fee-label i {
            color: #F7931A;
            margin-left: 8px;
            font-size: 12px;
        }

        .fee-value {
            color: #fff;
            font-weight: 500;
            font-size: 14px;
        }

        .fee-total {
            color: #F7931A;
            font-size: 16px;
        }

        /* زر السحب */
        .btn-withdraw {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #F7931A, #FFB347);
            border: none;
            border-radius: 50px;
            color: #000;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.3s ease;
            margin: 20px 0 10px;
        }

        .btn-withdraw:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(247, 147, 26, 0.3);
        }

        .btn-withdraw:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* وقت التنفيذ */
        .execution-time {
            text-align: center;
            color: #666;
            font-size: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .execution-time i {
            color: #F7931A;
            font-size: 12px;
        }

        /* سجل السحوبات */
        .history-card {
            background: rgba(20, 20, 20, 0.9);
            backdrop-filter: blur(10px);
            border: 1px solid #F7931A;
            border-radius: 30px;
            padding: 25px;
        }

        .history-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }

        .history-title i {
            font-size: 20px;
            color: #F7931A;
        }

        .history-title h2 {
            color: #fff;
            font-size: 18px;
            font-weight: 700;
        }

        .history-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .history-item {
            background: #111;
            border: 1px solid #333;
            border-radius: 15px;
            padding: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .history-item-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .history-icon {
            width: 35px;
            height: 35px;
            background: rgba(247, 147, 26, 0.1);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .history-icon i {
            font-size: 16px;
            color: #F7931A;
        }

        .history-details {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .history-amount {
            color: #fff;
            font-weight: 600;
            font-size: 14px;
        }

        .history-meta {
            display: flex;
            gap: 10px;
            color: #666;
            font-size: 11px;
        }

        .history-meta i {
            margin-left: 3px;
            color: #F7931A;
        }

        .history-status {
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 500;
        }

        .status-completed {
            background: rgba(76, 175, 80, 0.1);
            color: #4CAF50;
        }

        .status-pending {
            background: rgba(255, 152, 0, 0.1);
            color: #FF9800;
        }

        .status-failed {
            background: rgba(244, 67, 54, 0.1);
            color: #F44336;
        }

        /* القائمة السفلية */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #111;
            border-top: 1px solid #F7931A;
            display: flex;
            justify-content: space-around;
            padding: 8px 5px;
            z-index: 1000;
        }

        .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none;
            color: #666;
            font-size: 11px;
            transition: all 0.3s ease;
            padding: 5px 10px;
            border-radius: 10px;
        }

        .nav-item i {
            font-size: 18px;
            margin-bottom: 3px;
        }

        .nav-item.active {
            color: #F7931A;
            background: rgba(247, 147, 26, 0.1);
        }

        .nav-item:hover {
            color: #F7931A;
        }

        /* Alert messages */
        .alert {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            padding: 12px 25px;
            border-radius: 50px;
            color: #fff;
            font-weight: 500;
            display: none;
            align-items: center;
            gap: 10px;
            z-index: 2000;
            font-size: 14px;
            background: #111;
            border: 1px solid #F7931A;
            box-shadow: 0 5px 20px rgba(247, 147, 26, 0.3);
        }

        .alert-success {
            border-color: #4CAF50;
        }

        .alert-error {
            border-color: #F44336;
        }

        .alert i {
            font-size: 16px;
        }

        .alert-success i {
            color: #4CAF50;
        }

        .alert-error i {
            color: #F44336;
        }

        /* Responsive */
        @media (max-width: 480px) {
            .container {
                padding: 0;
            }
            
            .balance-mini-amount span {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Alert Message -->
        <div id="alertMessage" class="alert">
            <i class="fas fa-info-circle"></i>
            <span id="alertText"></span>
        </div>

        <!-- Header -->
        <div class="header">
            <h1>سحب الأرباح</h1>
            <p><i class="fas fa-bolt"></i> سحب فوري إلى محفظتك</p>
        </div>

        <!-- بطاقة الرصيد المصغرة والأنيقة -->
        <div class="balance-mini-card">
            <div class="balance-mini-icon">
                <i class="fas fa-wallet"></i>
            </div>
            <div class="balance-mini-info">
                <div class="balance-mini-label">الرصيد القابل للسحب</div>
                <div class="balance-mini-amount">
                    <span id="withdrawableBalance"><?php echo number_format($user['withdrawable_profit'] ?? 0, 2); ?></span>
                    <small>USDT</small>
                </div>
            </div>
            <div class="balance-mini-note">
                <i class="fas fa-info-circle"></i>
                <span id="globalMinWithdraw">0.01</span>
            </div>
        </div>

        <!-- Withdraw Form -->
        <div class="withdraw-card">
            <div class="withdraw-title">
                <i class="fas fa-arrow-up"></i>
                <h2>طلب سحب جديد</h2>
            </div>

            <form id="withdrawForm">
                <!-- عنوان المحفظة -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-wallet"></i>
                        عنوان المحفظة (USDT)
                    </label>
                    <div class="input-group">
                        <i class="fas fa-qrcode input-icon"></i>
                        <input type="text" id="walletAddress" class="form-input" 
                               placeholder="أدخل عنوان المحفظة" 
                               value="<?php echo htmlspecialchars($user['wallet_address'] ?? ''); ?>"
                               required>
                    </div>
                </div>

                <!-- الشبكة - باللغة الإنجليزية -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-network-wired"></i>
                        Network
                    </label>
                    <div class="input-group">
                        <i class="fas fa-globe input-icon"></i>
                        <select id="network" class="form-select" required>
                            <option value="TRON" data-fee="1.0" data-min="0.01">TRON (TRC20)</option>
                            <option value="BSC" data-fee="0.25" data-min="0.01">BSC (BEP20)</option>
                            <option value="ETH" data-fee="5.0" data-min="1.0">Ethereum (ERC20)</option>
                            <option value="POLYGON" data-fee="0.25" data-min="0.01">Polygon</option>
                        </select>
                    </div>
                </div>

                <!-- المبلغ -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-calculator"></i>
                        المبلغ (USDT)
                    </label>
                    <div class="input-group">
                        <i class="fas fa-dollar-sign input-icon"></i>
                        <input type="number" id="amount" class="form-input" 
                               min="0.01" step="0.01" 
                               placeholder="أدخل المبلغ" required>
                    </div>
                </div>

                <!-- تفاصيل الرسوم -->
                <div class="fee-breakdown" id="feeBreakdown">
                    <div class="fee-item">
                        <span class="fee-label">
                            <i class="fas fa-arrow-up"></i>
                            المبلغ المطلوب
                        </span>
                        <span class="fee-value" id="requestedAmount">0.00 USDT</span>
                    </div>
                    <div class="fee-item">
                        <span class="fee-label">
                            <i class="fas fa-gas-pump"></i>
                            رسوم الشبكة
                        </span>
                        <span class="fee-value" id="networkFee">1.00 USDT</span>
                    </div>
                    <div class="fee-item">
                        <span class="fee-label">
                            <i class="fas fa-hand-holding-heart"></i>
                            المبلغ الصافي
                        </span>
                        <span class="fee-value fee-total" id="netAmount">0.00 USDT</span>
                    </div>
                </div>

                <!-- زر السحب -->
                <button type="submit" class="btn-withdraw" id="withdrawBtn">
                    <i class="fas fa-arrow-up"></i>
                    تأكيد السحب
                </button>

                <!-- وقت التنفيذ -->
                <div class="execution-time">
                    <i class="fas fa-clock"></i>
                    <span>الوقت المتوقع: 5-10 دقائق</span>
                </div>
            </form>
        </div>

        <!-- سجل السحوبات -->
        <?php if ($logs_result && $logs_result->num_rows > 0): ?>
        <div class="history-card">
            <div class="history-title">
                <i class="fas fa-history"></i>
                <h2>آخر عمليات السحب</h2>
            </div>

            <div class="history-list">
                <?php while ($log = $logs_result->fetch_assoc()): ?>
                <div class="history-item">
                    <div class="history-item-info">
                        <div class="history-icon">
                            <i class="fas fa-<?php 
                                echo $log['status'] == 'completed' ? 'check' : 
                                    ($log['status'] == 'pending' ? 'clock' : 'times'); 
                            ?>"></i>
                        </div>
                        <div class="history-details">
                            <span class="history-amount">
                                <?php echo number_format($log['amount'], 2); ?> USDT
                            </span>
                            <div class="history-meta">
                                <span>
                                    <i class="fas fa-network-wired"></i>
                                    <?php echo $log['network']; ?>
                                </span>
                                <span>
                                    <i class="fas fa-calendar"></i>
                                    <?php echo date('d/m', strtotime($log['created_at'])); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <span class="history-status status-<?php echo $log['status']; ?>">
                        <?php 
                        if ($log['status'] == 'completed') echo 'مكتمل';
                        elseif ($log['status'] == 'pending') echo 'قيد المعالجة';
                        else echo 'فشل';
                        ?>
                    </span>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Bottom Navigation -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item">
            <i class="fas fa-chart-pie"></i>
            <span>الرئيسية</span>
        </a>
        <a href="markets.php" class="nav-item">
            <i class="fas fa-chart-line"></i>
            <span>الأسواق</span>
        </a>
        <a href="withdraw.php" class="nav-item active">
            <i class="fas fa-arrow-up"></i>
            <span>سحب</span>
        </a>
        <a href="history.php" class="nav-item">
            <i class="fas fa-clock"></i>
            <span>السجل</span>
        </a>
        <a href="account.php" class="nav-item">
            <i class="fas fa-user"></i>
            <span>حسابي</span>
        </a>
    </div>

    <script>
        // تحديث الرسوم حسب الشبكة
        const networkSelect = document.getElementById('network');
        const amountInput = document.getElementById('amount');
        const requestedAmount = document.getElementById('requestedAmount');
        const networkFee = document.getElementById('networkFee');
        const netAmount = document.getElementById('netAmount');
        const globalMinWithdraw = document.getElementById('globalMinWithdraw');

        function updateFee() {
            const selectedOption = networkSelect.options[networkSelect.selectedIndex];
            const amount = parseFloat(amountInput.value) || 0;
            
            const fee = parseFloat(selectedOption.dataset.fee);
            const minWithdraw = parseFloat(selectedOption.dataset.min);
            const net = amount - fee;
            
            networkFee.textContent = fee.toFixed(2) + ' USDT';
            requestedAmount.textContent = amount.toFixed(2) + ' USDT';
            netAmount.textContent = (net > 0 ? net : 0).toFixed(2) + ' USDT';
            globalMinWithdraw.textContent = minWithdraw;
            
            amountInput.min = minWithdraw;
        }

        networkSelect.addEventListener('change', updateFee);
        amountInput.addEventListener('input', updateFee);

        // التحقق من صحة المبلغ
        function validateAmount() {
            const selectedOption = networkSelect.options[networkSelect.selectedIndex];
            const amount = parseFloat(amountInput.value) || 0;
            const minWithdraw = parseFloat(selectedOption.dataset.min);
            const fee = parseFloat(selectedOption.dataset.fee);
            
            if (amount < minWithdraw) {
                return {
                    valid: false,
                    message: `الحد الأدنى للسحب على هذه الشبكة هو ${minWithdraw} USDT`
                };
            }
            
            if (amount <= fee) {
                return {
                    valid: false,
                    message: `المبلغ يجب أن يكون أكبر من رسوم الشبكة (${fee} USDT)`
                };
            }
            
            return { valid: true };
        }

        // عرض الإشعارات
        function showAlert(message, type) {
            const alertDiv = document.getElementById('alertMessage');
            const alertText = document.getElementById('alertText');
            
            alertText.textContent = message;
            alertDiv.className = 'alert alert-' + type;
            alertDiv.style.display = 'flex';
            
            setTimeout(() => {
                alertDiv.style.display = 'none';
            }, 5000);
        }

        // معالجة السحب
        document.getElementById('withdrawForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const validation = validateAmount();
            if (!validation.valid) {
                showAlert(validation.message, 'error');
                return;
            }
            
            const btn = document.getElementById('withdrawBtn');
            const amount = parseFloat(amountInput.value);
            const wallet = document.getElementById('walletAddress').value;
            const network = networkSelect.value;
            const balance = parseFloat(document.getElementById('withdrawableBalance').textContent);
            
            if (amount > balance) {
                showAlert('الرصيد غير كافي', 'error');
                return;
            }
            
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري السحب...';
            
            fetch('process_withdrawal.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `amount=${amount}&wallet_address=${encodeURIComponent(wallet)}&network=${network}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('✅ ' + data.message, 'success');
                    document.getElementById('withdrawableBalance').textContent = data.new_balance.toFixed(2);
                    amountInput.value = '';
                    updateFee();
                    setTimeout(() => location.reload(), 2000);
                } else {
                    showAlert('❌ ' + data.message, 'error');
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-arrow-up"></i> تأكيد السحب';
                }
            })
            .catch(error => {
                showAlert('❌ حدث خطأ في الاتصال', 'error');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-arrow-up"></i> تأكيد السحب';
            });
        });

        // تحديث الرسوم عند تحميل الصفحة
        window.onload = updateFee;
    </script>
</body>
</html>