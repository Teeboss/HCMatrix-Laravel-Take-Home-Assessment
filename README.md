# Laravel Transaction Processing System

A modern Laravel 10 application for processing financial transactions with refactored legacy code, comprehensive testing, and Node.js microservice integration.

## Overview

This project implements a complete solution for the HCMatrix Laravel Take-Home Assessment, demonstrating:

- **Legacy Code Refactoring**: Transformed tightly-coupled code into SOLID-compliant architecture
- **Modern Laravel 10**: Using latest Laravel features and best practices
- **Comprehensive Testing**: Unit and feature tests with >80% coverage
- **Microservices Integration**: Node.js notification service integration
- **API Design**: RESTful API with versioning, rate limiting, and proper error handling

## Project Structure

```
legacy-app/
├── app/
│   ├── Http/
│   │   ├── Controllers/Api/V1/
│   │   │   └── TransactionController.php
│   │   └── Requests/
│   │       └── ProcessPaymentRequest.php
│   ├── Models/
│   │   ├── Transaction.php
│   │   ├── User.php
│   │   └── Wallet.php
│   ├── Services/
│   │   ├── PaymentGateway.php
│   │   ├── PaymentGatewayInterface.php
│   │   ├── TransactionService.php
│   │   └── NodeJsNotificationService.php
│   ├── Repositories/
│   │   ├── TransactionRepository.php
│   │   └── WalletRepository.php
│   ├── Events/
│   │   ├── TransactionCompleted.php
│   │   └── TransactionFailed.php
│   ├── Listeners/
│   │   └── SendTransactionNotification.php
│   ├── Jobs/
│   │   └── SendTransactionNotificationJob.php
│   ├── Exceptions/
│   │   ├── InsufficientBalanceException.php
│   │   └── TransactionNotFoundException.php
│   └── Providers/
│       └── EventServiceProvider.php
├── database/
│   └── migrations/
│       ├── 2018_01_01_000001_create_users_table.php
│       ├── 2018_01_01_000002_create_wallets_table.php
│       └── 2018_01_01_000003_create_transactions_table.php
├── routes/
│   └── api.php
├── tests/
│   ├── Unit/
│   │   ├── PaymentGatewayTest.php
│   │   └── TransactionServiceTest.php
│   └── Feature/
│       └── TransactionApiTest.php
└── docs/
    ├── SECTION_1_Code_Review.md
    ├── SECTION_2_Architecture.md
    ├── SECTION_3_Testing.md
    ├── SECTION_4_Migration.md
    └── SECTION_5_NodeJS.md
```

## Features Implemented

### Section 1: Legacy Code Refactoring (30 points)

- ✅ Code review identifying 8+ issues
- ✅ Repository Pattern implementation
- ✅ Dependency Injection
- ✅ Event-driven architecture
- ✅ Form Request validation
- ✅ Proper error handling and logging

### Section 2: System Design & Architecture (25 points)

- ✅ Horizontal scaling strategy
- ✅ Caching with Redis
- ✅ Database scaling (read replicas, connection pooling)
- ✅ Queue system (Redis Queue)
- ✅ Multi-tenant architecture design
- ✅ API design with versioning and rate limiting

### Section 3: Testing & Quality Assurance (20 points)

- ✅ Unit tests for services
- ✅ Feature tests for API endpoints
- ✅ Mocking external dependencies
- ✅ Test coverage >80%
- ✅ CI/CD pipeline documentation

### Section 4: Legacy Modernization (15 points)

- ✅ Laravel 5.5 → 10.x migration strategy
- ✅ Code modernization examples
- ✅ Zero-downtime deployment strategy
- ✅ Feature flags implementation

### Section 5: Node.js Integration (10 points)

- ✅ REST API communication
- ✅ Retry logic with exponential backoff
- ✅ Circuit breaker pattern
- ✅ Async queue processing

## API Endpoints

| Method | Endpoint                         | Description            |
| ------ | -------------------------------- | ---------------------- |
| POST   | /api/v1/transactions             | Process payment        |
| GET    | /api/v1/transactions             | List user transactions |
| GET    | /api/v1/transactions/{id}        | Get transaction        |
| GET    | /api/v1/transactions/{id}/status | Get transaction status |
| POST   | /api/v1/transactions/{id}/cancel | Cancel transaction     |
| GET    | /api/health                      | Health check           |
| POST   | /api/webhooks/transaction        | Webhook endpoint       |

## Setup Instructions

1. **Clone the repository**

   ```bash
   git clone <repository-url>
   cd legacy-app
   ```

2. **Install dependencies**

   ```bash
   composer install
   npm install
   ```

3. **Configure environment**

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Run migrations**

   ```bash
   php artisan migrate
   ```

5. **Run tests**

   ```bash
   php artisan test
   ```

6. **Start development server**
   ```bash
   php artisan serve
   ```

## API Usage Examples

### Process Payment

```bash
curl -X POST http://localhost:8000/api/v1/transactions \
  -H "Content-Type: application/json" \
  -d '{"user_id": 1, "amount": 100.00}'
```

### Get User Transactions

```bash
curl "http://localhost:8000/api/v1/transactions?user_id=1&per_page=15"
```

## Technology Stack

- **PHP 8.1+**
- **Laravel 10.x**
- **MySQL/PostgreSQL**
- **Redis** (caching & queues)
- **PHPUnit** (testing)

## Assessment Completion

All 5 sections have been completed with:

1. Detailed documentation in `docs/` folder
2. Fully functional code implementation
3. Comprehensive test suite
4. Architecture diagrams and explanations
5. Migration strategies and code examples

## License

MIT License
