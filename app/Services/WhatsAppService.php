<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    protected $token;
    protected $baseUrl;

    public function __construct($organizerId = null)
    {
        $this->baseUrl = config('fonnte.base_url');
        $this->token = $this->resolveToken($organizerId);
    }

    protected function resolveToken($organizerId = null)
    {
        // Jika ada organizerId spesifik (misal dari Job)
        if ($organizerId) {
            $token = \App\Models\Setting::withoutGlobalScopes()
                ->where('organizer_id', $organizerId)
                ->where('key', 'fonnte_token')
                ->first()?->value;
            
            if ($token) return $token;
        }

        // Coba ambil dari context Tenant saat ini
        $tenantService = app(\App\Services\TenantService::class);
        if ($tenantService->isTenantScope()) {
            $token = \App\Models\Setting::where('key', 'fonnte_token')->first()?->value;
            if ($token) return $token;
        }

        // Fallback terakhir: Global Setting atau Config
        return \App\Models\Setting::withoutGlobalScopes()
            ->whereNull('organizer_id')
            ->where('key', 'fonnte_token')
            ->first()?->value ?: config('fonnte.token');
    }

    /**
     * Format phone number to international format (628...)
     */
    public function formatPhoneNumber($number)
    {
        // 1. Remove non-numeric characters (except leading plus if we want to keep it, but Fonnte usually wants just numbers)
        $number = preg_replace('/[^0-9]/', '', $number);
        
        // 2. If it starts with '0', it's definitely a local number needing a prefix
        if (str_starts_with($number, '0')) {
            return '62' . substr($number, 1);
        }

        // 3. Smart Detection: If it's already in international format (e.g., starts with 62, 65, 1, 44, etc.)
        // A common pattern for international numbers is 7-15 digits.
        // If it starts with '8' and is 9-12 digits long, it's likely Indonesian without prefix '0' or '62'.
        if (str_starts_with($number, '8') && strlen($number) >= 9 && strlen($number) <= 13) {
            // Check if it already looks like a country code (e.g., 852 for HK, 81 for Japan)
            // But for this region, '8' is very strongly Indonesian.
            // However, to be safe, if we have a Singapore number like 81234567 (8 digits),
            // and we didn't provide '65', we might still have an issue.
            // BEST PRACTICE: Encourage users to use '65' or '62' in Excel.
            return '62' . $number;
        }

        // 4. If it starts with a known country code like 62 or 65, return as is
        // You can expand this list if needed, or just assume if it's > 10 digits and starts with something else, it's fine.
        return $number;
    }

    /**
     * Get the platform's global default token.
     */
    protected function getGlobalToken()
    {
        return \App\Models\Setting::withoutGlobalScopes()
            ->whereNull('organizer_id')
            ->where('key', 'fonnte_token')
            ->first()?->value ?: config('fonnte.token');
    }

    /**
     * Send a standard text message with Smart Fallback
     */
    public function sendMessage($to, $message)
    {
        return $this->send($to, $message);
    }

    /**
     * Send a file/attachment with Smart Fallback
     */
    public function sendFile($to, $message, $url, $fallbackUrl = null, $filename = null)
    {
        return $this->send($to, $message, $url, $fallbackUrl, $filename);
    }

    /**
     * Unified send method with Smart Fallback logic
     */
    protected function send($to, $message, $url = null, $fallbackUrl = null, $filename = null)
    {
        try {
            $formattedNumber = $this->formatPhoneNumber($to);
            $globalToken = $this->getGlobalToken();

            // 1. ATTEMPT 1: Using current resolved token
            $response = $this->executeSend($this->token, $formattedNumber, $message, $url, $filename);
            $result = $response->json();

            // 2. CHECK FOR FAILURE (Token Error)
            $isTokenError = (isset($result['status']) && $result['status'] == false) && 
                            (
                                str_contains(strtolower($result['reason'] ?? ''), 'invalid') || 
                                str_contains(strtolower($result['reason'] ?? ''), 'authorized') ||
                                str_contains(strtolower($result['detail'] ?? ''), 'invalid')
                            );

            // 3. SMART FALLBACK (Token Issues)
            if ($isTokenError && $this->token !== $globalToken) {
                Log::warning("WhatsApp Smart Fallback Triggered (Token Issue) for: " . $to);
                
                $response = $this->executeSend($globalToken, $formattedNumber, $message, $url, $filename);
                $result = $response->json();

                if (isset($result['status']) && $result['status'] == true) {
                    $result['fallback_used'] = true;
                    return $result;
                }
            }

            // 4. ATTACHMENT FALLBACK (Plan/Package Restrictions)
            $isAttachmentError = (isset($result['status']) && $result['status'] == false) && 
                                 (
                                     str_contains(strtolower($result['reason'] ?? ''), 'support') || 
                                     str_contains(strtolower($result['reason'] ?? ''), 'package') ||
                                     str_contains(strtolower($result['reason'] ?? ''), 'attachment') ||
                                     str_contains(strtolower($result['reason'] ?? ''), 'free') ||
                                     str_contains(strtolower($result['detail'] ?? ''), 'package')
                                 );

            if ($isAttachmentError && $url) {
                Log::warning("Fonnte plan doesn't support attachments (Reason: ".($result['reason'] ?? 'Unknown')."). Falling back to plain text for: " . $to);
                
                // Use fallbackUrl if provided (e.g., Ticket Page), otherwise use the attachment URL
                $finalLink = $fallbackUrl ?: $url;
                $fallbackMessage = $message . "\n\n🔗 Lihat Tiket Anda di Sini:\n" . $finalLink;
                
                $response = $this->executeSend($this->token, $formattedNumber, $fallbackMessage);
                $result = $response->json();

                if (isset($result['status']) && $result['status'] == true) {
                    $result['attachment_fallback_used'] = true;
                }
            }

            return $result;
        } catch (\Exception $e) {
            Log::error('WhatsApp Service Error: ' . $e->getMessage());
            return [
                'status' => false,
                'reason' => $e->getMessage()
            ];
        }
    }

    /**
     * Core execution of the Fonnte API call
     */
    protected function executeSend($token, $target, $message, $url = null, $filename = null)
    {
        $params = [
            'target' => $target,
            'message' => $message,
            'delay' => '2',
            // 'countryCode' removed to prevent overriding international numbers
        ];

        if ($url) {
            $params['url'] = $url;
            if ($filename) {
                $params['filename'] = $filename;
            }
        }

        return Http::withOptions([
            'force_ip_resolve' => 'v4',
            'connect_timeout' => 10,
        ])->withHeaders([
            'Authorization' => $token,
        ])->asForm()->post($this->baseUrl . '/send', $params);
    }

    /**
     * Webhook Verification (Optional but recommended)
     */
    public function verifyWebhook($request)
    {
        // Log webhook data for debugging or status updates
        Log::info('WhatsApp Webhook Received', $request->all());
        
        return true;
    }

    /**
     * Get real-time device status from Fonnte
     * Returns: [status, device_status, name, device, package, quota, expired]
     */
    public function getDeviceStatus()
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => $this->token,
            ])->asForm()->post($this->baseUrl . '/device');

            $result = $response->json();

            if (isset($result['status']) && $result['status'] == true) {
                return [
                    'connected' => in_array(($result['device_status'] ?? ''), ['connected', 'connect']),
                    'status_text' => $result['device_status'] ?? 'unknown',
                    'name' => $result['name'] ?? '-',
                    'device' => $result['device'] ?? '-',
                    'package' => $result['package'] ?? 'Free',
                    'quota' => $result['quota'] ?? 0,
                    'expired' => $result['expired'] ?? '-',
                ];
            }

            return [
                'connected' => false,
                'status_text' => $result['reason'] ?? 'Invalid Token',
            ];
        } catch (\Exception $e) {
            return [
                'connected' => false,
                'status_text' => 'Connection Error',
            ];
        }
    }
}
