<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\PaymentGateways\CreditCardGateway;
use App\Services\PaymentGateways\PaymentGatewayFactory;
use App\Services\PaymentGateways\PayPalGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class PaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test credit card gateway can be created.
     */
    public function test_credit_card_gateway_can_be_created(): void
    {
        $gateway = PaymentGatewayFactory::create('credit_card');

        $this->assertInstanceOf(CreditCardGateway::class, $gateway);
        $this->assertEquals('credit_card', $gateway->getName());
    }

    /**
     * Test PayPal gateway can be created.
     */
    public function test_paypal_gateway_can_be_created(): void
    {
        $gateway = PaymentGatewayFactory::create('paypal');

        $this->assertInstanceOf(PayPalGateway::class, $gateway);
        $this->assertEquals('paypal', $gateway->getName());
    }

    /**
     * Test invalid gateway throws exception.
     */
    public function test_invalid_gateway_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PaymentGatewayFactory::create('invalid_gateway');
    }

    /**
     * Test credit card gateway validates payment data.
     */
    public function test_credit_card_gateway_validates_payment_data(): void
    {
        $gateway = new CreditCardGateway();

        $validData = [
            'card_number' => '4111111111111111',
            'card_holder_name' => 'John Doe',
            'expiry_date' => '12/25',
            'cvv' => '123',
        ];

        $this->assertTrue($gateway->validatePaymentData($validData));

        $invalidData = [
            'card_number' => '4111111111111111',
        ];

        $this->assertFalse($gateway->validatePaymentData($invalidData));
    }

    /**
     * Test PayPal gateway validates payment data.
     */
    public function test_paypal_gateway_validates_payment_data(): void
    {
        $gateway = new PayPalGateway();

        $validData = [
            'paypal_email' => 'test@example.com',
        ];

        $this->assertTrue($gateway->validatePaymentData($validData));

        $invalidData = [
            'paypal_email' => 'invalid-email',
        ];

        $this->assertFalse($gateway->validatePaymentData($invalidData));
    }

    /**
     * Test credit card gateway processes payment.
     */
    public function test_credit_card_gateway_processes_payment(): void
    {
        $order = Order::factory()->create(['total' => 100.00]);
        $gateway = new CreditCardGateway();

        $result = $gateway->processPayment($order, [
            'card_number' => '4111111111111111',
            'card_holder_name' => 'John Doe',
            'expiry_date' => '12/25',
            'cvv' => '123',
        ]);

        $this->assertArrayHasKey('success', $result);
        $this->assertArrayHasKey('status', $result);
        $this->assertArrayHasKey('message', $result);
        $this->assertContains($result['status'], ['successful', 'failed']);
    }

    /**
     * Test PayPal gateway processes payment.
     */
    public function test_paypal_gateway_processes_payment(): void
    {
        $order = Order::factory()->create(['total' => 100.00]);
        $gateway = new PayPalGateway();

        $result = $gateway->processPayment($order, [
            'paypal_email' => 'test@example.com',
        ]);

        $this->assertArrayHasKey('success', $result);
        $this->assertArrayHasKey('status', $result);
        $this->assertArrayHasKey('message', $result);
        $this->assertContains($result['status'], ['successful', 'failed']);
    }

    /**
     * Test factory returns available gateways.
     */
    public function test_factory_returns_available_gateways(): void
    {
        $gateways = PaymentGatewayFactory::getAvailableGateways();

        $this->assertArrayHasKey('credit_card', $gateways);
        $this->assertArrayHasKey('paypal', $gateways);
    }
}
