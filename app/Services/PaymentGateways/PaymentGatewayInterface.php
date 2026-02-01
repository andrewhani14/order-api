<?php

namespace App\Services\PaymentGateways;

use App\Models\Order;

interface PaymentGatewayInterface
{
    /**
     * Process a payment for an order.
     *
     * @param Order $order
     * @param array $paymentData
     * @return array
     */
    public function processPayment(Order $order, array $paymentData): array;

    /**
     * Get the gateway name.
     *
     * @return string
     */
    public function getName(): string;

    /**
     * Validate payment data for this gateway.
     *
     * @param array $paymentData
     * @return bool
     */
    public function validatePaymentData(array $paymentData): bool;
}
