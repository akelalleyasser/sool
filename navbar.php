<?php
// =====================================================
// القائمة السفلية الموحدة
// =====================================================

$current_page = basename($_SERVER['PHP_SELF']);
$show_header = false;  // يخفي الهيدر من navbar.php نهائياً
?>

<?php if ($show_header): ?>
<!-- الهيدر - يظهر فقط في الرئيسية -->
<div class="top-header">
    <div class="left-section">
        <img class="logo-img" src="https://i.ibb.co/v4sSPCZb/solana-sol-icon-svg-download-png-5795323.png" alt="SOL Logo">
        <span class="site-name">SOL</span>
    </div>
    
    <div class="notification-section">
        <a href="notifications.php" class="notification-icon">
            <i class="fas fa-bell"></i>
        </a>
    </div>
</div>
<?php endif; ?>

<!-- القائمة السفلية -->
<div class="bottom-nav">
    
    <a href="dashboard.php" class="nav-btn <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
        <i class="fas fa-home"></i>
        <span>الرئيسية</span>
    </a>
    
    <a href="markets.php" class="nav-btn <?php echo $current_page == 'markets.php' ? 'active' : ''; ?>">
        <i class="fas fa-chart-bar"></i>
        <span>الأسواق</span>
    </a>
    
    <a href="investment.php" class="nav-btn <?php echo $current_page == 'investment.php' ? 'active' : ''; ?>">
        <i class="fas fa-chart-line"></i>
        <span>الاستثمار</span>
    </a>
    
    <a href="records.php" class="nav-btn <?php echo $current_page == 'records.php' ? 'active' : ''; ?>">
        <i class="fas fa-history"></i>
        <span>السجلات</span>
    </a>
    
    <a href="account.php" class="nav-btn <?php echo $current_page == 'account.php' ? 'active' : ''; ?>">
        <i class="fas fa-user"></i>
        <span>حسابي</span>
    </a>
</div>

<style>
/* ===== أنماط الهيدر ===== */
.top-header {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 70px;
    background: rgba(0, 0, 0, 0.95);
    backdrop-filter: blur(10px);
    border-bottom: 2px solid #F7931A;
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 15px;
}

.left-section {
    display: flex;
    align-items: center;
    gap: 10px;
}

.logo-img {
    width: 40px;
    height: 40px;
    border-radius: 10px;
}

.site-name {
    font-size: 1.3rem;
    font-weight: 700;
    background: linear-gradient(135deg, #F7931A, #FFB347);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.notification-section {
    position: relative;
}
    /* تعويض مساحة الهيدر لجميع الصفحات */
.main-container {
    padding-top: 85px !important;
}

/* للشاشات الصغيرة */
@media (max-width: 768px) {
    .main-container {
        padding-top: 75px !important;
    }
}

@media (max-width: 480px) {
    .main-container {
        padding-top: 70px !important;
    }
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
}

/* ===== أنماط القائمة السفلية ===== */
.bottom-nav {
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    display: flex;
    background: rgba(20, 20, 20, 0.95);
    backdrop-filter: blur(15px);
    padding: 12px 8px;
    border-top: 2px solid rgba(247, 147, 26, 0.3);
    z-index: 1000;
    justify-content: space-around;
    box-shadow: 0 -5px 20px rgba(0, 0, 0, 0.5);
}

.nav-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 6px;
    color: #888;
    text-decoration: none;
    font-size: 12px;
    font-weight: 500;
    transition: all 0.3s ease;
    padding: 8px 14px;
    border-radius: 14px;
    flex: 1;
    max-width: 95px;
    min-width: 70px;
}

.nav-btn i {
    font-size: 22px;
    margin-bottom: 2px;
    transition: transform 0.3s;
}

.nav-btn span {
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.3px;
}

.nav-btn:hover {
    color: #F7931A;
    background: rgba(247, 147, 26, 0.1);
}

.nav-btn.active {
    color: #F7931A;
    background: rgba(247, 147, 26, 0.15);
}

.nav-btn.active i {
    transform: scale(1.1);
}

/* ===== تصغير حجم الخط في الموقع كله ===== */
* {
    font-size: 14px;
}

h1 {
    font-size: 32px !important;
    font-weight: 900;
    background: linear-gradient(135deg, #F7931A, #FFB347);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

h2 {
    font-size: 24px !important;
    font-weight: 800;
}

h3 {
    font-size: 20px !important;
    font-weight: 700;
}

h4 {
    font-size: 18px !important;
    font-weight: 600;
}

h5 {
    font-size: 16px !important;
    font-weight: 600;
}

h6 {
    font-size: 14px !important;
    font-weight: 600;
}

p, span, div, a, button, input, select, textarea, label, li {
    font-size: 14px !important;
}

/* تصغير عناوين البطاقات */
.card-value, .balance-value, .plan-price, .stat-number, .amount-cell, .coin-price {
    font-size: 18px !important;
    font-weight: 700;
}

.card-label, .stat-label, .detail-label, .info-label, .filter-group i {
    font-size: 12px !important;
    color: #888;
}

/* تصغير النصوص الثانوية */
.text-secondary, .small-text, .note, .help-text, .transaction-time, .notification-time, .plan-period, .upload-desc {
    font-size: 11px !important;
    color: #888;
}

/* تصغير صفحة الأسواق */
.coin-name {
    font-size: 14px !important;
    font-weight: 600;
}

.coin-symbol {
    font-size: 10px !important;
}

.coin-change {
    font-size: 10px !important;
}

/* تصغير الإشعارات */
.notification-title {
    font-size: 14px !important;
    font-weight: 600;
}

.notification-message {
    font-size: 12px !important;
}

.notification-time {
    font-size: 10px !important;
}

/* تصغير الجداول */
.records-table th {
    font-size: 12px !important;
}

.records-table td {
    font-size: 13px !important;
}

.status-badge, .type-badge {
    font-size: 11px !important;
}

/* تصغير الأزرار */
.action-btn, .subscribe-btn, .withdraw-btn, .deposit-btn, .transfer-btn, .filter-btn {
    font-size: 13px !important;
}

/* تعويض المسافة للمحتوى */
.main-container {
    padding-top: <?php echo $show_header ? '85px' : '20px'; ?> !important;
    padding-bottom: 85px !important;
    max-width: 1200px;
    margin: 0 auto;
}

/* إخفاء سهم الرجوع */
.back-btn {
    display: none !important;
}

/* للشاشات المتوسطة */
@media (max-width: 768px) {
    * {
        font-size: 13px;
    }
    
    h1 { font-size: 28px !important; }
    h2 { font-size: 22px !important; }
    h3 { font-size: 18px !important; }
    
    .top-header { height: 60px; }
    
    .main-container { 
        padding-top: <?php echo $show_header ? '75px' : '15px'; ?> !important;
        padding-bottom: 75px !important;
    }
    
    .bottom-nav {
        padding: 10px 6px;
    }
    
    .nav-btn {
        padding: 6px 10px;
        max-width: 85px;
        min-width: 60px;
        gap: 5px;
    }
    
    .nav-btn i {
        font-size: 20px;
    }
    
    .nav-btn span {
        font-size: 10px;
    }
}

/* للشاشات الصغيرة */
@media (max-width: 480px) {
    * {
        font-size: 12px;
    }
    
    h1 { font-size: 24px !important; }
    h2 { font-size: 20px !important; }
    h3 { font-size: 16px !important; }
    
    .top-header { height: 55px; }
    
    .main-container { 
        padding-top: <?php echo $show_header ? '70px' : '10px'; ?> !important;
        padding-bottom: 70px !important;
    }
    
    .logo-img {
        width: 32px;
        height: 32px;
    }
    
    .site-name {
        font-size: 1.1rem;
    }
    
    .bottom-nav {
        padding: 8px 4px;
    }
    
    .nav-btn {
        padding: 5px 6px;
        max-width: 75px;
        min-width: 55px;
        gap: 4px;
    }
    
    .nav-btn i {
        font-size: 18px;
    }
    
    .nav-btn span {
        font-size: 9px;
    }
}

/* للشاشات الصغيرة جداً */
@media (max-width: 360px) {
    .nav-btn {
        max-width: 65px;
        min-width: 50px;
    }
    
    .nav-btn i {
        font-size: 16px;
    }
    
    .nav-btn span {
        font-size: 8px;
    }
}
    /* منع أي تأثير على الهيدر */
.top-header, .top-header * {
    display: flex !important;
    visibility: visible !important;
    opacity: 1 !important;
    position: fixed !important;
    }
</style>