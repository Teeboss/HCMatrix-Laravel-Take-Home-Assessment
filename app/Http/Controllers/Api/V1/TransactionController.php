<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\TransactionCompleted;
use App\Events\TransactionFailed;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProcessPaymentRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionService;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\TransactionNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Transaction Controller (API)
 * 
 * Handles all transaction-related HTTP requests.
 * Refactored version following SOLID principles.
 */
class TransactionController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected TransactionService $transactionService
    ) {
    }

    /**
     * Process a payment transaction.
     *
     * @param ProcessPaymentRequest $request
     * @return JsonResponse
     */
    public function processPayment(ProcessPaymentRequest $request): JsonResponse
    {
        try {
            $user = User::findOrFail($request->user_id);
            $amount = (float) $request->amount;

            $transaction = $this->transactionService->processPayment($user, $amount);

            return response()->json([
                'success' => true,
                'message' => 'Payment processed successfully',
                'data' => [
                    'transaction_id' => $transaction->id,
                    'status' => $transaction->status,
                    'amount' => $transaction->amount,
                ]
            ], 201);

        } catch (InsufficientBalanceException $e) {
            Log::warning('Insufficient balance error', [
                'user_id' => $request->user_id,
                'amount' => $request->amount,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Insufficient balance',
                'message' => $e->getMessage(),
                'available_balance' => $e->getAvailableBalance(),
                'required_amount' => $e->getRequiredAmount(),
            ], 400);

        } catch (\Exception $e) {
            Log::error('Payment processing failed', [
                'user_id' => $request->user_id ?? null,
                'amount' => $request->amount ?? null,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Transaction failed',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get user transactions with pagination.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getTransactions(Request $request): JsonResponse
    {
        try {
            $userId = $request->user_id;
            $perPage = $request->input('per_page', 15);

            // Validate pagination
            $perPage = min(max($perPage, 1), 100);

            $user = User::findOrFail($userId);

            $filters = [];
            
            // Apply filters if provided
            if ($request->has('status')) {
                $filters['status'] = $request->status;
            }
            if ($request->has('type')) {
                $filters['type'] = $request->type;
            }
            if ($request->has('min_amount')) {
                $filters['min_amount'] = $request->min_amount;
            }
            if ($request->has('max_amount')) {
                $filters['max_amount'] = $request->max_amount;
            }
            if ($request->has('sort_field')) {
                $filters['sort_field'] = $request->sort_field;
            }
            if ($request->has('sort_direction')) {
                $filters['sort_direction'] = $request->sort_direction;
            }

            $transactions = $this->transactionService->getUserTransactions(
                $user,
                $perPage,
                $filters
            );

            return response()->json([
                'success' => true,
                'data' => $transactions->items(),
                'meta' => [
                    'current_page' => $transactions->currentPage(),
                    'last_page' => $transactions->lastPage(),
                    'per_page' => $transactions->perPage(),
                    'total' => $transactions->total(),
                ]
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'error' => 'User not found',
            ], 404);

        } catch (\Exception $e) {
            Log::error('Failed to retrieve transactions', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to retrieve transactions',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get a specific transaction by ID.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getTransaction(Request $request): JsonResponse
    {
        try {
            $transactionId = $request->route('transaction');
            $transaction = $this->transactionService->getTransaction($transactionId);

            return response()->json([
                'success' => true,
                'data' => $transaction,
            ]);

        } catch (TransactionNotFoundException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Transaction not found',
            ], 404);

        } catch (\Exception $e) {
            Log::error('Failed to retrieve transaction', [
                'transaction_id' => $request->route('transaction'),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to retrieve transaction',
            ], 500);
        }
    }

    /**
     * Cancel a pending transaction.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function cancelTransaction(Request $request): JsonResponse
    {
        try {
            $transactionId = $request->route('transaction');
            $transaction = $this->transactionService->cancelTransaction($transactionId);

            return response()->json([
                'success' => true,
                'message' => 'Transaction cancelled successfully',
                'data' => [
                    'transaction_id' => $transaction->id,
                    'status' => $transaction->status,
                ]
            ]);

        } catch (TransactionNotFoundException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Transaction not found',
            ], 404);

        } catch (\Exception $e) {
            Log::error('Failed to cancel transaction', [
                'transaction_id' => $request->route('transaction'),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Get transaction status.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getTransactionStatus(Request $request): JsonResponse
    {
        try {
            $transactionId = $request->route('transaction');
            $transaction = $this->transactionService->getTransaction($transactionId);

            return response()->json([
                'success' => true,
                'data' => [
                    'transaction_id' => $transaction->id,
                    'status' => $transaction->status,
                    'type' => $transaction->type,
                    'amount' => $transaction->amount,
                    'created_at' => $transaction->created_at,
                    'updated_at' => $transaction->updated_at,
                ]
            ]);

        } catch (TransactionNotFoundException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Transaction not found',
            ], 404);
        }
    }

    /**
     * Modernized method for getting user transactions (Section 4.2)
     * Uses Eloquent relationships, Query scopes, Accessors/Mutators.
     *
     * @param int $userId
     * @return JsonResponse
     */
    public function getUserTransactionsModern(int $userId): JsonResponse
    {
        try {
            $user = User::with(['wallet', 'completedTransactions' => function ($query) {
                $query->orderBy('created_at', 'desc');
            }])->findOrFail($userId);

            // Use accessor for formatted amount
            $transactions = $user->completedTransactions->map(function ($transaction) use ($user) {
                return [
                    'id' => $transaction->id,
                    'formatted_amount' => $transaction->formatted_amount, // Using accessor
                    'status' => $transaction->status,
                    'type' => $transaction->type,
                    'user_email' => $user->email,
                    'created_at' => $transaction->created_at,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $transactions,
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'error' => 'User not found',
            ], 404);
        }
    }
}
