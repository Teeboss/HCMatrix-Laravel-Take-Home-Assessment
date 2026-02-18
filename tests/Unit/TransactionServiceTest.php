<?php

namespace Tests\Unit;

use App\Exceptions\InsufficientBalanceException;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Repositories\TransactionRepository;
use App\Repositories\WalletRepository;
use App\Services\PaymentGatewayInterface;
use App\Services\TransactionService;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;

/**
 * Unit tests for TransactionService.
 */
class TransactionServiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var TransactionService
     */
    protected $transactionService;

    /**
     * @var Mockery\MockInterface|PaymentGatewayInterface
     */
    protected $mockPaymentGateway;

    /**
     * @var TransactionRepository
     */
    protected $transactionRepository;

    /**
     * @var WalletRepository
     */
    protected $walletRepository;

    /**
     * Set up the test.
     */
    protected function setUp(): void
    {
        parent::setUp();
        
        $this->mockPaymentGateway = Mockery::mock(PaymentGatewayInterface::class);
        $this->transactionRepository = new TransactionRepository();
        $this->walletRepository = new WalletRepository();
        
        $this->transactionService = new TransactionService(
            $this->transactionRepository,
            $this->walletRepository,
            $this->mockPaymentGateway
        );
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

        // Mock payment gateway to return success
        $this->mockPaymentGateway
            ->shouldReceive('charge')
            ->once()
            ->andReturn([
                'status' => 'success',
                'transaction_id' => 'txn_test123',
                'amount' => 100.00,
                'timestamp' => time()
            ]);

        $transaction = $this->transactionService->processPayment($user, 100.00);

        $this->assertInstanceOf(Transaction::class, $transaction);
        $this->assertEquals(Transaction::STATUS_COMPLETED, $transaction->status);
        $this->assertEquals(100.00, $transaction->amount);
    }

    /**
     * Test payment fails with insufficient balance.
     */
    public function test_payment_fails_with_insufficient_balance(): void
    {
        // Create user with low balance
        $user = User::factory()->create();
        Wallet::create([
            'user_id' => $user->id,
            'balance' => 50.00,
            'currency' => 'USD'
        ]);

        $this->expectException(InsufficientBalanceException::class);

        $this->transactionService->processPayment($user, 100.00);
    }

    /**
     * Test payment fails when gateway returns error.
     */
    public function test_payment_fails_when_gateway_returns_error(): void
    {
        // Create user with sufficient balance
        $user = User::factory()->create();
        Wallet::create([
            'user_id' => $user->id,
            'balance' => 1000.00,
            'currency' => 'USD'
        ]);

        // Mock payment gateway to return failure
        $this->mockPaymentGateway
            ->shouldReceive('charge')
            ->once()
            ->andReturn([
                'status' => 'failed',
                'message' => 'Card declined'
            ]);

        $transaction = $this->transactionService->processPayment($user, 100.00);

        $this->assertEquals(Transaction::STATUS_FAILED, $transaction->status);
    }

    /**
     * Test get user transactions with pagination.
     */
    public function test_get_user_transactions_with_pagination(): void
    {
        $user = User::factory()->create();
        
        // Create some transactions
        Transaction::factory()->count(10)->create([
            'user_id' => $user->id,
            'status' => Transaction::STATUS_COMPLETED
        ]);

        $result = $this->transactionService->getUserTransactions($user, 5);

        $this->assertEquals(5, $result->perPage());
        $this->assertEquals(10, $result->total());
    }

    /**
     * Test cancel pending transaction.
     */
    public function test_cancel_pending_transaction(): void
    {
        $user = User::factory()->create();
        
        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'status' => Transaction::STATUS_PENDING
        ]);

        $result = $this->transactionService->cancelTransaction($transaction->id);

        $this->assertEquals(Transaction::STATUS_CANCELLED, $result->status);
    }

    /**
     * Test cannot cancel completed transaction.
     */
    public function test_cannot_cancel_completed_transaction(): void
    {
        $user = User::factory()->create();
        
        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'status' => Transaction::STATUS_COMPLETED
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Transaction cannot be cancelled');

        $this->transactionService->cancelTransaction($transaction->id);
    }

    /**
     * Tear down the test.
     */
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
