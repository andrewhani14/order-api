<?php

namespace App\Services\PaymentGateways;

use App\Models\Order;

class PayPalGateway implements PaymentGatewayInterface
{
    private string $clientId;
    private string $clientSecret;

    public function __construct()
    {
        $this->clientId = config('payment.paypal.client_id', '');
        $this->clientSecret = config('payment.paypal.client_secret', '');
    }

    /**
     * Process a payment for an order.
     */
    public function processPayment(Order $order, array $paymentData): array
    {
        // Simulate payment processing
        // In a real implementation, this would call PayPal API
        
        $success = $this->simulatePaymentProcessing($order, $paymentData);

        return [
            'success' => $success,
            'status' => $success ? 'successful' : 'failed',
            'message' => $success 
                ? 'Payment processed successfully via PayPal' 
                : 'Payment processing failed',
            'transaction_id' => $success ? 'PP-' . strtoupper(uniqid()) : null,
            'gateway_response' => json_encode([
                'gateway' => 'paypal',
                'client_id' => substr($this->clientId, 0, 4) . '...',
                'processed_at' => now()->toIso8601String(),
            ]),
        ];
    }

    /**
     * Get the gateway name.
     */
    public function getName(): string
    {
        return 'paypal';
    }

    /**
     * Validate payment data for this gateway.
     */
    public function validatePaymentData(array $paymentData): bool
    {
        return isset($paymentData['paypal_email']) 
            && filter_var($paymentData['paypal_email'], FILTER_VALIDATE_EMAIL);
    }

    /**
     * Simulate payment processing.
     */
    private function simulatePaymentProcessing(Order $order, array $paymentData): bool
    {
        // Simulate: 85% success rate for demo purposes
        // In production, this would be an actual API call
        return rand(1, 100) <= 85;
    }
}
