<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->token = JWTAuth::fromUser($this->user);
    }

    /**
     * Test user can process payment for confirmed order.
     */
    public function test_user_can_process_payment_for_confirmed_order(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'confirmed',
            'total' => 100.00,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->postJson('/api/payments/process', [
                'order_id' => $order->id,
                'payment_method' => 'credit_card',
                'payment_data' => [
                    'card_number' => '4111111111111111',
                    'card_holder_name' => 'John Doe',
                    'expiry_date' => '12/25',
                    'cvv' => '123',
                ],
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'payment' => [
                        'id',
                        'payment_id',
                        'order_id',
                        'status',
                        'payment_method',
                    ],
                ],
            ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'payment_method' => 'credit_card',
        ]);
    }

    /**
     * Test user cannot process payment for pending order.
     */
    public function test_user_cannot_process_payment_for_pending_order(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'pending',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->postJson('/api/payments/process', [
                'order_id' => $order->id,
                'payment_method' => 'credit_card',
                'payment_data' => [
                    'card_number' => '4111111111111111',
                    'card_holder_name' => 'John Doe',
                    'expiry_date' => '12/25',
                    'cvv' => '123',
                ],
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Payments can only be processed for orders in confirmed status',
            ]);
    }

    /**
     * Test user can view payments for an order.
     */
    public function test_user_can_view_payments_for_order(): void
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);
        Payment::factory()->count(2)->create(['order_id' => $order->id]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->getJson("/api/orders/{$order->id}/payments");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'order_id',
                    'payments',
                ],
            ]);

        $payments = $response->json('data.payments');
        $this->assertCount(2, $payments);
    }

    /**
     * Test user can view all payments.
     */
    public function test_user_can_view_all_payments(): void
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);
        Payment::factory()->count(3)->create(['order_id' => $order->id]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->getJson('/api/payments');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'data',
                ],
            ]);
    }

    /**
     * Test user can filter payments by status.
     */
    public function test_user_can_filter_payments_by_status(): void
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);
        Payment::factory()->create(['order_id' => $order->id, 'status' => 'successful']);
        Payment::factory()->create(['order_id' => $order->id, 'status' => 'failed']);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->getJson('/api/payments?status=successful');

        $response->assertStatus(200);
        $data = $response->json('data.data');
        foreach ($data as $payment) {
            $this->assertEquals('successful', $payment['status']);
        }
    }

    /**
     * Test user can get available payment gateways.
     */
    public function test_user_can_get_available_gateways(): void
    {
        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->getJson('/api/payments/gateways');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data',
            ]);

        $gateways = $response->json('data');
        $this->assertArrayHasKey('credit_card', $gateways);
        $this->assertArrayHasKey('paypal', $gateways);
    }
}
