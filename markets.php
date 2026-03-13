<?php
// =====================================================
// صفحة الأسواق - أسعار العملات الرقمية
// =====================================================

define('ACCESS_ALLOWED', true);
require_once 'config.php';
require_once 'auth.php';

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

// جلب عدد الإشعارات غير المقروءة
$unread_count = getUnreadCount($conn, $user_id);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>الأسواق - SOL</title>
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
            max-width: 1000px;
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

        .page-title p {
            color: #888;
            font-size: 16px;
        }

        .search-container {
            margin-bottom: 20px;
            position: sticky;
            top: 70px;
            z-index: 100;
            background: rgba(0, 0, 0, 0.9);
            backdrop-filter: blur(10px);
            padding: 15px 0;
            border-radius: 0 0 30px 30px;
        }

        .search-box {
            position: relative;
            max-width: 500px;
            margin: 0 auto;
        }

        .search-box i {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: #F7931A;
            font-size: 18px;
        }

        #searchInput {
            width: 100%;
            padding: 15px 50px 15px 20px;
            background: rgba(30, 30, 30, 0.9);
            border: 2px solid rgba(247, 147, 26, 0.3);
            border-radius: 50px;
            color: white;
            font-size: 16px;
            font-family: 'Tajawal', sans-serif;
            transition: all 0.3s;
        }

        #searchInput:focus {
            outline: none;
            border-color: #F7931A;
            background: rgba(40, 40, 40, 0.95);
            box-shadow: 0 0 30px rgba(247, 147, 26, 0.3);
        }

        .market-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: rgba(20, 20, 20, 0.7);
            backdrop-filter: blur(15px);
            border-radius: 20px;
            padding: 15px;
            border: 1px solid rgba(247, 147, 26, 0.15);
            text-align: center;
        }

        .stat-label {
            color: #888;
            font-size: 12px;
            margin-bottom: 5px;
        }

        .stat-value {
            font-size: 18px;
            font-weight: 700;
            color: #F7931A;
        }

        .stat-change {
            font-size: 11px;
            margin-top: 5px;
        }

        .stat-change.positive {
            color: #4CAF50;
        }

        .stat-change.negative {
            color: #f44336;
        }

        .markets-container {
            background: rgba(20, 20, 20, 0.5);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            padding: 20px;
            border: 1px solid rgba(247, 147, 26, 0.1);
        }
        /* تعويض مساحة الهيدر */
.main-container {
    padding-top: 85px !important;
}

.page-title {
    margin-top: 0;
    padding-top: 0;
        }

        .market-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            padding-bottom: 15px;
        }

        .tab-btn {
            background: transparent;
            border: none;
            color: #888;
            padding: 8px 20px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            border-radius: 30px;
        }

        .tab-btn:hover {
            color: #F7931A;
            background: rgba(247, 147, 26, 0.1);
        }

        .tab-btn.active {
            color: black;
            background: linear-gradient(135deg, #F7931A, #FFB347);
        }

        .coins-list {
            display: flex;
            flex-direction: column;
            gap: 5px;
            max-height: 500px;
            overflow-y: auto;
            padding-left: 5px;
        }

        .coins-list::-webkit-scrollbar {
            width: 6px;
        }

        .coins-list::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.05);
            border-radius: 10px;
        }

        .coins-list::-webkit-scrollbar-thumb {
            background: #F7931A;
            border-radius: 10px;
        }

        .coin-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px;
            background: rgba(0, 0, 0, 0.3);
            border-radius: 16px;
            transition: all 0.3s;
            cursor: pointer;
            border: 1px solid transparent;
        }

        .coin-item:hover {
            background: rgba(247, 147, 26, 0.05);
            border-color: rgba(247, 147, 26, 0.2);
            transform: translateX(-5px);
        }

        .coin-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .coin-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(247, 147, 26, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: #F7931A;
        }

        .coin-details {
            display: flex;
            flex-direction: column;
        }

        .coin-name {
            font-size: 16px;
            font-weight: 700;
            color: white;
        }

        .coin-symbol {
            font-size: 12px;
            color: #888;
            margin-top: 2px;
        }

        .coin-price-info {
            text-align: left;
        }

        .coin-price {
            font-size: 18px;
            font-weight: 700;
            color: white;
            direction: ltr;
        }

        .coin-change {
            font-size: 12px;
            margin-top: 3px;
            direction: ltr;
        }

        .coin-change.positive {
            color: #4CAF50;
        }

        .coin-change.negative {
            color: #f44336;
        }

        .loading {
            text-align: center;
            padding: 60px;
            color: #F7931A;
        }

        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 3px solid rgba(247,147,26,0.1);
            border-top-color: #F7931A;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 15px;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .last-updated {
            text-align: left;
            color: #888;
            font-size: 12px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        .favorite-btn {
            background: transparent;
            border: none;
            color: #888;
            cursor: pointer;
            margin-left: 10px;
            transition: all 0.2s;
        }

        .favorite-btn:hover {
            color: #F7931A;
        }

        .favorite-btn.active {
            color: #F7931A;
        }

        @media (max-width: 768px) {
            .market-stats {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .page-title h1 {
                font-size: 32px;
            }
        }

        @media (max-width: 480px) {
            .market-tabs {
                flex-wrap: wrap;
            }
            
            .tab-btn {
                flex: 1;
                padding: 8px 10px;
                font-size: 13px;
            }
            
            .coin-item {
                padding: 12px;
            }
            
            .coin-price {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    
    </div>

    <div class="main-container">
        <div class="page-title">
            <h1>الأسواق</h1>
            <p>أسعار العملات الرقمية مباشرة من Binance</p>
        </div>

        <!-- خانة البحث -->
        <div class="search-container">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="ابحث عن عملة ...">
            </div>
        </div>

        <!-- إحصائيات السوق -->
        <div class="market-stats" id="marketStats">
            <div class="stat-card">
                <div class="stat-label">إجمالي السوق</div>
                <div class="stat-value" id="totalMarketCap">...</div>
                <div class="stat-change" id="marketCapChange"></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">حجم التداول</div>
                <div class="stat-value" id="totalVolume">...</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">العملات النشطة</div>
                <div class="stat-value" id="activeCoins">...</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">دومينانس BTC</div>
                <div class="stat-value" id="btcDominance">...</div>
            </div>
        </div>

        <!-- قائمة العملات -->
        <div class="markets-container">
            <div class="market-tabs">
                <button class="tab-btn active" onclick="switchTab('all')">الكل</button>
                <button class="tab-btn" onclick="switchTab('gainers')">الرابحون</button>
                <button class="tab-btn" onclick="switchTab('losers')">الخاسرون</button>
                <button class="tab-btn" onclick="switchTab('volume')">الأكثر تداولاً</button>
                <button class="tab-btn" onclick="switchTab('favorites')">المفضلة</button>
            </div>

            <div class="coins-list" id="coinsList">
                <div class="loading">
                    <div class="loading-spinner"></div>
                    <p>جاري تحميل الأسعار ...</p>
                </div>
            </div>

            <div class="last-updated" id="lastUpdated">
                آخر تحديث: جاري التحميل...
            </div>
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

        .toast-content {
            flex: 1;
        }

        .toast-title {
            font-size: 16px;
            font-weight: 700;
            color: white;
            margin-bottom: 4px;
        }

        .toast-message {
            font-size: 14px;
            color: #aaa;
        }

        .toast-close {
            color: #888;
            cursor: pointer;
            padding: 8px;
        }

        .toast-close:hover {
            color: #F7931A;
        }
    </style>

    <script>
        let allCoins = [];
        let displayedCoins = [];
        let favorites = JSON.parse(localStorage.getItem('favorites')) || [];
        let currentTab = 'all';
        let updateInterval;

        // قائمة العملات الرئيسية (للعرض)
        const TOP_COINS = ['BTC', 'ETH', 'BNB', 'SOL', 'XRP', 'ADA', 'DOGE', 'SHIB', 'DOT', 'MATIC', 'LTC', 'TRX', 'AVAX', 'LINK', 'BCH', 'UNI', 'ATOM', 'ETC', 'FIL', 'APT'];

        async function fetchMarketData() {
            try {
                const response = await fetch('https://api.binance.com/api/v3/ticker/24hr');
                
                if (!response.ok) {
                    throw new Error('فشل الاتصال');
                }

                const data = await response.json();
                
                // معالجة البيانات
                let processedCoins = [];
                let btcPrice = 0;
                let totalVolume = 0;
                
                data.forEach(item => {
                    // نحتاج فقط أزواج USDT
                    if (item.symbol.endsWith('USDT')) {
                        const baseAsset = item.symbol.replace('USDT', '');
                        
                        // تصفية العملات بطول اسم معقول
                        if (baseAsset.length <= 10 && parseFloat(item.lastPrice) > 0) {
                            const price = parseFloat(item.lastPrice);
                            const volume = parseFloat(item.quoteVolume);
                            const change = parseFloat(item.priceChangePercent);
                            
                            totalVolume += volume;
                            
                            if (baseAsset === 'BTC') {
                                btcPrice = price;
                            }
                            
                            // فقط العملات الرئيسية + ذات الحجم الكبير
                            if (TOP_COINS.includes(baseAsset) || volume > 1000000) {
                                processedCoins.push({
                                    symbol: baseAsset,
                                    price: price,
                                    change: change,
                                    volume: volume,
                                    high: parseFloat(item.highPrice),
                                    low: parseFloat(item.lowPrice)
                                });
                            }
                        }
                    }
                });
                
                // ترتيب حسب الحجم
                processedCoins.sort((a, b) => b.volume - a.volume);
                
                allCoins = processedCoins;
                
                // تحديث الإحصائيات
                updateStats(processedCoins, btcPrice, totalVolume);
                
                // تطبيق التبويب الحالي والبحث
                applyFilters();
                
                // تحديث وقت آخر تحديث
                document.getElementById('lastUpdated').innerHTML = 
                    `آخر تحديث: ${new Date().toLocaleTimeString('ar-SA')}`;
                    
            } catch (error) {
                console.error('Error fetching data:', error);
                showToast('حدث خطأ في تحميل البيانات', 'error');
            }
        }

        function updateStats(coins, btcPrice, totalVolume) {
            // عدد العملات
            document.getElementById('activeCoins').textContent = coins.length;
            
            // حجم التداول
            document.getElementById('totalVolume').textContent = 
                formatLargeNumber(totalVolume) + ' USDT';
            
            // دومينانس BTC
            let btcVolume = 0;
            coins.forEach(coin => {
                if (coin.symbol === 'BTC') {
                    btcVolume = coin.volume;
                }
            });
            
            const btcDominance = totalVolume > 0 ? ((btcVolume / totalVolume) * 100).toFixed(1) : '0.0';
            document.getElementById('btcDominance').textContent = btcDominance + '%';
            
            // إجمالي السوق (تقريبي)
            const totalMarketCap = '2.5T'; // قيمة تقريبية (لا يمكن حسابها من Binance API)
            document.getElementById('totalMarketCap').textContent = totalMarketCap;
            
            // تغير السوق
            const avgChange = coins.reduce((acc, coin) => acc + coin.change, 0) / coins.length;
            const changeElement = document.getElementById('marketCapChange');
            changeElement.textContent = avgChange.toFixed(1) + '%';
            changeElement.className = 'stat-change ' + (avgChange >= 0 ? 'positive' : 'negative');
        }

        function applyFilters() {
            let filtered = [...allCoins];
            
            // تطبيق التبويب
            switch(currentTab) {
                case 'gainers':
                    filtered = filtered.filter(c => c.change > 5).sort((a, b) => b.change - a.change);
                    break;
                case 'losers':
                    filtered = filtered.filter(c => c.change < -5).sort((a, b) => a.change - b.change);
                    break;
                case 'volume':
                    filtered = filtered.sort((a, b) => b.volume - a.volume);
                    break;
                case 'favorites':
                    filtered = filtered.filter(c => favorites.includes(c.symbol));
                    break;
                default:
                    filtered = filtered.sort((a, b) => b.volume - a.volume);
            }
            
            // تطبيق البحث
            const searchTerm = document.getElementById('searchInput').value.toUpperCase();
            if (searchTerm) {
                filtered = filtered.filter(coin => 
                    coin.symbol.includes(searchTerm)
                );
            }
            
            displayedCoins = filtered;
            displayCoins(filtered);
        }

        function displayCoins(coins) {
            const container = document.getElementById('coinsList');
            
            if (!coins || coins.length === 0) {
                container.innerHTML = `
                    <div style="text-align: center; padding: 40px; color: #888;">
                        <i class="fas fa-search" style="font-size: 40px; opacity: 0.3; margin-bottom: 15px;"></i>
                        <p>لا توجد نتائج للبحث</p>
                    </div>
                `;
                return;
            }

            let html = '';
            
            coins.slice(0, 50).forEach(coin => {
                const isFavorite = favorites.includes(coin.symbol);
                const changeClass = coin.change >= 0 ? 'positive' : 'negative';
                const changeSymbol = coin.change >= 0 ? '▲' : '▼';
                
                html += `
                    <div class="coin-item" onclick="showCoinDetails('${coin.symbol}')">
                        <div class="coin-info">
                            <div class="coin-icon">
                                ${coin.symbol.charAt(0)}
                            </div>
                            <div class="coin-details">
                                <span class="coin-name">${coin.symbol}</span>
                                <span class="coin-symbol">حجم: ${formatLargeNumber(coin.volume)}</span>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center;">
                            <div class="coin-price-info">
                                <div class="coin-price">$${formatPrice(coin.price)}</div>
                                <div class="coin-change ${changeClass}">
                                    ${changeSymbol} ${Math.abs(coin.change).toFixed(2)}%
                                </div>
                            </div>
                            <button class="favorite-btn ${isFavorite ? 'active' : ''}" 
                                    onclick="toggleFavorite(event, '${coin.symbol}')">
                                <i class="fas fa-star"></i>
                            </button>
                        </div>
                    </div>
                `;
            });
            
            container.innerHTML = html;
        }

        function formatPrice(price) {
            if (price < 0.00000001) return price.toFixed(12);
            if (price < 0.000001) return price.toFixed(10);
            if (price < 0.0001) return price.toFixed(8);
            if (price < 0.01) return price.toFixed(6);
            if (price < 1) return price.toFixed(4);
            if (price < 10) return price.toFixed(3);
            if (price < 100) return price.toFixed(2);
            if (price < 1000) return price.toFixed(1);
            
            return price.toLocaleString(undefined, {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function formatLargeNumber(num) {
            if (num >= 1e9) return (num / 1e9).toFixed(1) + 'B';
            if (num >= 1e6) return (num / 1e6).toFixed(1) + 'M';
            if (num >= 1e3) return (num / 1e3).toFixed(1) + 'K';
            return num.toFixed(0);
        }

        function switchTab(tab) {
            currentTab = tab;
            
            // تحديث الأزرار
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            
            applyFilters();
        }

        function toggleFavorite(event, symbol) {
            event.stopPropagation();
            
            const index = favorites.indexOf(symbol);
            if (index === -1) {
                favorites.push(symbol);
                showToast(`تمت إضافة ${symbol} للمفضلة`);
            } else {
                favorites.splice(index, 1);
                showToast(`تمت إزالة ${symbol} من المفضلة`);
            }
            
            localStorage.setItem('favorites', JSON.stringify(favorites));
            
            // تحديث عرض الأزرار
            if (currentTab === 'favorites') {
                applyFilters();
            } else {
                // تحديث أيقونة النجمة فقط
                const btn = event.target.closest('.favorite-btn');
                btn.classList.toggle('active');
            }
        }

        function showCoinDetails(symbol) {
            // يمكن توجيه المستخدم لصفحة تفاصيل العملة
            showToast(`جاري تحميل تفاصيل ${symbol}...`);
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

        // إعداد البحث
        document.getElementById('searchInput').addEventListener('input', function() {
            clearTimeout(window.searchTimeout);
            window.searchTimeout = setTimeout(() => {
                applyFilters();
            }, 300);
        });

        // بدء التطبيق
        function startApp() {
            fetchMarketData();
            
            // تحديث كل 10 ثواني
            updateInterval = setInterval(fetchMarketData, 10000);
        }

        // تنظيف عند إغلاق الصفحة
        window.addEventListener('beforeunload', function() {
            if (updateInterval) {
                clearInterval(updateInterval);
            }
        });

        window.onload = startApp;
    </script>
    <?php include 'navbar.php'; ?>
</body>
</html>