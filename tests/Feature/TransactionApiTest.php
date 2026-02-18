<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature tests for Transaction API endpoints.
 */
class TransactionApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Set up the test.
     */
    protected function setUp(): void
    {
        parent::setUp();
        
        // Bind a mock payment gateway
        $this->app->bind(PaymentGateway::class, function () {
            return new class extends PaymentGateway {
                public function charge(string $email, float $amount): array
                {
                    return [
                        'status' => 'success',
                        'transaction_id' => 'txn_test123',
                        'amount' => $amount,
                        'timestamp' => time()
                    ];
                }
            };
        });
    }

    /**
     * Test successful payment processing.
     */
    public function test_successful_payment_processing(): void
    {
        // Create user with wallet
        $user = User::factory()->create();
        Wallet::create([
            'user_id' => $user->id,
            'balance' => 1000.00,
            'currency' => 'USD'
        ]);

        $response = $this->postJson('/api/v1/transactions', [
            'user_id' => $user->id,
            'amount' => 100.00
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'transaction_id',
                    'status',
                    'amount'
                ]
            ]);
    }

    /**
     * Test payment with insufficient balance.
     */
    public function test_payment_with_insufficient_balance(): void
    {
        $user = User::factory()->create();
        Wallet::create([
            'user_id' => $user->id,
            'balance' => 50.00,
            'currency' => 'USD'
        ]);

        $response = $this->postJson('/api/v1/transactions', [
            'user_id' => $user->id,
            'amount' => 100.00
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'error' => 'Insufficient balance'
            ]);
    }

    /**
     * Test payment validation errors.
     */
    public function test_payment_validation_errors(): void
    {
        $response = $this->postJson('/api/v1/transactions', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['user_id', 'amount']);
    }

    /**
     * Test get user transactions.
     */
    public function test_get_user_transactions(): void
    {
        $user = User::factory()->create();
        
        // Create transactions
        Transaction::factory()->count(5)->create([
            'user_id' => $user->id,
            'status' => 'completed'
        ]);

        $response = $this->getJson('/api/v1/transactions?user_id=' . $user->id);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data',
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total'
                ]
            ]);
    }

    /**
     * Test get transaction by ID.
     */
    public function test_get_transaction_by_id(): void
    {
        $user = User::factory()->create();
        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'status' => 'completed'
        ]);

        $response = $this->getJson('/api/v1/transactions/' . $transaction->id);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $transaction->id
                ]
            ]);
    }

    /**
     * Test cancel pending transaction.
     */
    public function test_cancel_pending_transaction(): void
    {
        $user = User::factory()->create();
        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'status' => 'pending'
        ]);

        $response = $this->postJson('/api/v1/transactions/' . $transaction->id . '/cancel');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'cancelled'
                ]
            ]);
    }

    /**
     * Test health check endpoint.
     */
    public function test_health_check(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'ok',
                'service' => 'laravel-api'
            ]);
    }

    /**
     * Test transaction status endpoint.
     */
    public function test_get_transaction_status(): void
    {
        $user = User::factory()->create();
        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'status' => 'completed'
        ]);

        $response = $this->getJson('/api/v1/transactions/' . $transaction->id . '/status');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'transaction_id',
                    'status',
                    'type',
                    'amount',
                    'created_at',
                    'updated_at'
                ]
            ]);
    }
}
