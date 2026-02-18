<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Node.js Notification Service
 * 
 * Handles communication with the Node.js microservice for:
 * - Real-time notifications (WebSocket)
 * - Email queue processing
 * - Analytics aggregation
 * 
 * Implements retry logic with exponential backoff and circuit breaker pattern.
 */
class NodeJsNotificationService
{
    /**
     * Base URL for the Node.js notification service
     */
    private const BASE_URL = 'http://localhost:3000/api';

    /**
     * Maximum number of retry attempts
     */
    private const MAX_RETRIES = 3;

    /**
     * Initial retry delay in milliseconds
     */
    private const INITIAL_DELAY = 100;

    /**
     * Circuit breaker threshold
     */
    private const CIRCUIT_THRESHOLD = 5;

    /**
     * Circuit breaker timeout in seconds
     */
    private const CIRCUIT_TIMEOUT = 60;

    /**
     * Track consecutive failures for circuit breaker
     */
    private static int $consecutiveFailures = 0;

    /**
     * Track circuit breaker state
     */
    private static bool $circuitOpen = false;

    /**
     * Track when circuit was opened
     */
    private static ?int $circuitOpenedAt = null;

    /**
     * Send transaction notification to Node.js service.
     *
     * @param Transaction $transaction
     * @return bool
     * @throws ConnectionException
     */
    public function sendTransactionNotification(Transaction $transaction): bool
    {
        // Check if circuit breaker is open
        if ($this->isCircuitOpen()) {
            Log::warning('Circuit breaker is open, skipping notification', [
                'transaction_id' => $transaction->id
            ]);
            throw new ConnectionException('Circuit breaker is open');
        }

        $payload = $this->buildNotificationPayload($transaction);
        $retryCount = 0;
        $delay = self::INITIAL_DELAY;

        while ($retryCount < self::MAX_RETRIES) {
            try {
                $response = Http::timeout(30)
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                        'X-API-Key' => config('services.nodejs.api_key', 'default-api-key'),
                    ])
                    ->post(self::BASE_URL . '/notifications/transaction', $payload);

                if ($response->successful()) {
                    $this->recordSuccess();
                    Log::info('Transaction notification sent to Node.js service', [
                        'transaction_id' => $transaction->id
                    ]);
                    return true;
                }

                Log::warning('Node.js service returned error', [
                    'transaction_id' => $transaction->id,
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);

            } catch (\Exception $e) {
                Log::warning('Failed to send notification to Node.js service', [
                    'transaction_id' => $transaction->id,
                    'error' => $e->getMessage(),
                    'attempt' => $retryCount + 1
                ]);
            }

            $retryCount++;
            
            if ($retryCount < self::MAX_RETRIES) {
                // Exponential backoff
                usleep($delay * 1000); // Convert to microseconds
                $delay *= 2; // Double the delay for next retry
            }
        }

        $this->recordFailure();
        
        Log::error('Failed to send transaction notification after retries', [
            'transaction_id' => $transaction->id,
            'retries' => $retryCount
        ]);

        throw new ConnectionException('Failed to send notification after ' . self::MAX_RETRIES . ' attempts');
    }

    /**
     * Check health of Node.js service.
     *
     * @return bool
     */
    public function checkHealth(): bool
    {
        try {
            $response = Http::timeout(5)
                ->get(self::BASE_URL . '/health');

            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Build notification payload.
     *
     * @param Transaction $transaction
     * @return array
     */
    private function buildNotificationPayload(Transaction $transaction): array
    {
        return [
            'event' => 'transaction.completed',
            'data' => [
                'transaction_id' => $transaction->id,
                'user_id' => $transaction->user_id,
                'amount' => $transaction->amount,
                'type' => $transaction->type,
                'status' => $transaction->status,
                'created_at' => $transaction->created_at->toIso8601String(),
            ],
            'timestamp' => now()->toIso8601String(),
        ];
    }

    /**
     * Check if circuit breaker is open.
     *
     * @return bool
     */
    private function isCircuitOpen(): bool
    {
        if (!self::$circuitOpen) {
            return false;
        }

        // Check if circuit should be reset
        if (self::$circuitOpenedAt && 
            (time() - self::$circuitOpenedAt) > self::CIRCUIT_TIMEOUT) {
            $this->resetCircuit();
            return false;
        }

        return true;
    }

    /**
     * Record a successful request.
     */
    private function recordSuccess(): void
    {
        self::$consecutiveFailures = 0;
    }

    /**
     * Record a failed request.
     */
    private function recordFailure(): void
    {
        self::$consecutiveFailures++;

        if (self::$consecutiveFailures >= self::CIRCUIT_THRESHOLD) {
            self::$circuitOpen = true;
            self::$circuitOpenedAt = time();
            
            Log::warning('Circuit breaker opened due to consecutive failures', [
                'failures' => self::$consecutiveFailures
            ]);
        }
    }

    /**
     * Reset the circuit breaker.
     */
    private function resetCircuit(): void
    {
        self::$circuitOpen = false;
        self::$consecutiveFailures = 0;
        self::$circuitOpenedAt = null;
        
        Log::info('Circuit breaker reset');
    }
}
