<?php
/**
 * Moolre Payment Service
 * Handles payment operations with Moolre Mobile Money API
 * Documentation: https://docs.moolre.com
 */

class MoolrePaymentService {
    private $conn;
    private $username;
    private $publicKey;
    private $privateKey;
    private $accountNumber;
    private $baseUrl;
    
    // Channel IDs for different networks
    const CHANNEL_AT = 7;
    const CHANNEL_MTN = 13;
    const CHANNEL_VODAFONE = 6;
    
    // Currency
    const CURRENCY_GHS = 'GHS';
    const CURRENCY_NGN = 'NGN';
    
    // Transaction status
    const TX_STATUS_SUCCESSFUL = 1;
    const TX_STATUS_PENDING = 0;
    const TX_STATUS_FAILED = 2;
    
    public function __construct($connection) {
        $this->conn = $connection;
        $this->loadConfiguration();
    }
    
    /**
     * Load Moolre configuration from database
     */
    private function loadConfiguration() {
        $config = [
            'username' => '',
            'public_key' => '',
            'private_key' => '',
            'account_number' => '',
            'base_url' => 'https://api.moolre.com'
        ];
        
        $keys = ['moolre_username', 'moolre_public_key', 'moolre_private_key', 'moolre_account_number', 'moolre_base_url'];
        
        foreach ($keys as $key) {
            $stmt = $this->conn->prepare("SELECT config_value FROM payment_config WHERE config_key = ?");
            if ($stmt) {
                $stmt->bind_param("s", $key);
                $stmt->execute();
                $result = $stmt->get_result();
                $row = $result->fetch_assoc();
                
                if ($row) {
                    switch ($key) {
                        case 'moolre_username':
                            $config['username'] = $row['config_value'];
                            break;
                        case 'moolre_public_key':
                            $config['public_key'] = $row['config_value'];
                            break;
                        case 'moolre_private_key':
                            $config['private_key'] = $row['config_value'];
                            break;
                        case 'moolre_account_number':
                            $config['account_number'] = $row['config_value'];
                            break;
                        case 'moolre_base_url':
                            $config['base_url'] = $row['config_value'];
                            break;
                    }
                }
                $stmt->close();
            }
        }
        
        $this->username = $config['username'];
        $this->publicKey = $config['public_key'];
        $this->privateKey = $config['private_key'];
        $this->accountNumber = $config['account_number'];
        $this->baseUrl = $config['base_url'] ?: 'https://api.moolre.com';
    }
    
    /**
     * Initiate a payment request
     * 
     * @param string $phoneNumber Customer's mobile money number
     * @param float $amount Amount to charge
     * @param string $reference Unique transaction reference
     * @param int $channel Network channel (MTN=13, Vodafone=6, AT=7)
     * @param string|null $otpCode OTP code for verification (if required)
     * @param string $referenceMessage Description of the payment
     * @return array Response from Moolre API
     */
    public function initiatePayment($phoneNumber, $amount, $reference, $channel = self::CHANNEL_MTN, $otpCode = null, $referenceMessage = 'Payment') {
        // Validate configuration
        if (empty($this->username) || empty($this->publicKey) || empty($this->accountNumber)) {
            return [
                'success' => false,
                'message' => 'Moolre configuration is incomplete. Please configure in admin panel.',
                'code' => 'CONFIG_ERROR'
            ];
        }
        
        // Format phone number (remove all non-digits and ensure it starts with 0)
        $phoneNumber = preg_replace('/[^0-9]/', '', $phoneNumber);
        
        // Remove country code (233) if present
        if (substr($phoneNumber, 0, 3) === '233' && strlen($phoneNumber) == 12) {
            $phoneNumber = '0' . substr($phoneNumber, 3);
        }
        
        // Validate phone number format
        if (!preg_match('/^0[0-9]{9}$/', $phoneNumber)) {
            return [
                'success' => false,
                'message' => 'Invalid phone number format. Phone number must start with 0 and be 10 digits long (e.g., 0241234567)',
                'code' => 'INVALID_PHONE'
            ];
        }
        
        // Prepare payment data
        $payload = [
            'type' => 1,
            'channel' => $channel,
            'currency' => self::CURRENCY_GHS,
            'payer' => $phoneNumber,
            'amount' => number_format($amount, 2, '.', ''),
            'externalref' => $reference,
            'reference' => $referenceMessage,
            'accountnumber' => $this->accountNumber
        ];
        
        // Add OTP code if provided
        if ($otpCode !== null) {
            $payload['otpcode'] = $otpCode;
        }
        
        // Make API request
        $response = $this->makeRequest('/open/transact/payment', $payload, true);
        
        // Log the transaction attempt
        $this->logTransaction($reference, 'payment_initiation', $payload, $response);
        
        return $response;
    }
    
    /**
     * Check payment status
     * 
     * @param string $externalRef Your unique transaction reference
     * @return array Payment status details
     */
    public function checkPaymentStatus($externalRef) {
        $payload = [
            'type' => 1,
            'idtype' => 1,
            'id' => $externalRef,
            'accountnumber' => $this->accountNumber
        ];
        
        $response = $this->makeRequest('/open/transact/status', $payload, true);
        
        // Log the status check
        $this->logTransaction($externalRef, 'status_check', $payload, $response);
        
        return $response;
    }
    
    /**
     * Detect network from phone number
     * 
     * @param string $phoneNumber Phone number to check
     * @return int Channel ID
     */
    public function detectNetwork($phoneNumber) {
        // Remove all non-digit characters
        $phoneNumber = preg_replace('/[^0-9]/', '', $phoneNumber);
        
        // Remove country code (233) if present
        if (substr($phoneNumber, 0, 3) === '233' && strlen($phoneNumber) == 12) {
            $phoneNumber = '0' . substr($phoneNumber, 3);
        }
        
        // Get first 3 digits
        $prefix = substr($phoneNumber, 0, 3);
        
        // MTN prefixes: 024, 054, 055, 059
        if (in_array($prefix, ['024', '054', '055', '059'])) {
            return self::CHANNEL_MTN;
        }
        
        // Vodafone prefixes: 020, 050
        if (in_array($prefix, ['020', '050'])) {
            return self::CHANNEL_VODAFONE;
        }
        
        // AirtelTigo prefixes: 027, 057, 026, 056
        if (in_array($prefix, ['027', '057', '026', '056'])) {
            return self::CHANNEL_AT;
        }
        
        // Default to MTN if unknown
        return self::CHANNEL_MTN;
    }
    
    /**
     * Make HTTP request to Moolre API
     * 
     * @param string $endpoint API endpoint
     * @param array $data Request payload
     * @param bool $usePublicKey Use public key instead of private key
     * @return array Response data
     */
    private function makeRequest($endpoint, $data, $usePublicKey = true) {
        $url = rtrim($this->baseUrl, '/') . $endpoint;
        $apiKey = $usePublicKey ? $this->publicKey : $this->privateKey;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60); // Moolre may take longer to respond
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'X-API-USER: ' . $this->username,
            'X-API-PUBKEY: ' . $apiKey
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        // Try without SSL verification if first attempt fails (for local development)
        if ($response === false) {
            $error = curl_error($ch);
            error_log('Moolre API error (first attempt): ' . $error);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        }
        
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            error_log('Moolre API final error: ' . $error);
            return [
                'success' => false,
                'status' => 0,
                'message' => 'Payment service unavailable: ' . $error,
                'code' => 'CURL_ERROR'
            ];
        }
        
        curl_close($ch);
        
        $responseData = json_decode($response, true);
        
        if (!is_array($responseData)) {
            error_log('Moolre API invalid response: ' . $response);
            return [
                'success' => false,
                'status' => 0,
                'message' => 'Invalid response from payment service',
                'code' => 'INVALID_RESPONSE',
                'raw_response' => $response
            ];
        }
        
        // Parse Moolre response
        $success = ($httpCode === 200 && isset($responseData['status']) && $responseData['status'] == 1);
        
        return [
            'success' => $success,
            'status' => $responseData['status'] ?? 0,
            'code' => $responseData['code'] ?? '',
            'message' => $responseData['message'] ?? '',
            'data' => $responseData['data'] ?? null,
            'go' => $responseData['go'] ?? null,
            'http_code' => $httpCode,
            'raw_response' => $responseData
        ];
    }
    
    /**
     * Log transaction for debugging and audit trail
     * 
     * @param string $reference Transaction reference
     * @param string $action Action type
     * @param array $request Request data
     * @param array $response Response data
     */
    private function logTransaction($reference, $action, $request, $response) {
        try {
            // Remove sensitive data from logs
            $requestLog = $request;
            unset($requestLog['otpcode']);
            
            $logData = json_encode([
                'reference' => $reference,
                'action' => $action,
                'request' => $requestLog,
                'response' => $response,
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            
            error_log('Moolre Transaction: ' . $logData);
            
            // Optionally save to database
            // You can create a moolre_transactions_log table for this
            
        } catch (Exception $e) {
            error_log('Error logging Moolre transaction: ' . $e->getMessage());
        }
    }
    
    /**
     * Verify webhook callback authenticity
     * 
     * @param array $webhookData Webhook payload
     * @param string $secret Shared secret
     * @return bool True if webhook is authentic
     */
    public function verifyWebhook($webhookData, $secret) {
        if (!isset($webhookData['secret'])) {
            return false;
        }
        
        return $webhookData['secret'] === $secret;
    }
    
    /**
     * Format payment amount for display
     * 
     * @param float $amount Amount to format
     * @return string Formatted amount
     */
    public function formatAmount($amount) {
        return 'GHS ' . number_format($amount, 2);
    }
    
    /**
     * Get network name from channel ID
     * 
     * @param int $channelId Channel ID
     * @return string Network name
     */
    public function getNetworkName($channelId) {
        switch ($channelId) {
            case self::CHANNEL_MTN:
                return 'MTN';
            case self::CHANNEL_VODAFONE:
                return 'Vodafone';
            case self::CHANNEL_AT:
                return 'AirtelTigo';
            default:
                return 'Unknown';
        }
    }
    
    /**
     * Check if Moolre is properly configured
     * 
     * @return bool True if configured
     */
    public function isConfigured() {
        return !empty($this->username) && 
               !empty($this->publicKey) && 
               !empty($this->accountNumber);
    }
}

