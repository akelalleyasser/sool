<?php
// =====================================================
// مكتبة OxaPay API - مع جميع الشبكات
// =====================================================

require_once 'oxapay_config.php';

class OxaPayAPI {
    private $apiKey;
    private $apiUrl;
    
    public function __construct($apiKey = OXAPAY_MERCHANT_KEY) {
        $this->apiKey = $apiKey;
        $this->apiUrl = OXAPAY_API_URL;
    }
    
    /**
     * إنشاء عنوان ثابت لمستخدم لشبكة محددة
     */
    public function generateStaticAddress($network, $orderId = '', $email = '', $callbackUrl = OXAPAY_CALLBACK_URL) {
        global $SUPPORTED_NETWORKS;
        
        // التحقق من أن الشبكة مدعومة
        if (!isset($SUPPORTED_NETWORKS[$network])) {
            return [
                'success' => false,
                'error' => 'الشبكة غير مدعومة: ' . $network,
                'supported_networks' => array_keys($SUPPORTED_NETWORKS)
            ];
        }
        
        $url = $this->apiUrl . '/payment/static-address';
        
        $data = [
            'network' => $network,
            'to_currency' => 'USDT',
            'auto_withdrawal' => false,
            'callback_url' => $callbackUrl,
            'order_id' => $orderId,
            'description' => 'عنوان إيداع ثابت - ' . $SUPPORTED_NETWORKS[$network]['name']
        ];
        
        if (!empty($email)) {
            $data['email'] = $email;
        }
        
        $headers = [
            'merchant_api_key: ' . $this->apiKey,
            'Content-Type: application/json'
        ];
        
        return $this->makeRequest('POST', $url, $data, $headers);
    }
    
    /**
     * الحصول على معلومات عنوان
     */
    public function getAddressInfo($address) {
        $url = $this->apiUrl . '/payment/static-address';
        
        $params = [
            'address' => $address
        ];
        
        $headers = [
            'merchant_api_key: ' . $this->apiKey,
            'Content-Type: application/json'
        ];
        
        return $this->makeRequest('GET', $url, $params, $headers);
    }
    
    /**
     * إلغاء عنوان ثابت
     */
    public function revokeStaticAddress($address) {
        $url = $this->apiUrl . '/payment/static-address';
        
        $data = [
            'address' => $address
        ];
        
        $headers = [
            'merchant_api_key: ' . $this->apiKey,
            'Content-Type: application/json'
        ];
        
        return $this->makeRequest('DELETE', $url, $data, $headers);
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
        } elseif ($method == 'DELETE') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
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
    
    /**
     * التحقق من توقيع Webhook
     */
    public function verifyWebhookSignature($payload, $signature) {
        $expected = hash_hmac('sha512', $payload, $this->apiKey);
        return hash_equals($expected, $signature);
    }
    
    /**
     * الحصول على معلومات الشبكة المدعومة
     */
    public function getSupportedNetworks() {
        global $SUPPORTED_NETWORKS;
        return $SUPPORTED_NETWORKS;
    }
}
?>