# Документация API

## Swagger UI (интерактивное тестирование)

После запуска приложения откройте в браузере:

| Окружение | Swagger UI | OpenAPI (YAML) |
|-----------|------------|----------------|
| Docker (`make up`) | http://localhost:8080/swagger.html | http://localhost:8080/openapi.yaml |
| Локально (`php artisan serve`) | http://127.0.0.1:8000/swagger.html | http://127.0.0.1:8000/openapi.yaml |

В Swagger UI доступны **Try it out** — можно отправлять запросы прямо из браузера.

## Онлайн-редактор (без запуска сервиса)

1. Откройте [Swagger Editor](https://editor.swagger.io/)
2. **File → Import file** → выберите `docs/openapi.yaml` или `public/openapi.yaml`

## Postman

Импорт: **Import → Link/File** → `public/openapi.yaml`  
Базовый URL коллекции: `http://localhost:8080/api/v1` (Docker) или `http://127.0.0.1:8000/api/v1` (локально).

## Эндпоинты (кратко)

### `POST /notifications/bulk` — 202 Accepted

Массовая постановка уведомлений в очередь.

```json
{
  "channel": "sms",
  "content": "Your OTP is 482910",
  "priority": "high",
  "recipients": ["user-101", "user-102"],
  "idempotency_key": "unique-key-from-caller"
}
```

Ответ:

```json
{
  "idempotency_key": "unique-key-from-caller",
  "notification_ids": ["uuid-1", "uuid-2"],
  "notifications": [
    { "id": "uuid-1", "subscriber_id": "user-101", "status": "pending" }
  ]
}
```

### `GET /subscribers/{id}/notifications` — 200 OK

Query: `page`, `per_page` (макс. 100).

### `POST /providers/webhook` — 200 OK

Колбэк после отправки в шлюз (`status` = `sent`):

```json
{
  "external_id": "<из ответа провайдера после send>",
  "status": "delivered",
  "failure_reason": null
}
```

## Типичный сценарий ручной проверки

Пример UUID в Swagger (`550e8400-...`) **не существует в БД** — webhook с ним всегда вернёт 422.

### Полный сценарий (curl)

```bash
# 1. Массовая рассылка
curl -s -X POST http://localhost:8080/api/v1/notifications/bulk \
  -H "Content-Type: application/json" \
  -d '{
    "channel": "sms",
    "content": "Test OTP 123456",
    "priority": "high",
    "recipients": ["user-101"],
    "idempotency_key": "manual-test-'$(date +%s)'"
  }'

# 2. Подождать воркер (5–15 сек), проверить статус и external_id
curl -s "http://localhost:8080/api/v1/subscribers/user-101/notifications" | jq '.data[0] | {status, external_id}'

# Должно быть: status "sent" и непустой external_id.
# Если status "pending" — проверьте: docker compose ps worker && docker compose logs worker --tail 20

# 3. Webhook (подставьте external_id из шага 2)
curl -s -X POST http://localhost:8080/api/v1/providers/webhook \
  -H "Content-Type: application/json" \
  -d '{
    "external_id": "ВСТАВЬТЕ_EXTERNAL_ID_СЮДА",
    "status": "delivered"
  }'
```

1. **Bulk** → `pending`, job в RabbitMQ.
2. **Worker** обрабатывает job → `sent` + новый `external_id` (UUID от мок-провайдера).
3. **Webhook** только с этим `external_id` → `delivered`.
4. **GET** истории → подтверждение.

Подробнее о запуске автотестов: [TESTING.md](TESTING.md).
