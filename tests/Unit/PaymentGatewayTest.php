<?php

namespace Tests\Unit;

use App\Services\PaymentGateway;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Unit tests for PaymentGateway service.
 */
class PaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var PaymentGateway
     */
    protected $paymentGateway;

    /**
     * Set up the test.
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->paymentGateway = new PaymentGateway();
    }

    /**
     * Test successful payment charge.
     */
    public function test_successful_payment_charge(): void
    {
        $result = $this->paymentGateway->charge('test@example.com', 100.00);

        $this->assertEquals('success', $result['status']);
        $this->assertArrayHasKey('transaction_id', $result);
        $this->assertArrayHasKey('amount', $result);
        $this->assertEquals(100.00, $result['amount']);
    }

    /**
     * Test payment with invalid amount (zero).
     */
    public function test_payment_with_zero_amount_fails(): void
    {
        $result = $this->paymentGateway->charge('test@example.com', 0);

        $this->assertEquals('failed', $result['status']);
        $this->assertEquals('Invalid amount', $result['message']);
    }

    /**
     * Test payment with negative amount fails.
     */
    public function test_payment_with_negative_amount_fails(): void
    {
        $result = $this->paymentGateway->charge('test@example.com', -50.00);

        $this->assertEquals('failed', $result['status']);
        $this->assertEquals('Invalid amount', $result['message']);
    }

    /**
     * Test payment exceeding maximum limit fails.
     */
    public function test_payment_exceeding_limit_fails(): void
    {
        $result = $this->paymentGateway->charge('test@example.com', 15000.00);

        $this->assertEquals('failed', $result['status']);
        $this->assertEquals('Amount exceeds limit', $result['message']);
    }

    /**
     * Test successful refund.
     */
    public function test_successful_refund(): void
    {
        $result = $this->paymentGateway->refund('txn_test123', 50.00);

        $this->assertEquals('success', $result['status']);
        $this->assertArrayHasKey('refund_id', $result);
        $this->assertEquals(50.00, $result['amount']);
    }

    /**
     * Test transaction verification.
     */
    public function test_transaction_verification(): void
    {
        $result = $this->paymentGateway->verify('txn_test123');

        $this->assertEquals('success', $result['status']);
        $this->assertEquals('txn_test123', $result['transaction_id']);
        $this->assertArrayHasKey('verified_at', $result);
    }
}
