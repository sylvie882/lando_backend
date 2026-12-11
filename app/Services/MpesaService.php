<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MpesaService
{
    /**
     * Get M-Pesa access token
     */
    public function getAccessToken(): ?string
    {
        try {
            $consumerKey = config('services.mpesa.consumer_key', env('MPESA_CONSUMER_KEY'));
            $consumerSecret = config('services.mpesa.consumer_secret', env('MPESA_CONSUMER_SECRET'));
            
            if (!$consumerKey || !$consumerSecret) {
                Log::error('M-Pesa credentials missing');
                return null;
            }

            $response = Http::withBasicAuth($consumerKey, $consumerSecret)
                ->timeout(30)
                ->get('https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials');

            if ($response->successful()) {
                $data = $response->json();
                return $data['access_token'] ?? null;
            }

            Log::error('M-Pesa token failed', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            return null;

        } catch (\Exception $e) {
            Log::error('M-Pesa token exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Format phone number to 254XXXXXXXXX
     */
    public function formatPhoneNumber($phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);
        
        if (strlen($phone) === 10 && substr($phone, 0, 1) === '0') {
            return '254' . substr($phone, 1);
        }
        if (strlen($phone) === 9 && substr($phone, 0, 1) === '7') {
            return '254' . $phone;
        }
        if (strlen($phone) === 12 && substr($phone, 0, 3) === '254') {
            return $phone;
        }
        
        return $phone;
    }
    
    /**
     * Query STK Push status
     */
    public function queryStatus($checkoutRequestId)
    {
        $token = $this->getAccessToken();
        if (!$token) return null;
        
        $businessShortcode = config('services.mpesa.business_shortcode', env('MPESA_BUSINESS_SHORTCODE'));
        $passkey = config('services.mpesa.passkey', env('MPESA_PASSKEY'));
        $timestamp = date('YmdHis');
        $password = base64_encode($businessShortcode . $passkey . $timestamp);
        
        $response = Http::withToken($token)
            ->post('https://api.safaricom.co.ke/mpesa/stkpushquery/v1/query', [
                'BusinessShortCode' => $businessShortcode,
                'Password' => $password,
                'Timestamp' => $timestamp,
                'CheckoutRequestID' => $checkoutRequestId
            ]);
        
        return $response->json();
    }

    /**
     * Initiate STK Push for TILL NUMBER
     */
    public function stkPush($phone, $amount, $reference, $description): array
    {
        try {
            Log::info('M-Pesa STK Push - Till Number', [
                'phone' => $phone,
                'amount' => $amount,
                'reference' => $reference
            ]);

            $token = $this->getAccessToken();
            if (!$token) {
                return ['success' => false, 'error' => 'Failed to get M-Pesa access token'];
            }

            // Get configuration
            $businessShortcode = config('services.mpesa.business_shortcode', env('MPESA_BUSINESS_SHORTCODE')); // 9585631
            $tillNumber = config('services.mpesa.shortcode', env('MPESA_SHORTCODE')); // 3080789 (actual till for customers)
            $passkey = config('services.mpesa.passkey', env('MPESA_PASSKEY'));
            $callbackUrl = config('services.mpesa.callback_url', env('MPESA_CALLBACK_URL', 'https://api.hypermarket.co.ke'));
            
            if (!$businessShortcode || !$tillNumber || !$passkey) {
                Log::error('M-Pesa config missing', [
                    'business_shortcode' => $businessShortcode,
                    'till_number' => $tillNumber,
                    'has_passkey' => !empty($passkey)
                ]);
                return ['success' => false, 'error' => 'M-Pesa configuration incomplete'];
            }

            $formattedPhone = $this->formatPhoneNumber($phone);
            $timestamp = date('YmdHis');
            $password = base64_encode($businessShortcode . $passkey . $timestamp);

            // CRITICAL: Use BusinessShortcode=9585631, PartyB=3080789 (actual till)
            $payload = [
                'BusinessShortCode' => $businessShortcode, // 9585631
                'Password' => $password,
                'Timestamp' => $timestamp,
                'TransactionType' => 'CustomerBuyGoodsOnline',
                'Amount' => (int) ceil($amount),
                'PartyA' => $formattedPhone,
                'PartyB' => $tillNumber, // 3080789 (actual till customers pay to)
                'PhoneNumber' => $formattedPhone,
                'CallBackURL' => rtrim($callbackUrl, '/') . '/api/payments/mpesa/callback',
                'AccountReference' => substr($reference, 0, 12),
                'TransactionDesc' => substr($description, 0, 13)
            ];

            Log::info('M-Pesa STK Payload', [
                'business_shortcode' => $businessShortcode,
                'till_number_partyb' => $tillNumber,
                'phone' => $formattedPhone,
                'amount' => $amount
            ]);

            $response = Http::withToken($token)
                ->timeout(30)
                ->post('https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest', $payload);

            $responseData = $response->json();
            
            Log::info('M-Pesa STK Response', [
                'status' => $response->status(),
                'ResponseCode' => $responseData['ResponseCode'] ?? null,
                'ResponseDescription' => $responseData['ResponseDescription'] ?? null,
                'CustomerMessage' => $responseData['CustomerMessage'] ?? null,
                'CheckoutRequestID' => $responseData['CheckoutRequestID'] ?? null
            ]);

            if ($response->successful() && isset($responseData['ResponseCode']) && $responseData['ResponseCode'] == '0') {
                return [
                    'success' => true,
                    'checkout_request_id' => $responseData['CheckoutRequestID'],
                    'merchant_request_id' => $responseData['MerchantRequestID'],
                    'customer_message' => $responseData['CustomerMessage'] ?? 'STK Push sent'
                ];
            }

            $errorMessage = $responseData['errorMessage'] ?? 
                           $responseData['ResponseDescription'] ?? 
                           'STK push failed';
            
            Log::error('M-Pesa STK Push failed', ['error' => $errorMessage, 'response' => $responseData]);
            
            return ['success' => false, 'error' => $errorMessage];

        } catch (\Exception $e) {
            Log::error('M-Pesa STK Push exception: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}