# Notification Service

Production-ready notification microservice built with **Laravel 11**, **PHP 8.3**, **PostgreSQL**, **Redis** (idempotency), and **RabbitMQ** (priority queues).

## Architecture

- **Clean Architecture / DDD**: Domain contracts, Application services, Infrastructure adapters.
- **Queues**: `high-priority` (OTP, transactional) and `low-priority` (marketing). Worker processes `high-priority` first.
- **Delivery**: At-least-once via Laravel `tries` + exponential `backoff`. Terminal failure → `dropped` + `failed_jobs`.
- **Idempotency**: Redis `SET NX` + PostgreSQL unique `(subscriber_id, idempotency_key)` + `idempotency_records` audit table.

### Status flow

```
pending → sent → delivered
              ↘ dropped (retry exhausted or provider webhook)
```

## Requirements

- Docker & Docker Compose
- Composer (for local development)

> **Docker:** образ на **PHP 8.4** (совместим с `composer.lock` и Symfony 8). Нужно расширение `sockets` для RabbitMQ (`php-amqplib`).

## Quick start (Docker)

```bash
cd notification-service
cp .env.example .env
composer install
php artisan key:generate

make up
docker compose exec app php artisan migrate --force
```

API: http://localhost:8080  
RabbitMQ Management: http://localhost:15672 (guest / guest)

## Документация API

| Ресурс | Ссылка |
|--------|--------|
| **Swagger UI** (интерактивно) | http://localhost:8080/swagger.html |
| **OpenAPI 3.0** (YAML) | http://localhost:8080/openapi.yaml |
| Описание эндпоинтов | [docs/API.md](docs/API.md) |
| Запуск тестов | [docs/TESTING.md](docs/TESTING.md) |

Локально (`php artisan serve`): замените хост на `http://127.0.0.1:8000`.

Спецификацию можно открыть в [Swagger Editor](https://editor.swagger.io/) — импорт файла `docs/openapi.yaml`.

## API examples

### Bulk send (202 Accepted)

```bash
curl -s -X POST http://localhost:8080/api/v1/notifications/bulk \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "channel": "sms",
    "content": "Your OTP is 482910",
    "priority": "high",
    "recipients": ["user-101", "user-102"],
    "idempotency_key": "order-55-otp-batch"
  }'
```

### Subscriber history (paginated)

```bash
curl -s "http://localhost:8080/api/v1/subscribers/user-101/notifications?per_page=15&page=1" \
  -H "Accept: application/json"
```

### Provider webhook (async delivery callback)

```bash
curl -s -X POST http://localhost:8080/api/v1/providers/webhook \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "external_id": "<external_id from sent notification>",
    "status": "delivered"
  }'
```

## Running tests

Кратко: `make pest` или `./vendor/bin/pest`.

**Полная инструкция:** [docs/TESTING.md](docs/TESTING.md)

## Local commands

| Command        | Description                    |
|----------------|--------------------------------|
| `make up`      | Build and start all services   |
| `make down`    | Stop services                  |
| `make migrate` | Run migrations in container    |
| `make pest`    | Run Pest tests locally         |

## Mock providers

`SmsMockProvider` and `EmailMockProvider` simulate external gateways. In non-testing environments they fail randomly (~10%) to exercise retry logic. Use the webhook endpoint to move `sent` → `delivered` or `dropped`.

## Project structure

```
app/
  Domain/Notification/          # Enums, contracts, exceptions
  Application/Notification/     # Use cases (bulk, idempotency, webhook)
  Infrastructure/               # Eloquent, Redis, jobs, mock providers
  Http/                         # Controllers, requests, API resources
```

## Environment variables

See [.env.example](.env.example) for PostgreSQL, Redis, and RabbitMQ settings. Default queue connection: `rabbitmq`.
