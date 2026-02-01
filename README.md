# Order and Payment Management API

A Laravel-based RESTful API for managing orders and payments with an extensible payment gateway system using the Strategy Pattern.

## Features

- **Order Management**: Create, read, update, and delete orders with status filtering
- **Payment Processing**: Process payments through multiple payment gateways
- **JWT Authentication**: Secure API endpoints with JWT tokens
- **Extensible Payment Gateways**: Easy to add new payment gateways using Strategy Pattern
- **Business Rules**: Enforced validation (payments only for confirmed orders, prevent deletion of orders with payments)
- **Comprehensive Testing**: Unit and feature tests included
- **API Documentation**: Postman collection with detailed examples

## Requirements

- PHP >= 8.2
- Composer
- MySQL/PostgreSQL/SQLite
- Laravel 12.x

## Installation

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd order-api
   ```

2. **Install dependencies**
   ```bash
   composer install
   ```

3. **Environment setup**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Configure database**
   Edit `.env` file and set your database credentials:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=order_api
   DB_USERNAME=your_username
   DB_PASSWORD=your_password
   ```

5. **Configure JWT**
   ```bash
   php artisan jwt:secret
   ```

6. **Configure Payment Gateways (Optional)**
   Add payment gateway credentials to `.env`:
   ```env
   CREDIT_CARD_API_KEY=your_api_key
   CREDIT_CARD_API_SECRET=your_api_secret
   PAYPAL_CLIENT_ID=your_client_id
   PAYPAL_CLIENT_SECRET=your_client_secret
   ```

7. **Run migrations**
   ```bash
   php artisan migrate
   ```

8. **Start the development server**
   ```bash
   php artisan serve
   ```

The API will be available at `http://localhost:8000`

## API Endpoints

### Authentication

- `POST /api/register` - Register a new user
- `POST /api/login` - Login and get JWT token
- `GET /api/me` - Get authenticated user profile
- `POST /api/logout` - Logout and invalidate token

### Orders

- `GET /api/orders` - Get all orders (with optional status filter)
- `POST /api/orders` - Create a new order
- `GET /api/orders/{id}` - Get a specific order
- `PUT /api/orders/{id}` - Update an order
- `DELETE /api/orders/{id}` - Delete an order

**Query Parameters for GET /api/orders:**
- `status` - Filter by status: `pending`, `confirmed`, `cancelled`
- `per_page` - Items per page (default: 15)
- `page` - Page number (default: 1)

### Payments

- `POST /api/payments/process` - Process a payment for an order
- `GET /api/payments` - Get all payments (with optional filters)
- `GET /api/orders/{orderId}/payments` - Get payments for a specific order
- `GET /api/payments/gateways` - Get available payment gateways

**Query Parameters for GET /api/payments:**
- `order_id` - Filter by order ID
- `status` - Filter by status: `pending`, `successful`, `failed`
- `payment_method` - Filter by payment method
- `per_page` - Items per page (default: 15)

## API Usage Examples

### 1. Register a User

```bash
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123"
  }'
```

### 2. Login

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password123"
  }'
```

### 3. Create an Order

```bash
curl -X POST http://localhost:8000/api/orders \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "customer_name": "John Doe",
    "customer_email": "john@example.com",
    "customer_address": "123 Main St",
    "items": [
      {
        "product_name": "Product 1",
        "quantity": 2,
        "price": 10.50
      },
      {
        "product_name": "Product 2",
        "quantity": 1,
        "price": 25.00
      }
    ]
  }'
```

### 4. Process Payment (Credit Card)

```bash
curl -X POST http://localhost:8000/api/payments/process \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "order_id": 1,
    "payment_method": "credit_card",
    "payment_data": {
      "card_number": "4111111111111111",
      "card_holder_name": "John Doe",
      "expiry_date": "12/25",
      "cvv": "123"
    }
  }'
```

### 5. Process Payment (PayPal)

```bash
curl -X POST http://localhost:8000/api/payments/process \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "order_id": 1,
    "payment_method": "paypal",
    "payment_data": {
      "paypal_email": "buyer@example.com"
    }
  }'
```

## Business Rules

1. **Payments can only be processed for orders in 'confirmed' status**
   - Attempting to process payment for a pending or cancelled order will return a 422 error

2. **Orders with associated payments cannot be deleted or updated**
   - Attempting to delete or update an order that has payments will return a 422 error

3. **Order total is automatically calculated** from the sum of all items (quantity × price)

## Payment Gateway Extensibility

The system uses the **Strategy Pattern** to allow easy addition of new payment gateways. Here's how to add a new payment gateway:

### Step 1: Create the Gateway Class

Create a new class in `app/Services/PaymentGateways/` that implements `PaymentGatewayInterface`:

```php
<?php

namespace App\Services\PaymentGateways;

use App\Models\Order;

class StripeGateway implements PaymentGatewayInterface
{
    private string $apiKey;
    private string $apiSecret;

    public function __construct()
    {
        $this->apiKey = config('payment.stripe.api_key', '');
        $this->apiSecret = config('payment.stripe.api_secret', '');
    }

    public function processPayment(Order $order, array $paymentData): array
    {
        // Implement payment processing logic here
        // This is where we would call the Stripe API
        
        $success = $this->callStripeAPI($order, $paymentData);

        return [
            'success' => $success,
            'status' => $success ? 'successful' : 'failed',
            'message' => $success 
                ? 'Payment processed successfully via Stripe' 
                : 'Payment processing failed',
            'transaction_id' => $success ? 'STRIPE-' . uniqid() : null,
            'gateway_response' => json_encode([
                'gateway' => 'stripe',
                'processed_at' => now()->toIso8601String(),
            ]),
        ];
    }

    public function getName(): string
    {
        return 'stripe';
    }

    public function validatePaymentData(array $paymentData): bool
    {
        // Validate the payment data required for Stripe
        return isset($paymentData['stripe_token']) 
            && isset($paymentData['amount']);
    }

    private function callStripeAPI(Order $order, array $paymentData): bool
    {
        // Actual Stripe API call implementation
        // Return true on success, false on failure
        return true;
    }
}
```

### Step 2: Register the Gateway in Factory

Update `app/Services/PaymentGateways/PaymentGatewayFactory.php`:

```php
public static function create(string $paymentMethod): PaymentGatewayInterface
{
    return match (strtolower($paymentMethod)) {
        'credit_card' => new CreditCardGateway(),
        'paypal' => new PayPalGateway(),
        'stripe' => new StripeGateway(), // new gateway
        default => throw new InvalidArgumentException(
            "Payment gateway '{$paymentMethod}' is not supported."
        ),
    };
}

public static function getAvailableGateways(): array
{
    return [
        'credit_card' => 'Credit Card',
        'paypal' => 'PayPal',
        'stripe' => 'Stripe',
    ];
}
```

### Step 3: Add Configuration (Optional)

Add gateway configuration to `config/payment.php`:

```php
'stripe' => [
    'api_key' => env('STRIPE_API_KEY', ''),
    'api_secret' => env('STRIPE_API_SECRET', ''),
],
```

### Step 4: Update .env (Optional)

Add your gateway credentials to `.env`:

```env
STRIPE_API_KEY=your_stripe_api_key
STRIPE_API_SECRET=your_stripe_api_secret
```

## Testing

Run the test suite:

```bash
php artisan test
```

Or run specific test files:

```bash
php artisan test --filter AuthTest
php artisan test --filter OrderTest
php artisan test --filter PaymentTest
php artisan test --filter PaymentGatewayTest
```

## Postman Collection

Import the `postman_collection.json` file into Postman to get started quickly. The collection includes:

- All API endpoints
- Example requests with sample data
- Environment variables for base URL and token
- Organized by functionality (Authentication, Orders, Payments)

### Using the Postman Collection

1. Import `postman_collection.json` into Postman
2. Set the `base_url` variable to your API URL (default: `http://localhost:8000`)
3. Register/Login to get a token
4. Copy the token from the response and set it in the `token` variable
5. All subsequent requests will use the token automatically

## Code Structure

```
app/
├── Http/
│   └── Controllers/
│       ├── AuthController.php      # Authentication endpoints
│       ├── OrderController.php     # Order CRUD operations
│       └── PaymentController.php   # Payment processing
├── Models/
│   ├── User.php                    # User model with JWT
│   ├── Order.php                   # Order model
│   ├── OrderItem.php               # Order item model
│   └── Payment.php                 # Payment model
└── Services/
    └── PaymentGateways/
        ├── PaymentGatewayInterface.php  # Gateway interface
        ├── PaymentGatewayFactory.php    # Gateway factory
        ├── CreditCardGateway.php        # Credit card implementation
        └── PayPalGateway.php            # PayPal implementation

database/
├── migrations/
│   ├── create_orders_table.php
│   ├── create_order_items_table.php
│   └── create_payments_table.php
└── factories/
    ├── OrderFactory.php
    ├── OrderItemFactory.php
    └── PaymentFactory.php

tests/
└── Feature/
    ├── AuthTest.php
    ├── OrderTest.php
    ├── PaymentTest.php
    └── PaymentGatewayTest.php
```

## Design Patterns Used

1. **Strategy Pattern**: For payment gateway implementations
2. **Factory Pattern**: For creating payment gateway instances
3. **Repository Pattern**: Implicitly through Eloquent models
4. **RESTful API Design**: Following REST principles
