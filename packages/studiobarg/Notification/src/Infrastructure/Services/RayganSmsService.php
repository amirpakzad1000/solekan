<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Studiobarg\Notification\Domain\Contracts\SmsServiceInterface;

/**
 * RayganSMS Service Implementation
 * 
 * Handles SMS sending through RayganSMS API within the Notification module.
 */
class RayganSmsService implements SmsServiceInterface
{
    private string $apiKey;
    private string $sender;
    private string $baseUrl;
    private int $timeout;
    private bool $enabled;
    private bool $fallbackToLog;

    public function __construct()
    {
        $config = config('notification.sms.raygansms') ?: config('sms.raygansms', []);
        
        $this->apiKey = (string) ($config['api_key'] ?? '');
        $this->sender = (string) ($config['sender'] ?? '');
        $this->baseUrl = rtrim((string) ($config['base_url'] ?? 'https://api.raygansms.com/'), '/');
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

        if (empty($this->apiKey) || empty($this->sender) || ! str_starts_with($this->baseUrl, 'https://')) {
            Log::error('RayganSMS configuration missing', [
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
            // Format mobile number for API (add 0 prefix if needed)
            $formattedMobile = $this->formatMobileForApi($mobile);

            // Send SMS via RayganSMS API
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post($this->baseUrl . '/api/v1/sms/send', [
                    'sender' => $this->sender,
                    'mobile' => $formattedMobile,
                    'message' => $message,
                ]);

            if ($response->successful()) {
                $responseData = $response->json();
                
                // Check if SMS was sent successfully
                if (isset($responseData['status']) && $responseData['status'] === 'success') {
                    Log::info('SMS sent successfully via RayganSMS', [
                        'mobile' => $this->maskMobile($mobile),
                        'message_id' => $responseData['message_id'] ?? null,
                    ]);
                    return true;
                }

                Log::warning('RayganSMS API returned unsuccessful status', [
                    'mobile' => $this->maskMobile($mobile),
                ]);
            } else {
                Log::error('RayganSMS API request failed', [
                    'mobile' => $this->maskMobile($mobile),
                    'status' => $response->status(),
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Exception while sending SMS via RayganSMS', [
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
     * RayganSMS expects format: 09123456789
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

