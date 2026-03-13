<?php
// =====================================================
// صفحة الإيداع
// =====================================================

define('ACCESS_ALLOWED', true);
require_once 'config.php';
require_once 'auth.php';

requireLogin();
$user = getCurrentUser();
$user_id = $user['id'];

// جلب آخر 10 عمليات إيداع
$deposits_sql = "SELECT * FROM transactions WHERE user_id = $user_id AND transaction_type = 'deposit' ORDER BY created_at DESC LIMIT 10";
$deposits_result = $conn->query($deposits_sql);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إيداع - SOL</title>
    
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

        .deposit-card {
            background: rgba(20, 20, 20, 0.9);
            backdrop-filter: blur(10px);
            border: 1px solid #F7931A;
            border-radius: 30px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        }

        .deposit-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }

        .deposit-title i {
            font-size: 24px;
            color: #F7931A;
        }

        .deposit-title h2 {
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

        .network-info {
            background: #111;
            border: 1px solid #333;
            border-radius: 15px;
            padding: 15px;
            margin: 20px 0;
        }

        .network-info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px dashed #333;
        }

        .network-info-item:last-child {
            border-bottom: none;
        }

        .network-info-label {
            color: #888;
            font-size: 14px;
        }

        .network-info-label i {
            color: #F7931A;
            margin-left: 8px;
            font-size: 12px;
        }

        .network-info-value {
            color: #fff;
            font-weight: 500;
            font-size: 14px;
        }

        .network-address {
            background: #0a0a0a;
            border: 1px solid #333;
            border-radius: 10px;
            padding: 12px;
            margin: 10px 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            direction: ltr;
            text-align: left;
        }

        .network-address span {
            color: #F7931A;
            font-family: monospace;
            font-size: 14px;
        }

        .copy-btn {
            background: none;
            border: none;
            color: #666;
            cursor: pointer;
            padding: 5px 10px;
            transition: all 0.3s ease;
        }

        .copy-btn:hover {
            color: #F7931A;
        }

        .qr-code {
            text-align: center;
            margin: 20px 0;
            padding: 20px;
            background: #fff;
            border-radius: 15px;
            display: inline-block;
            width: 100%;
        }

        .qr-code img {
            width: 200px;
            height: 200px;
        }

        .btn-deposit {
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

        .btn-deposit:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(247, 147, 26, 0.3);
        }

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

        @media (max-width: 480px) {
            .balance-mini-amount span {
                font-size: 20px;
            }
            
            .qr-code img {
                width: 150px;
                height: 150px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div id="alertMessage" class="alert">
            <i class="fas fa-info-circle"></i>
            <span id="alertText"></span>
        </div>

        <div class="header">
            <h1>إيداع</h1>
            <p><i class="fas fa-arrow-down"></i> إضافة رصيد إلى محفظتك</p>
        </div>

        <div class="balance-mini-card">
            <div class="balance-mini-icon">
                <i class="fas fa-wallet"></i>
            </div>
            <div class="balance-mini-info">
                <div class="balance-mini-label">الرصيد الحالي</div>
                <div class="balance-mini-amount">
                    <span><?php echo number_format($user['balance'] ?? 0, 2); ?></span>
                    <small>USDT</small>
                </div>
            </div>
            <div class="balance-mini-note">
                <i class="fas fa-info-circle"></i>
                <span>USDT</span>
            </div>
        </div>

        <div class="deposit-card">
            <div class="deposit-title">
                <i class="fas fa-arrow-down"></i>
                <h2>إيداع جديد</h2>
            </div>

            <form id="depositForm">
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-network-wired"></i>
                        Network
                    </label>
                    <div class="input-group">
                        <i class="fas fa-globe input-icon"></i>
                        <select id="network" class="form-select" required>
                            <option value="TRON" data-address="TXYZ...8910" data-min="10">TRON (TRC20)</option>
                            <option value="BSC" data-address="0xABC...1234" data-min="10">BSC (BEP20)</option>
                            <option value="ETH" data-address="0xDEF...5678" data-min="20">Ethereum (ERC20)</option>
                            <option value="POLYGON" data-address="0xGHI...9012" data-min="10">Polygon</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-calculator"></i>
                        المبلغ (USDT)
                    </label>
                    <div class="input-group">
                        <i class="fas fa-dollar-sign input-icon"></i>
                        <input type="number" id="amount" class="form-input" 
                               min="10" step="1" 
                               placeholder="أدخل المبلغ" required>
                    </div>
                </div>

                <div class="network-info">
                    <div class="network-info-item">
                        <span class="network-info-label">
                            <i class="fas fa-coins"></i>
                            الحد الأدنى
                        </span>
                        <span class="network-info-value" id="minAmount">10 USDT</span>
                    </div>
                    <div class="network-info-item">
                        <span class="network-info-label">
                            <i class="fas fa-clock"></i>
                            وقت التأكيد
                        </span>
                        <span class="network-info-value">3-5 دقائق</span>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-wallet"></i>
                        عنوان الإيداع
                    </label>
                    <div class="network-address" id="walletAddress">
                        <span id="addressText">TXYZ...8910</span>
                        <button type="button" class="copy-btn" onclick="copyAddress()">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                </div>

                <div class="qr-code">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=TXYZ...8910" alt="QR Code">
                </div>

                <div class="network-info" style="background: rgba(247, 147, 26, 0.1); border-color: #F7931A;">
                    <div class="network-info-item">
                        <span class="network-info-label">
                            <i class="fas fa-exclamation-triangle" style="color: #F7931A;"></i>
                            مهم
                        </span>
                    </div>
                    <div class="network-info-item">
                        <span class="network-info-label" style="color: #888; font-size: 12px;">
                            أرسل فقط USDT على شبكة <span id="selectedNetwork">TRON (TRC20)</span> إلى هذا العنوان. إرسال عملة أخرى أو شبكة مختلفة قد يؤدي إلى فقدان الأموال.
                        </span>
                    </div>
                </div>

                <button type="submit" class="btn-deposit" id="depositBtn" style="display: none;">
                    <i class="fas fa-check-circle"></i>
                    تأكيد الإيداع
                </button>

                <div class="execution-time">
                    <i class="fas fa-clock"></i>
                    <span>سيتم إضافة الرصيد تلقائياً بعد التأكيد</span>
                </div>
            </form>
        </div>

        <?php if ($deposits_result && $deposits_result->num_rows > 0): ?>
        <div class="history-card">
            <div class="history-title">
                <i class="fas fa-history"></i>
                <h2>آخر عمليات الإيداع</h2>
            </div>

            <div class="history-list">
                <?php while ($deposit = $deposits_result->fetch_assoc()): ?>
                <div class="history-item">
                    <div class="history-item-info">
                        <div class="history-icon">
                            <i class="fas fa-arrow-down"></i>
                        </div>
                        <div class="history-details">
                            <span class="history-amount">
                                +<?php echo number_format($deposit['amount'], 2); ?> USDT
                            </span>
                            <div class="history-meta">
                                <span>
                                    <i class="fas fa-calendar"></i>
                                    <?php echo date('d/m', strtotime($deposit['created_at'])); ?>
                                </span>
                                <?php if ($deposit['tracking_number']): ?>
                                <span>
                                    <i class="fas fa-hashtag"></i>
                                    <?php echo substr($deposit['tracking_number'], -4); ?>
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <span class="history-status status-<?php echo $deposit['status']; ?>">
                        <?php 
                        if ($deposit['status'] == 'success' || $deposit['status'] == 'completed') echo 'مكتمل';
                        elseif ($deposit['status'] == 'pending') echo 'قيد المعالجة';
                        else echo 'فشل';
                        ?>
                    </span>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item">
            <i class="fas fa-chart-pie"></i>
            <span>الرئيسية</span>
        </a>
        <a href="markets.php" class="nav-item">
            <i class="fas fa-chart-line"></i>
            <span>الأسواق</span>
        </a>
        <a href="withdraw.php" class="nav-item">
            <i class="fas fa-arrow-up"></i>
            <span>سحب</span>
        </a>
        <a href="deposit.php" class="nav-item active">
            <i class="fas fa-arrow-down"></i>
            <span>إيداع</span>
        </a>
        <a href="account.php" class="nav-item">
            <i class="fas fa-user"></i>
            <span>حسابي</span>
        </a>
    </div>

    <script>
        const networkSelect = document.getElementById('network');
        const addressText = document.getElementById('addressText');
        const minAmount = document.getElementById('minAmount');
        const selectedNetwork = document.getElementById('selectedNetwork');
        const amountInput = document.getElementById('amount');

        function updateNetworkInfo() {
            const selectedOption = networkSelect.options[networkSelect.selectedIndex];
            const address = selectedOption.dataset.address;
            const min = selectedOption.dataset.min;
            const networkName = selectedOption.text;
            
            addressText.textContent = address;
            minAmount.textContent = min + ' USDT';
            selectedNetwork.textContent = networkName;
            amountInput.min = min;
        }

        networkSelect.addEventListener('change', updateNetworkInfo);

        function copyAddress() {
            const address = addressText.textContent;
            navigator.clipboard.writeText(address).then(() => {
                showAlert('✅ تم نسخ العنوان', 'success');
            }).catch(() => {
                showAlert('❌ فشل النسخ', 'error');
            });
        }

        function validateAmount() {
            const amount = parseFloat(amountInput.value) || 0;
            const min = parseFloat(amountInput.min);
            
            if (amount < min) {
                return {
                    valid: false,
                    message: `الحد الأدنى للإيداع هو ${min} USDT`
                };
            }
            
            return { valid: true };
        }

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

        document.getElementById('depositForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const validation = validateAmount();
            if (!validation.valid) {
                showAlert(validation.message, 'error');
                return;
            }
            
            showAlert('✅ تم إرسال طلب الإيداع', 'success');
        });

        window.onload = updateNetworkInfo;
    </script>
</body>
</html>