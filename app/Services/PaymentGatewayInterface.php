<?php

namespace App\Services;

/**
 * Payment Gateway Interface
 * 
 * Defines the contract for payment gateway implementations.
 * This follows the Strategy Pattern for flexible payment processing.
 */
interface PaymentGatewayInterface
{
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
     */
    public function charge(string $email, float $amount): array;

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
    public function refund(string $transactionId, float $amount): array;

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
    public function verify(string $transactionId): array;
}
