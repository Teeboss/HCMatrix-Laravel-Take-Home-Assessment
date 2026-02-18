# Section 4: Legacy Modernization & Migration

## 4.1 Migration Strategy

### Version Upgrade Path

Laravel 5.5 → 10.x Migration Path:

```
5.5 → 5.6 → 5.7 → 5.8 → 6.x → 7.x → 8.x → 9.x → 10.x
```

**Note**: Laravel allows jumping major versions with proper testing, but sequential upgrades are recommended for large applications.

### Breaking Changes by Version

| Version | Key Breaking Changes                           |
| ------- | ---------------------------------------------- |
| 5.6     | PHP 7.1.3+ required, deprecated methods        |
| 5.7     | Route naming changes, auth scaffolding updates |
| 5.8     | array helper changes, Doctrine DBAL            |
| 6.x     | Laravel UI, Carbon 2.0                         |
| 7.x     | CORS, Blade components, Sanctum                |
| 8.x     | Factory classes, route caching, Jetstream      |
| 9.x     | Symfony 6, PHP 8.0+                            |
| 10.x    | PHP 8.1+, updated dependencies                 |

### Code Modernization

#### Facades → Dependency Injection

```php
// Before (Laravel 5.5)
$user = \Auth::user();
$cache = \Cache::get('key');

// After (Laravel 10)
public function __construct(private Auth $auth) {}
$user = $this->auth->user();
```

#### String Helpers

```php
// Before
str_plural($string);
starts_with($string, 'prefix');

// After
use Illuminate\Support\Str;
Str::plural($string);
Str::startsWith($string, 'prefix');
```

#### Array Helpers

```php
// Before
array_get($array, 'key');
array_only($array, ['key1', 'key2']);

// After
use Illuminate\Support\Arr;
Arr::get($array, 'key');
Arr::only($array, ['key1', 'key2']);
```

### Database Migrations

#### Zero-Downtime Migrations

1. Add new columns as nullable
2. Deploy code
3. Backfill data
4. Add constraints
5. Make columns required

#### Index Strategy

- Add indexes for frequently queried columns
- Use composite indexes for multi-column queries
- Monitor slow query log

### Deployment Strategy

#### Blue-Green Deployment

1. Deploy to new environment (green)
2. Run tests
3. Switch traffic
4. Keep old environment for rollback
5. Monitor and decommission old

#### Feature Flags

- Gradual rollout of features
- Easy rollback without deployment
- A/B testing capability

---

## 4.2 Code Modernization Example

### Before (Legacy Laravel 5.5)

```php
public function getUserTransactions($userId)
{
    $user = \App\User::find($userId);
    $transactions = \DB::table('transactions')
        ->where('user_id', $userId)
        ->where('status', 'completed')
        ->orderBy('created_at', 'desc')
        ->get();

    foreach ($transactions as $transaction) {
        $transaction->formatted_amount = number_format($transaction->amount, 2);
        $transaction->user_email = $user->email;
    }

    return $transactions;
}
```

### After (Modern Laravel 10)

```php
// Model: Transaction.php - Using scopes and accessors
public function scopeCompleted($query)
{
    return $query->where('status', self::STATUS_COMPLETED);
}

public function getFormattedAmountAttribute(): string
{
    return number_format($this->amount, 2);
}

// Controller method
public function getUserTransactionsModern(int $userId): JsonResponse
{
    $user = User::with(['wallet', 'completedTransactions' => function ($query) {
        $query->orderBy('created_at', 'desc');
    }])->findOrFail($userId);

    $transactions = $user->completedTransactions->map(function ($transaction) use ($user) {
        return [
            'id' => $transaction->id,
            'formatted_amount' => $transaction->formatted_amount,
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
}
```

### Modernization Benefits

1. **Type Hints**: Better IDE support and early error detection
2. **Eloquent Relationships**: Cleaner, more maintainable code
3. **Query Scopes**: Reusable query logic
4. **Accessors**: Format data consistently
5. **Return Types**: Clear contract for method returns
