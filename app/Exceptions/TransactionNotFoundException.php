<?php

namespace App\Exceptions;

use Exception;

/**
 * Transaction Not Found Exception
 * 
 * Thrown when a transaction cannot be found in the database.
 */
class TransactionNotFoundException extends Exception
{
    /**
     * Transaction ID that was not found
     */
    protected int $transactionId;

    /**
     * Create a new exception instance.
     */
    public function __construct(
        string $message = 'Transaction not found',
        int $transactionId = 0
    ) {
        parent::__construct($message);
        
        $this->transactionId = $transactionId;
    }

    /**
     * Get the transaction ID.
     */
    public function getTransactionId(): int
    {
        return $this->transactionId;
    }
}
