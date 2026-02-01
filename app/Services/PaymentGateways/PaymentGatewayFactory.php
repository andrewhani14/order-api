<?php

namespace App\Services\PaymentGateways;

use InvalidArgumentException;

class PaymentGatewayFactory
{
    /**
     * Create a payment gateway instance based on the method.
     *
     * @param string $paymentMethod
     * @return PaymentGatewayInterface
     * @throws InvalidArgumentException
     */
    public static function create(string $paymentMethod): PaymentGatewayInterface
    {
        return match (strtolower($paymentMethod)) {
            'credit_card' => new CreditCardGateway(),
            'paypal' => new PayPalGateway(),
            default => throw new InvalidArgumentException(
                "Payment gateway '{$paymentMethod}' is not supported. Available gateways: credit_card, paypal"
            ),
        };
    }

    /**
     * Get list of available payment gateways.
     *
     * @return array
     */
    public static function getAvailableGateways(): array
    {
        return [
            'credit_card' => 'Credit Card',
            'paypal' => 'PayPal',
        ];
    }
}
