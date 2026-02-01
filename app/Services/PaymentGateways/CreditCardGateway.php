<?php

namespace App\Services\PaymentGateways;

use App\Models\Order;

class CreditCardGateway implements PaymentGatewayInterface
{
    private string $apiKey;
    private string $apiSecret;

    public function __construct()
    {
        $this->apiKey = config('payment.credit_card.api_key', '');
        $this->apiSecret = config('payment.credit_card.api_secret', '');
    }

    /**
     * Process a payment for an order.
     */
    public function processPayment(Order $order, array $paymentData): array
    {
        // Simulate payment processing
        // In a real implementation, this would call the actual payment gateway API
        
        $success = $this->simulatePaymentProcessing($order, $paymentData);

        return [
            'success' => $success,
            'status' => $success ? 'successful' : 'failed',
            'message' => $success 
                ? 'Payment processed successfully via Credit Card' 
                : 'Payment processing failed',
            'transaction_id' => $success ? 'TXN-' . strtoupper(uniqid()) : null,
            'gateway_response' => json_encode([
                'gateway' => 'credit_card',
                'api_key' => substr($this->apiKey, 0, 4) . '...',
                'processed_at' => now()->toIso8601String(),
            ]),
        ];
    }

    /**
     * Get the gateway name.
     */
    public function getName(): string
    {
        return 'credit_card';
    }

    /**
     * Validate payment data for this gateway.
     */
    public function validatePaymentData(array $paymentData): bool
    {
        return isset($paymentData['card_number']) 
            && isset($paymentData['card_holder_name'])
            && isset($paymentData['expiry_date'])
            && isset($paymentData['cvv']);
    }

    /**
     * Simulate payment processing.
     */
    private function simulatePaymentProcessing(Order $order, array $paymentData): bool
    {
        // Simulate: 90% success rate for demo purposes
        // In production, this would be an actual API call
        return rand(1, 100) <= 90;
    }
}
