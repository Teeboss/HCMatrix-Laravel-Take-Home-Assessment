<?php

use App\Http\Controllers\Api\V1\TransactionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

/*
 * Transaction API Routes (Version 1)
 * All routes are prefixed with /api/v1
 */
Route::prefix('v1')->group(function () {
    
    /*
     * Transaction Processing Endpoints
     */
    Route::post('/transactions', [TransactionController::class, 'processPayment'])
        ->name('api.v1.transactions.process');
    
    /*
     * Transaction Retrieval Endpoints
     */
    Route::get('/transactions', [TransactionController::class, 'getTransactions'])
        ->name('api.v1.transactions.index');
    
    Route::get('/transactions/{transaction}', [TransactionController::class, 'getTransaction'])
        ->name('api.v1.transactions.show');
    
    Route::get('/transactions/{transaction}/status', [TransactionController::class, 'getTransactionStatus'])
        ->name('api.v1.transactions.status');
    
    /*
     * Transaction Actions
     */
    Route::post('/transactions/{transaction}/cancel', [TransactionController::class, 'cancelTransaction'])
        ->name('api.v1.transactions.cancel');
    
    /*
     * Modernized endpoint (Section 4.2)
     */
    Route::get('/users/{userId}/transactions-modern', [TransactionController::class, 'getUserTransactionsModern'])
        ->name('api.v1.users.transactions.modern');
});

/*
 * Health Check Endpoint (for Node.js integration)
 */
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'laravel-api',
        'timestamp' => now()->toIso8601String()
    ]);
})->name('api.health');

/*
 * Webhook Endpoint for Node.js Service
 */
Route::post('/webhooks/transaction', function (\Illuminate\Http\Request $request) {
    // Handle incoming transaction events from Node.js service
    \Illuminate\Support\Facades\Log::info('Received webhook from Node.js', $request->all());
    
    return response()->json(['received' => true]);
})->name('api.webhooks.transaction');
