<?php
// =====================================================
// مكتبة OxaPay للسحب التلقائي
// =====================================================

require_once 'oxapay_config.php';

class OxaPayWithdraw {
    private $apiKey;
    private $apiUrl;

    public function __construct($apiKey = OXAPAY_MERCHANT_KEY) {
        $this->apiKey = $apiKey;
        $this->apiUrl = OXAPAY_API_URL;
    }

    /**
     * إجراء سحب تلقائي إلى عنوان محفظة
     */
    public function autoWithdraw($address, $amount, $network = 'Tron', $currency = 'USDT') {
        $url = $this->apiUrl . '/withdrawal';

        $data = [
            'address' => $address,
            'amount' => $amount,
            'network' => $network,
            'currency' => $currency,
            'auto_withdrawal' => true,
            'description' => 'سحب فوري للأرباح - SOL'
        ];

        $headers = [
            'merchant_api_key: ' . $this->apiKey,
            'Content-Type: application/json'
        ];

        return $this->makeRequest('POST', $url, $data, $headers);
    }

    /**
     * الحصول على حالة السحب
     */
    public function getWithdrawStatus($withdrawId) {
        $url = $this->apiUrl . '/withdrawal/status';

        $params = [
            'withdraw_id' => $withdrawId
        ];

        $headers = [
            'merchant_api_key: ' . $this->apiKey,
            'Content-Type: application/json'
        ];

        return $this->makeRequest('GET', $url, $params, $headers);
    }

    /**
     * الحصول على رصيد المحفظة
     */
    public function getBalance() {
        $url = $this->apiUrl . '/balance';

        $headers = [
            'merchant_api_key: ' . $this->apiKey,
            'Content-Type: application/json'
        ];

        return $this->makeRequest('GET', $url, [], $headers);
    }

    /**
     * التحقق من صحة العنوان حسب الشبكة
     */
    public function validateAddress($address, $network) {
        $patterns = [
            'TRON' => '/^T[A-Za-z0-9]{33}$/',
            'BSC' => '/^0x[a-fA-F0-9]{40}$/',
            'ETH' => '/^0x[a-fA-F0-9]{40}$/',
            'POLYGON' => '/^0x[a-fA-F0-9]{40}$/'
        ];
        
        $networkMap = [
            'Tron' => 'TRON',
            'BSC' => 'BSC', 
            'Ethereum' => 'ETH',
            'Polygon' => 'POLYGON'
        ];
        
        $checkNetwork = $networkMap[$network] ?? $network;
        
        return isset($patterns[$checkNetwork]) && preg_match($patterns[$checkNetwork], $address);
    }

    /**
     * جلب بيانات العملة الحقيقية من OxaPay
     */
    public function getCurrencyInfo($currency = 'USDT', $network = null) {
        $url = $this->apiUrl . '/common/currencies';
        
        $headers = [
            'merchant_api_key: ' . $this->apiKey,
            'Content-Type: application/json'
        ];
        
        $result = $this->makeRequest('GET', $url, [], $headers);
        
        if (!$result['success'] || !isset($result['data']['data'][$currency])) {
            return ['success' => false, 'error' => 'فشل جلب بيانات العملة'];
        }
        
        $currencyData = $result['data']['data'][$currency];
        
        if ($network) {
            if (isset($currencyData['networks'][$network])) {
                return [
                    'success' => true,
                    'data' => $currencyData['networks'][$network]
                ];
            }
            return ['success' => false, 'error' => 'الشبكة غير مدعومة'];
        }
        
        return [
            'success' => true,
            'data' => $currencyData['networks']
        ];
    }

    /**
     * حساب رسوم السحب حسب شبكة OxaPay
     */
    public function calculateFee($amount, $network = 'Tron') {
        $currencyInfo = $this->getCurrencyInfo('USDT', $network);
        
        if ($currencyInfo['success']) {
            $fee = $currencyInfo['data']['withdraw_fee'] ?? 1.0;
            $minWithdraw = $currencyInfo['data']['withdraw_min'] ?? 0.01;
        } else {
            $fees = [
                'Tron' => 1.0,
                'BSC' => 0.25,
                'Ethereum' => 5.0,
                'Polygon' => 0.25,
                'The Open Network' => 0.25
            ];
            $fee = $fees[$network] ?? 1.0;
            
            $minWithdraws = [
                'Tron' => 0.01,
                'BSC' => 0.01,
                'Ethereum' => 1.0,
                'Polygon' => 0.01,
                'The Open Network' => 0.01
            ];
            $minWithdraw = $minWithdraws[$network] ?? 0.01;
        }
        
        $netAmount = $amount - $fee;
        
        return [
            'fee' => $fee,
            'net_amount' => $netAmount,
            'total' => $amount,
            'min_withdraw' => $minWithdraw,
            'currency' => 'USDT',
            'network' => $network
        ];
    }

    /**
     * التحقق من الحد الأدنى للسحب
     */
    public function validateWithdrawAmount($amount, $network) {
        $feeInfo = $this->calculateFee(0, $network);
        $minWithdraw = $feeInfo['min_withdraw'];
        
        if ($amount < $minWithdraw) {
            return [
                'valid' => false,
                'message' => "الحد الأدنى للسحب على شبكة $network هو $minWithdraw USDT"
            ];
        }
        
        if ($amount <= $feeInfo['fee']) {
            return [
                'valid' => false,
                'message' => 'المبلغ يجب أن يكون أكبر من رسوم الشبكة'
            ];
        }
        
        return ['valid' => true, 'min_withdraw' => $minWithdraw];
    }

    /**
     * تنفيذ طلب cURL
     */
    private function makeRequest($method, $url, $data = [], $headers = []) {
        $ch = curl_init();

        if ($method == 'GET' && !empty($data)) {
            $url .= '?' . http_build_query($data);
        }

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        if ($method == 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        curl_close($ch);

        if ($error) {
            return ['success' => false, 'error' => $error];
        }

        $result = json_decode($response, true);

        return [
            'success' => $httpCode >= 200 && $httpCode < 300,
            'http_code' => $httpCode,
            'data' => $result
        ];
    }
}
?>