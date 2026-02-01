<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentGateways\PaymentGatewayFactory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PaymentController extends Controller
{
    /**
     * Process a payment for an order.
     */
    public function processPayment(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id',
            'payment_method' => 'required|string',
            'payment_data' => 'required|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        $order = Order::find($request->order_id);

        if (! $order->isConfirmed()) {
            return response()->json([
                'success' => false,
                'message' => 'Payments can only be processed for orders in confirmed status',
            ], 422);
        }

        try {
            $gateway = PaymentGatewayFactory::create($request->payment_method);

            if (! $gateway->validatePaymentData($request->payment_data)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid payment data for the selected payment method',
                ], 422);
            }

            DB::beginTransaction();

            $result = $gateway->processPayment($order, $request->payment_data);

            $payment = Payment::create([
                'order_id' => $order->id,
                'status' => $result['status'],
                'payment_method' => $request->payment_method,
                'amount' => $order->total,
                'gateway_response' => $result['gateway_response'] ?? null,
            ]);

            DB::commit();

            $payment->load('order');

            return response()->json([
                'success' => $result['success'],
                'message' => $result['message'],
                'data' => [
                    'payment' => $payment,
                    'transaction_id' => $result['transaction_id'] ?? null,
                ],
            ], $result['success'] ? 201 : 400);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Payment processing failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get payments for a specific order.
     */
    public function getOrderPayments(string $orderId): JsonResponse
    {
        $order = Order::find($orderId);

        if (! $order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found',
            ], 404);
        }

        $payments = Payment::where('order_id', $orderId)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'order_id' => $orderId,
                'payments' => $payments,
            ],
        ]);
    }

    /**
     * Get all payments with optional filtering.
     */
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'nullable|exists:orders,id',
            'status' => 'nullable|in:pending,successful,failed',
            'payment_method' => 'nullable|string',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
            ], 422);
        }

        $query = Payment::with('order');

        if ($request->has('order_id')) {
            $query->where('order_id', $request->order_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        $perPage = $request->get('per_page', 15);
        $payments = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $payments,
        ]);
    }

    /**
     * Get available payment gateways.
     */
    public function getAvailableGateways(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => PaymentGatewayFactory::getAvailableGateways(),
        ]);
    }
}
