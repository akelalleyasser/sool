<?php
// =====================================================
// إعدادات OxaPay - مع جميع الشبكات
// =====================================================

define('OXAPAY_MERCHANT_KEY', 'R8OIVD-9BR1ZK-DFGQYP-GWSC75');
define('OXAPAY_API_URL', 'https://api.oxapay.com/v1');
define('OXAPAY_CALLBACK_URL', 'https://sol.kesug.com/oxapay_webhook.php');

// الشبكات المدعومة
$SUPPORTED_NETWORKS = [
    'TRON' => [
        'name' => 'TRC20',
        'currency' => 'USDT',
        'network' => 'TRON',
        'icon' => 'fa-bolt',
        'color' => '#EB4B4B',
        'fee' => 1.0,
        'min_deposit' => 10,
        'description' => 'شبكة ترون - رسوم منخفضة وسريعة'
    ],
    'BSC' => [
        'name' => 'BEP20',
        'currency' => 'USDT',
        'network' => 'BSC',
        'icon' => 'fa-cube',
        'color' => '#F3BA2F',
        'fee' => 0.8,
        'min_deposit' => 10,
        'description' => 'شبكة بينانس - الأكثر استخداماً'
    ],
    'ETH' => [
        'name' => 'ERC20',
        'currency' => 'USDT',
        'network' => 'ETH',
        'icon' => 'fa-ethereum',
        'color' => '#627EEA',
        'fee' => 4.0,
        'min_deposit' => 20,
        'description' => 'شبكة إيثيريوم - آمنة ولكن رسومها أعلى'
    ]
];

// العملات المدعومة
$SUPPORTED_CURRENCIES = ['USDT'];
?>