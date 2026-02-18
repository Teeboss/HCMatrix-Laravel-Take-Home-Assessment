<?php

namespace App\Services;

use App\Exceptions\PaymentGatewayException;
use Illuminate\Support\Facades\Log;

/**
 * Payment Gateway Service
 * 
 * Handles payment processing with the external payment provider.
 * Implements the PaymentGatewayInterface for flexibility and testability.
 * 
 * This class follows Single Responsibility Principle (SRP) - only handles payment gateway operations.
 */
class PaymentGateway implements PaymentGatewayInterface
{
    /**
     * Maximum allowed transaction amount
     */
    private const MAX_AMOUNT = 10000;

    /**
     * Minimum allowed transaction amount
     */
    private const MIN_AMOUNT = 0.01;

    /**
     * Charge a user's payment method.
     *
     * @param string $email
     * @param float $amount
     * @return array{
     *     status: string,
     *     message?: string,
     *     transaction_id?: string,
     *     amount?: float,
     *     timestamp?: int
     * }
     * @throws PaymentGatewayException
     */
    public function charge(string $email, float $amount): array
    {
        // Validate amount
        if ($amount <= 0) {
            Log::warning('Payment attempt with invalid amount', [
                'email' => $email,
                'amount' => $amount
            ]);
            return [
                'status' => 'failed',
                'message' => 'Invalid amount'
            ];
        }

        if ($amount > self::MAX_AMOUNT) {
            Log::warning('Payment attempt exceeds limit', [
                'email' => $email,
                'amount' => $amount,
                'limit' => self::MAX_AMOUNT
            ]);
            return [
                'status' => 'failed',
                'message' => 'Amount exceeds limit'
            ];
        }

        try {
            // Simulate API call delay
            usleep(100000); // 100ms

            // Simulate successful payment
            $transactionId = 'txn_' . uniqid();

            Log::info('Payment processed successfully', [
                'email' => $email,
                'amount' => $amount,
                'transaction_id' => $transactionId
            ]);

            return [
                'status' => 'success',
                'transaction_id' => $transactionId,
                'amount' => $amount,
                'timestamp' => time()
            ];
        } catch (\Exception $e) {
            Log::error('Payment gateway error', [
                'email' => $email,
                'amount' => $amount,
                'error' => $e->getMessage()
            ]);
            
            return [
                'status' => 'failed',
                'message' => 'Payment processing failed'
            ];
        }
    }

    /**
     * Refund a transaction.
     *
     * @param string $transactionId
     * @param float $amount
     * @return array{
     *     status: string,
     *     message?: string,
     *     refund_id?: string,
     *     amount?: float
     * }
     */
    public function refund(string $transactionId, float $amount): array
    {
        try {
            // Simulate refund processing
            $refundId = 'ref_' . uniqid();

            Log::info('Refund processed successfully', [
                'transaction_id' => $transactionId,
                'amount' => $amount,
                'refund_id' => $refundId
            ]);

            return [
                'status' => 'success',
                'refund_id' => $refundId,
                'amount' => $amount
            ];
        } catch (\Exception $e) {
            Log::error('Refund failed', [
                'transaction_id' => $transactionId,
                'amount' => $amount,
                'error' => $e->getMessage()
            ]);
            
            return [
                'status' => 'failed',
                'message' => 'Refund processing failed'
            ];
        }
    }

    /**
     * Verify a transaction.
     *
     * @param string $transactionId
     * @return array{
     *     status: string,
     *     message?: string,
     *     transaction_id?: string,
     *     amount?: float,
     *     timestamp?: int
     * }
     */
    public function verify(string $transactionId): array
    {
        // Simulate verification
        return [
            'status' => 'success',
            'transaction_id' => $transactionId,
            'verified_at' => time()
        ];
    }
}
