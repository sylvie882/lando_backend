<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PayPalService
{
    private $clientId;
    private $clientSecret;
    private $apiUrl;
    private $accessToken;
    private $isConfigured = false;

    public function __construct()
    {
        $this->clientId = config('services.paypal.client_id');
        $this->clientSecret = config('services.paypal.client_secret');
        
        // Check if PayPal is configured
        $this->isConfigured = !empty($this->clientId) && !empty($this->clientSecret);
        
        if ($this->isConfigured) {
            $this->apiUrl = config('services.paypal.sandbox', true)
                ? 'https://api-m.sandbox.paypal.com'
                : 'https://api-m.paypal.com';
            
            // Try to authenticate, but don't throw exception if it fails
            try {
                $this->authenticate();
            } catch (\Exception $e) {
                Log::error('PayPal authentication failed: ' . $e->getMessage());
                $this->isConfigured = false;
            }
        } else {
            Log::info('PayPal service initialized without credentials - payments disabled');
        }
    }

    private function authenticate()
    {
        // Skip if not configured
        if (!$this->isConfigured) {
            return null;
        }

        $response = Http::withBasicAuth($this->clientId, $this->clientSecret)
            ->asForm()
            ->post($this->apiUrl . '/v1/oauth2/token', [
                'grant_type' => 'client_credentials'
            ]);

        if ($response->successful()) {
            $this->accessToken = $response->json()['access_token'];
            return $this->accessToken;
        } else {
            Log::error('PayPal authentication failed', $response->json());
            $this->isConfigured = false;
            throw new \Exception('PayPal authentication failed');
        }
    }

    public function capturePayment($paymentId, $amount, $currency = 'USD', $orderId = null)
    {
        // Return error if not configured
        if (!$this->isConfigured || !$this->accessToken) {
            return [
                'success' => false,
                'message' => 'PayPal payment is not configured. Please contact support.'
            ];
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->post($this->apiUrl . '/v2/checkout/orders/' . $paymentId . '/capture');

            if ($response->successful()) {
                $data = $response->json();
                return [
                    'success' => true,
                    'transaction_id' => $data['id'],
                    'paypal_order_id' => $data['id'],
                    'status' => $data['status'],
                    'payer' => $data['payer'] ?? null,
                    'purchase_units' => $data['purchase_units'] ?? []
                ];
            } else {
                Log::error('PayPal capture failed', $response->json());
                return [
                    'success' => false,
                    'message' => $response->json()['message'] ?? 'Payment capture failed'
                ];
            }
        } catch (\Exception $e) {
            Log::error('PayPal capture exception: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'PayPal payment failed: ' . $e->getMessage()
            ];
        }
    }

    public function verifyWebhook($payload, $signature)
    {
        // Return false if not configured
        if (!$this->isConfigured) {
            return false;
        }
        
        // Implement PayPal webhook verification
        return true; // Simplified - implement proper verification
    }

    // Helper method to check if PayPal is configured
    public function isConfigured()
    {
        return $this->isConfigured;
    }
}