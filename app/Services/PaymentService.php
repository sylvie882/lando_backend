<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class PaymentService
{
    /**
     * Process M-Pesa payment
     */
    public function processMpesaPayment($order, $paymentDetails)
    {
        try {
            $mpesaService = app(MpesaService::class);
            
            $phone = $paymentDetails['phone_number'] ?? null;
            if (!$phone) {
                return [
                    'success' => false,
                    'error' => 'Phone number is required'
                ];
            }

            $result = $mpesaService->stkPush(
                $phone,
                (int) ceil($order->total),
                $order->order_number,
                "Payment for order #{$order->order_number}"
            );

            if ($result['success']) {
                return [
                    'success' => true,
                    'checkout_request_id' => $result['checkout_request_id'] ?? null,
                    'message' => 'STK Push sent. Please enter your PIN.'
                ];
            }

            return [
                'success' => false,
                'error' => $result['error'] ?? 'M-Pesa payment failed'
            ];

        } catch (\Exception $e) {
            Log::error('Payment processing failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}