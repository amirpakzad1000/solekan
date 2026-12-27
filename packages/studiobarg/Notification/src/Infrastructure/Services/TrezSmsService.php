<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Studiobarg\Notification\Domain\Contracts\SmsServiceInterface;

/**
 * Trez SMS Service Implementation
 * 
 * Handles SMS sending through Trez.ir SMS Panel API within the Notification module.
 * Uses username/password authentication instead of API Key.
 */
class TrezSmsService implements SmsServiceInterface
{
    private string $username;
    private string $password;
    private string $phoneNumber;
    private string $baseUrl;
    private int $timeout;
    private bool $enabled;
    private bool $fallbackToLog;

    public function __construct()
    {
        $config = config('notification.sms.trez') ?: config('sms.trez', []);
        
        $this->username = (string) ($config['username'] ?? '');
        $this->password = (string) ($config['password'] ?? '');
        $this->phoneNumber = (string) ($config['phone_number'] ?? '');
        $this->baseUrl = rtrim((string) ($config['base_url'] ?? 'https://smspanel.trez.ir/api/smsAPI'), '/');
        $this->timeout = (int) ($config['timeout'] ?? 30);
        $this->enabled = (bool) (config('notification.sms.enabled') ?? config('sms.enabled', false));
        $this->fallbackToLog = (bool) (config('notification.sms.fallback_to_log') ?? config('sms.fallback_to_log', true));
    }

    /**
     * Send SMS message to a mobile number
     * 
     * @param string $mobile Mobile number (normalized format: 9123456789)
     * @param string $message Message content
     * @return bool True if SMS was sent successfully, false otherwise
     */
    public function send(string $mobile, string $message): bool
    {
        if (!$this->enabled) {
            if ($this->fallbackToLog) {
                Log::info('SMS sending disabled, logging instead', [
                    'mobile' => $this->maskMobile($mobile),
                ]);
            }
            return (bool) config('notification.sms.simulate', false);
        }

        if (empty($this->username) || empty($this->password) || empty($this->phoneNumber) || ! str_starts_with($this->baseUrl, 'https://')) {
            Log::error('Trez SMS configuration missing', [
                'mobile' => $this->maskMobile($mobile),
            ]);
            
            if ($this->fallbackToLog) {
                Log::info('SMS fallback to log', [
                    'mobile' => $this->maskMobile($mobile),
                ]);
            }
            
            return false;
        }

        try {
            // Format mobile number for API (Trez expects array format)
            $formattedMobile = $this->formatMobileForApi($mobile);
            $mobilesArray = [$formattedMobile];

            // Format phone number (if starts with 3000, add 98 prefix)
            $phoneNumber = $this->formatPhoneNumber($this->phoneNumber);

            // Prepare POST data according to Trez API
            $postData = [
                'PhoneNumber' => $phoneNumber,
                'Message' => $message,
                'Mobiles' => $mobilesArray,
                'UserGroupID' => uniqid(),
                'SendDateInTimeStamp' => time(),
            ];

            // Log request details for debugging
            Log::info('Trez SMS API Request', [
                'mobile' => $this->maskMobile($mobile),
                'message_length' => strlen($message),
            ]);

            // Send SMS via Trez API
            $response = Http::timeout($this->timeout)
                ->withBasicAuth($this->username, $this->password)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                ])
                ->post($this->baseUrl . '/SendMessage', $postData);

            $httpCode = $response->status();

            if ($httpCode === 401) {
                Log::error('Trez SMS authentication failed', [
                    'mobile' => $this->maskMobile($mobile),
                ]);
                return false;
            }

            if ($response->successful()) {
                $responseBody = $response->body();
                
                // Log raw response for debugging
                Log::info('Trez SMS API Raw Response', [
                    'mobile' => $this->maskMobile($mobile),
                    'status' => $httpCode,
                ]);
                
                // Decode JSON response - use associative array by default
                $responseData = json_decode($responseBody, true);
                
                // If decoding failed or returned null, try as object
                if ($responseData === null && json_last_error() !== JSON_ERROR_NONE) {
                    Log::warning('Trez SMS API JSON decode failed', [
                        'mobile' => $this->maskMobile($mobile),
                        'json_error' => json_last_error_msg(),
                    ]);
                    $responseData = json_decode($responseBody);
                }
                
                // Normalize to array for easier handling
                if (is_object($responseData)) {
                    $responseData = json_decode(json_encode($responseData), true);
                }
                
                // Check response structure - Trez API returns Result or Message
                if (isset($responseData['Result'])) {
                    Log::info('SMS sent successfully via Trez', [
                        'mobile' => $this->maskMobile($mobile),
                    ]);
                    return true;
                }

                // Check for error message
                if (isset($responseData['Message'])) {
                    $message = $responseData['Message'];
                    Log::info('Trez SMS API response with Message field', [
                        'mobile' => $this->maskMobile($mobile),
                    ]);
                    
                    // If message contains success indicators
                    if (is_string($message) && (stripos($message, 'success') !== false || stripos($message, 'موفق') !== false)) {
                        return true;
                    }
                }
                
                // If we get here, log the full response for debugging
                Log::warning('Trez SMS API returned unexpected response', [
                    'mobile' => $this->maskMobile($mobile),
                ]);
            } else {
                Log::error('Trez SMS API request failed', [
                    'mobile' => $this->maskMobile($mobile),
                    'status' => $httpCode,
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Exception while sending SMS via Trez', [
                'mobile' => $this->maskMobile($mobile),
            ]);
        }

        // Fallback to log if enabled
        if ($this->fallbackToLog) {
            Log::info('SMS fallback to log after API failure', [
                'mobile' => $this->maskMobile($mobile),
            ]);
        }

        return false;
    }

    /**
     * Send OTP code via SMS
     * 
     * @param string $mobile Mobile number (normalized format: 9123456789)
     * @param int $otp OTP code (6 digits)
     * @param string $type OTP type (login, register, reset_password)
     * @return bool True if OTP SMS was sent successfully, false otherwise
     */
    public function sendOtp(string $mobile, int $otp, string $type): bool
    {
        $templates = config('notification.sms.templates', config('sms.templates', []));
        $template = $templates[$type] ?? 'کد تایید شما: {otp}';
        
        $message = str_replace('{otp}', (string) $otp, $template);
        
        // Add system name if not present
        if (strpos($message, 'سامانه') === false) {
            $message .= "\n" . config('app.name');
        }

        return $this->send($mobile, $message);
    }

    /**
     * Format mobile number for API
     * Trez expects format: 09123456789 (with 0 prefix)
     * 
     * @param string $mobile Normalized mobile (9123456789)
     * @return string Formatted mobile (09123456789)
     */
    private function formatMobileForApi(string $mobile): string
    {
        // Remove any non-digit characters
        $mobile = preg_replace('/\D/', '', $mobile);
        
        // If mobile starts with 9, add 0 prefix
        if (strlen($mobile) === 10 && str_starts_with($mobile, '9')) {
            return '0' . $mobile;
        }
        
        // If mobile starts with 0, return as is
        if (str_starts_with($mobile, '0')) {
            return $mobile;
        }
        
        // If mobile starts with 98 (country code), remove it and add 0
        if (str_starts_with($mobile, '98')) {
            return '0' . substr($mobile, 2);
        }
        
        return $mobile;
    }

    /**
     * Format phone number (sender number)
     * If starts with 3000, add 98 prefix as per Trez documentation
     * 
     * @param string $phoneNumber Phone number
     * @return string Formatted phone number
     */
    private function formatPhoneNumber(string $phoneNumber): string
    {
        // Remove any non-digit characters
        $phoneNumber = preg_replace('/\D/', '', $phoneNumber);
        
        // If phone number starts with 3000, add 98 prefix
        if (str_starts_with($phoneNumber, '3000')) {
            return '98' . $phoneNumber;
        }
        
        // If already starts with 98, return as is
        if (str_starts_with($phoneNumber, '98')) {
            return $phoneNumber;
        }
        
        return $phoneNumber;
    }

    /**
     * Mask mobile number for logging
     * 
     * @param string $mobile Mobile number
     * @return string Masked mobile (9122***0984)
     */
    private function maskMobile(string $mobile): string
    {
        if (strlen($mobile) < 4) {
            return '****';
        }

        $start = substr($mobile, 0, 4);
        $end = substr($mobile, -4);
        
        return $start . '***' . $end;
    }
}

