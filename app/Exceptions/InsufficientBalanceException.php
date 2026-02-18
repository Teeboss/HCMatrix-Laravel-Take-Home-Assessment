<?php

namespace App\Exceptions;

use Exception;

/**
 * Insufficient Balance Exception
 * 
 * Thrown when a user does not have enough balance to complete a transaction.
 */
class InsufficientBalanceException extends Exception
{
    /**
     * Available balance
     */
    protected float $availableBalance;

    /**
     * Required amount
     */
    protected float $requiredAmount;

    /**
     * Create a new exception instance.
     */
    public function __construct(
        string $message = 'Insufficient balance',
        float $availableBalance = 0,
        float $requiredAmount = 0
    ) {
        parent::__construct($message);
        
        $this->availableBalance = $availableBalance;
        $this->requiredAmount = $requiredAmount;
    }

    /**
     * Get available balance.
     */
    public function getAvailableBalance(): float
    {
        return $this->availableBalance;
    }

    /**
     * Get required amount.
     */
    public function getRequiredAmount(): float
    {
        return $this->requiredAmount;
    }
}
