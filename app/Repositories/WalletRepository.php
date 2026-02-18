<?php

namespace App\Repositories;

use App\Models\Wallet;
use Illuminate\Support\Facades\DB;

/**
 * Wallet Repository
 * 
 * Handles data access for Wallet model.
 * This follows the Repository Pattern for abstraction and testability.
 */
class WalletRepository
{
    /**
     * Create a new wallet.
     *
     * @param array $data
     * @return Wallet
     */
    public function create(array $data): Wallet
    {
        return Wallet::create($data);
    }

    /**
     * Find a wallet by user ID.
     *
     * @param int $userId
     * @return Wallet|null
     */
    public function findByUserId(int $userId): ?Wallet
    {
        return Wallet::where('user_id', $userId)->first();
    }

    /**
     * Find a wallet by ID.
     *
     * @param int $id
     * @return Wallet|null
     */
    public function findById(int $id): ?Wallet
    {
        return Wallet::find($id);
    }

    /**
     * Debit (subtract) from a wallet.
     *
     * @param Wallet $wallet
     * @param float $amount
     * @return Wallet
     */
    public function debit(Wallet $wallet, float $amount): Wallet
    {
        DB::table('wallets')
            ->where('id', $wallet->id)
            ->decrement('balance', $amount);

        return $wallet->fresh();
    }

    /**
     * Credit (add) to a wallet.
     *
     * @param Wallet $wallet
     * @param float $amount
     * @return Wallet
     */
    public function credit(Wallet $wallet, float $amount): Wallet
    {
        DB::table('wallets')
            ->where('id', $wallet->id)
            ->increment('balance', $amount);

        return $wallet->fresh();
    }

    /**
     * Update wallet balance atomically.
     *
     * @param Wallet $wallet
     * @param float $newBalance
     * @return Wallet
     */
    public function updateBalance(Wallet $wallet, float $newBalance): Wallet
    {
        $wallet->balance = $newBalance;
        $wallet->save();

        return $wallet;
    }
}
