<?php

namespace App\Listeners;

use App\Events\TransactionCompleted;
use App\Jobs\SendTransactionNotificationJob;

/**
 * Send Transaction Notification Listener
 * 
 * Handles the TransactionCompleted event by dispatching a job
 * to send notifications via the Node.js microservice.
 */
class SendTransactionNotification
{
    /**
     * Handle the event.
     */
    public function handle(TransactionCompleted $event): void
    {
        // Dispatch job to queue for async processing
        SendTransactionNotificationJob::dispatch($event->transaction)
            ->onQueue('notifications');
    }
}
