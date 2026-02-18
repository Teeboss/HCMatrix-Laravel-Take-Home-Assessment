<?php

namespace App\Services;

use App\Events\TransactionCompleted;
use App\Events\TransactionFailed;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\TransactionNotFoundException;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Repositories\TransactionRepository;
use App\Repositories\WalletRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Transaction Service
 * 
 * Handles all transaction-related business logic.
 * This class follows Single Responsibility Principle (SRP) and uses Dependency Injection.
 * 
 * @property TransactionRepository $transactionRepository
 * @property WalletRepository $walletRepository
 * @property PaymentGatewayInterface $paymentGateway
 */
class TransactionService
{
    /**
     * Create a new transaction service instance.
     *
     * @param TransactionRepository $transactionRepository
     * @param WalletRepository $walletRepository
     * @param PaymentGatewayInterface $paymentGateway
     */
    public function __construct(
        protected TransactionRepository $transactionRepository,
        protected WalletRepository $walletRepository,
        protected PaymentGatewayInterface $paymentGateway
    ) {
    }

    /**
     * Process a payment transaction.
     *
     * @param User $user
     * @param float $amount
     * @return Transaction
     * @throws InsufficientBalanceException
     */
    public function processPayment(User $user, float $amount): Transaction
    {
        Log::info('Starting payment processing', [
            'user_id' => $user->id,
            'amount' => $amount
        ]);

        // Get user's wallet
        $wallet = $this->walletRepository->findByUserId($user->id);

        if (!$wallet) {
            throw new \Exception('Wallet not found for user');
        }

        // Check balance
        if (!$wallet->hasSufficientBalance($amount)) {
            Log::warning('Insufficient balance', [
                'user_id' => $user->id,
                'required' => $amount,
                'available' => $wallet->balance
            ]);
            throw new InsufficientBalanceException(
                'Insufficient balance',
                $wallet->balance,
                $amount
            );
        }

        // Process payment through gateway
        $gatewayResult = $this->paymentGateway->charge($user->email, $amount);

        if ($gatewayResult['status'] !== 'success') {
            Log::warning('Payment gateway failed', [
                'user_id' => $user->id,
                'amount' => $amount,
                'message' => $gatewayResult['message'] ?? 'Unknown error'
            ]);

            // Create failed transaction record
            $transaction = $this->transactionRepository->create([
                'user_id' => $user->id,
                'amount' => $amount,
                'type' => Transaction::TYPE_PAYMENT,
                'status' => Transaction::STATUS_FAILED,
                'gateway_response' => $gatewayResult,
            ]);

            event(new TransactionFailed($transaction));

            return $transaction;
        }

        // Use database transaction for data consistency
        return DB::transaction(function () use ($user, $amount, $wallet, $gatewayResult) {
            // Debit wallet
            $this->walletRepository->debit($wallet, $amount);

            // Create transaction record
            $transaction = $this->transactionRepository->create([
                'user_id' => $user->id,
                'amount' => $amount,
                'type' => Transaction::TYPE_PAYMENT,
                'status' => Transaction::STATUS_COMPLETED,
                'gateway_response' => $gatewayResult,
            ]);

            Log::info('Payment processed successfully', [
                'transaction_id' => $transaction->id,
                'user_id' => $user->id,
                'amount' => $amount
            ]);

            // Dispatch event for notification (async)
            event(new TransactionCompleted($transaction));

            return $transaction;
        });
    }

    /**
     * Get user transactions with pagination.
     *
     * @param User $user
     * @param int $perPage
     * @param array $filters
     * @return \Illuminate\Pagination\LengthAwarePaginator
     */
    public function getUserTransactions(User $user, int $perPage = 15, array $filters = []): \Illuminate\Pagination\LengthAwarePaginator
    {
        return $this->transactionRepository->getByUserId($user->id, $perPage, $filters);
    }

    /**
     * Get a transaction by ID.
     *
     * @param int $transactionId
     * @return Transaction
     * @throws TransactionNotFoundException
     */
    public function getTransaction(int $transactionId): Transaction
    {
        $transaction = $this->transactionRepository->findById($transactionId);

        if (!$transaction) {
            throw new TransactionNotFoundException("Transaction not found: {$transactionId}");
        }

        return $transaction;
    }

    /**
     * Cancel a pending transaction.
     *
     * @param int $transactionId
     * @return Transaction
     * @throws TransactionNotFoundException
     */
    public function cancelTransaction(int $transactionId): Transaction
    {
        $transaction = $this->getTransaction($transactionId);

        if (!$transaction->canBeCancelled()) {
            throw new \Exception('Transaction cannot be cancelled');
        }

        return $this->transactionRepository->update($transaction, [
            'status' => Transaction::STATUS_CANCELLED
        ]);
    }

    /**
     * Refund a completed transaction.
     *
     * @param int $transactionId
     * @return Transaction
     * @throws TransactionNotFoundException
     */
    public function refundTransaction(int $transactionId): Transaction
    {
        $transaction = $this->getTransaction($transactionId);

        if (!$transaction->isCompleted()) {
            throw new \Exception('Only completed transactions can be refunded');
        }

        // Process refund through gateway
        $refundResult = $this->paymentGateway->refund(
            $transaction->gateway_response['transaction_id'] ?? '',
            $transaction->amount
        );

        if ($refundResult['status'] !== 'success') {
            throw new \Exception('Refund failed: ' . ($refundResult['message'] ?? 'Unknown error'));
        }

        // Credit back to wallet
        $wallet = $this->walletRepository->findByUserId($transaction->user_id);
        if ($wallet) {
            $this->walletRepository->credit($wallet, $transaction->amount);
        }

        // Update transaction status
        return $this->transactionRepository->update($transaction, [
            'status' => Transaction::STATUS_CANCELLED,
            'gateway_response' => array_merge($transaction->gateway_response ?? [], [
                'refund' => $refundResult
            ])
        ]);
    }
}
