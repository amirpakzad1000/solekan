
---

# 🚀 Laravel Eventing
### Enterprise‑Grade DDD + EDA Event Infrastructure for Laravel

A complete **Eventing Infrastructure Layer** for Laravel applications following **Domain‑Driven Design**, **Event‑Driven Architecture**, and the **Transactional Outbox Pattern**.

This package is engineered for teams building:

- Modular monoliths
- Distributed systems
- Microservices
- Mission‑critical business domains

Where **event correctness**, **data consistency**, and **operational reliability** matter.

---

# 📦 Features

✔ Domain Events  
✔ Event Envelope + Metadata  
✔ Event Versioning  
✔ Transactional Outbox Pattern  
✔ Read‑Optimized Outbox Repository  
✔ Idempotent Processing  
✔ Exponential Backoff  
✔ Dead Letter Queue  
✔ Reliable At‑Least‑Once Delivery  
✔ In‑process Event Bus (Sync)  
✔ Retry Scheduling (available_at)  
✔ Listener auto‑resolution  
✔ Race‑condition safe processing  
✔ Production‑grade diagnostics

---

# 📁 Directory Structure (Enterprise Layout)

```
src
│
├── Aggregate
│   └── AggregateRoot.php
│
├── Console
│   ├── OutboxEnqueueCommand.php
│   └── PublishOutboxCommand.php
│
├── Contracts
│   ├── DomainEvent.php
│   └── EventBusInterface.php
│
├── DeadLetter
│   ├── DeadLetter.php
│   └── DeadLetterRepository.php
│
├── Envelop
│   └── EventEnvelope.php
│
├── EventBus
│   ├── SyncEventBus.php
│   └── OutboxEventBus.php
│
├── Idempotency
│   ├── IdempotencyRepository.php
│   └── Models/ProcessedEvent.php
│
├── Jobs
│   └── OutboxEventJob.php
│
├── Outbox
│   ├── OutboxPublisher.php
│   ├── OutboxRecord.php
│   ├── OutboxRecordRepository.php
│   └── Contracts/OutboxRepository.php
│
├── Serialization
│   ├── EventMapper.php
│   └── EventSerializer.php
│
└── Support
    └── BaseDomainEvent.php
```

This architecture exactly matches industry‑grade eventing systems like:

- Axon Framework (Java)
- MassTransit (C#)
- Symfony Messenger (PHP)
- EventStoreDB client patterns

---

# 🧱 Database Schema

## `outbox_records`
Used for **atomic storage** of domain events.

| Column | Type | Description |
|-------|------|-------------|
| id | bigint | PK |
| event_name | string | logical event name |
| version | string | event schema version |
| payload | longtext | serialized envelope |
| occurred_at | datetime | business timestamp |
| processing_at | datetime | when reserved |
| published_at | datetime | success timestamp |
| failed_at | datetime | last failure |
| attempts | int | retry count |
| status | string | pending/processing/published/failed |
| available_at | datetime | next retry window |
| fail_reason | string | reason for last failure |
| created_at | timestamp | - |
| updated_at | timestamp | - |

## `processed_events`
Idempotency table.

| Column | Description |
|--------|-------------|
| event_id (uuid) | unique event identity |
| processed_at | timestamp |

## `dead_letters`

| Column | Description |
|--------|-------------|
| event_id | original UUID |
| event_name | logical name |
| payload | full serialized event |
| error_message | last error |
| stack_trace | full stack |
| failed_at | timestamp |

---

# 📊 **High‑Level Architecture (Enterprise)**

```
┌─────────────────────────────────────────────────────────┐
│                    Application Layer                     │
│   Aggregates • Services • Controllers • Jobs • Commands  │
└───────────────────────┬──────────────────────────────────┘
                        │ raises domain event
                        ▼
┌─────────────────────────────────────────────────────────┐
│                     Domain Event Layer                   │
│ BaseDomainEvent • EventEnvelope • EventMapper            │
└───────────────────────┬──────────────────────────────────┘
                        │ wrap + serialize
                        ▼
┌─────────────────────────────────────────────────────────┐
│                     Outbox Event Bus                     │
│    (atomic persistence inside business transactions)     │
└───────────────────────┬──────────────────────────────────┘
                        │ store
                        ▼
                outbox_records table
                        │
            async publisher (cron/queue)
                        ▼
┌─────────────────────────────────────────────────────────┐
│                    Outbox Publisher                     │
│ reserve • deserialize • idempotency • dispatch • retry  │
└───────────────────────┬──────────────────────────────────┘
                        │ dispatch
                        ▼
┌─────────────────────────────────────────────────────────┐
│                     Sync Event Bus                      │
│ resolve listeners via container • invoke safely          │
└────────────────────────────────────────────────────────┘
```

---

# 🔁 **Complete Event Lifecycle (Enterprise Diagram)**

```
1) Domain Event Created
2) Wrapped with EventEnvelope
3) Serialized via EventSerializer
4) Stored in Outbox (atomic with business data)
5) Publisher reserves pending rows
6) Deserialize envelope
7) Idempotency check
8) SyncEventBus dispatches listeners
9) Mark processed
10) Mark published
11) Fail → retry → backoff → dead‑letter
```

---

# 🧨 Retry, Backoff & Dead‑Letter Flow

```
Listener fails
   │
   ▼
Record marked failed
attempts++
available_at = now + backoff(attempts)
   │
   ▼
Publisher retries later
   │
   ├─ if attempts < MAX → retry
   │
   └─ if attempts >= MAX → dead‑letter
```

Backoff formula example:

```
backoff = base * (2 ^ attempts)
```

---

# 🧠 Why This Architecture?

Because Laravel’s default event system is:

- in‑memory only
- non‑transactional
- not retry‑safe
- not idempotent
- not durable

Whereas enterprise systems require:

| Requirement | Provided? |
|------------|------------|
| No lost events | ✔ Outbox |
| Exactly‑once processing | ✔ Idempotency |
| Retry on failure | ✔ Backoff |
| Operator visibility | ✔ Outbox + DeadLetter |
| Event versioning | ✔ EventMapper |
| Structured metadata | ✔ Envelope |
| Distributed compatibility | ✔ JSON serialization |

---

# 🕹 Usage

## Define a Domain Event

```php
class CategoryCreated extends BaseDomainEvent
{
    public function __construct(
        public string $id,
        public string $name
    ) {}

    public static function eventName(): string { return 'category.created'; }
    public static function eventVersion(): string { return '1'; }

    public function toPayload(): array
    {
        return ['id' => $this->id, 'name' => $this->name];
    }
}
```

---

## Publish a Domain Event

```php
$eventBus->publish(new CategoryCreated($id, $name));
```

---

## Run the Outbox Publisher

```
php artisan eventing:publish-outbox
```

---

# 👂 Listener Example

```php
class NotifyAdmins
{
    public function handle(CategoryCreated $event)
    {
        // ...
    }
}
```

---

# 🔒 Reliability Guarantees (SLA)

This package guarantees:

| Feature | Guarantee |
|--------|-----------|
| Data loss | Impossible under ACID transaction |
| Duplicate processing | Prevented via `processed_events` |
| Concurrent publishers | Safe via pessimistic locking |
| Event schema evolution | Supported |
| Listener consistency | Guaranteed |

---

# ⚙️ Operational Guide

## Scheduler (recommended)
Run publisher every few seconds:

```
* * * * * php artisan eventing:publish-outbox
```

Or queue it via Laravel Horizon.

---

# 📈 Monitoring & Observability

You should monitor:

- outbox_records count
- dead_letters growth
- attempts distribution
- processing latency
- error types

Grafana dashboards can be easily built on top of these tables.

---

# 🧪 Testing Strategy

### Unit Testing
- Event serialization
- Envelope metadata
- Mapper versioning

### Integration Testing
- Outbox storage
- Outbox publisher
- Listener dispatching
- Idempotency path

### End‑to‑End Testing
- Simulate retries
- Simulate dead‑letter push
- Validate outbox → listener path

---

# 🔌 Extensibility Points

You can replace or extend:

- OutboxRecordRepository
- OutboxPublisher
- EventMapper
- EventSerializer
- SyncEventBus
- IdempotencyRepository
- DeadLetterRepository

Using Laravel container bindings.

---

# 🔄 Versioning Policy

- **MAJOR** → breaking architecture changes
- **MINOR** → new features, non‑breaking
- **PATCH** → bugs & optimizations

---

# 📜 License

MIT License.

---

command line 
php artisan outbox:publish
php artisan outbox:publish --batch=100
php artisan schedule:work