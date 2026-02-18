<?php

namespace App\Jobs;

use App\Models\Transaction;
use App\Services\NodeJsNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Send Transaction Notification Job
 * 
 * Handles async notification sending to Node.js microservice.
 * Implements retry logic with exponential backoff.
 */
class SendTransactionNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     */
    public array $backoff = [5, 15, 30]; // Exponential backoff

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Transaction $transaction
    ) {
        $this->onQueue('notifications');
    }

    /**
     * Execute the job.
     */
    public function handle(NodeJsNotificationService $notificationService): void
    {
        Log::info('Processing transaction notification', [
            'transaction_id' => $this->transaction->id,
            'attempt' => $this->attempts()
        ]);

        try {
            $notificationService->sendTransactionNotification($this->transaction);
            
            Log::info('Transaction notification sent successfully', [
                'transaction_id' => $this->transaction->id
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send transaction notification', [
                'transaction_id' => $this->transaction->id,
                'error' => $e->getMessage(),
                'attempt' => $this->attempts()
            ]);

            // Re-throw to trigger retry
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::critical('Transaction notification job failed permanently', [
            'transaction_id' => $this->transaction->id,
            'error' => $exception->getMessage()
        ]);

        // Could implement dead letter queue logic here
        // or alert monitoring systems
    }
}
