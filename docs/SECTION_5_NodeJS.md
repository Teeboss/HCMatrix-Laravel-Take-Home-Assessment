# Section 5: Node.js Integration & Microservices

## 5.1 Integration Design

### Communication Pattern

**Chosen: Hybrid Approach**

- **HTTP/REST** for synchronous requests (status checks, immediate responses)
- **Message Queue (Redis)** for async processing (notifications, analytics)
- **WebSockets** for real-time updates

### Authentication

For service-to-service authentication:

- **API Keys**: Simple, effective for internal services
- **JWT Tokens**: For user-context propagation
- ** Mutual TLS**: For high-security requirements

### Error Handling

#### Retry Logic

- Implement exponential backoff: 5s, 15s, 30s
- Maximum 3 retry attempts
- Log each retry attempt

#### Circuit Breaker Pattern

- Open circuit after 5 consecutive failures
- Circuit timeout: 60 seconds
- Auto-reset after timeout

### Data Consistency

- **Event Sourcing**: Store transaction events for audit trail
- **Saga Pattern**: For distributed transactions across services
- **Compensating Transactions**: For rollback scenarios

---

## 5.2 Implementation

### Laravel Service (NodeJsNotificationService)

The implementation includes:

1. **HTTP Client**: Uses Laravel's HTTP client for API calls
2. **Retry Logic**: Exponential backoff with configurable delays
3. **Circuit Breaker**: Prevents cascade failures
4. **Logging**: Comprehensive logging for debugging

### Event/Listener Pattern

```
TransactionCompleted -> SendTransactionNotification -> SendTransactionNotificationJob
```

### Queue Processing

Jobs are processed asynchronously via Laravel queues:

- Queue: `notifications`
- Retry: 3 attempts with backoff
- Failed job handling: Dead letter logging

### Example Flow

1. User completes payment
2. Transaction saved to database
3. `TransactionCompleted` event dispatched
4. Listener queues notification job
5. Job sends data to Node.js service
6. Node.js handles real-time notification/email/analytics
