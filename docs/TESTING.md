# Запуск тестов — Notification Service

Проект использует **Pest** (на базе PHPUnit) для интеграционных и unit-тестов.

## Требования

- PHP 8.3+ (у вас может работать 8.5)
- Composer
- Расширения PHP: `pdo_sqlite`, `mbstring`, `openssl`, `json`, `tokenizer`, `xml`

Docker для тестов **не обязателен**: тесты используют SQLite in-memory и `QUEUE_CONNECTION=sync`.

## Быстрый запуск

```bash
cd notification-service
composer install
./vendor/bin/pest
```

Или через Makefile:

```bash
make pest
```

## Запуск отдельных наборов

```bash
# Только интеграционные тесты API / очередей
./vendor/bin/pest tests/Feature

# Только unit-тесты
./vendor/bin/pest tests/Unit

# Один файл
./vendor/bin/pest tests/Feature/NotificationFlowTest.php

# Один тест по имени
./vendor/bin/pest --filter="bulk notification flow"
```

## Что покрывают тесты

Файл `tests/Feature/NotificationFlowTest.php`:

| Тест | Проверка |
|------|----------|
| bulk notification flow | POST bulk → записи `pending` → job в `high-priority` → `sent` → webhook → `delivered` |
| repeated bulk request | Повтор с тем же `idempotency_key` не создаёт дубликаты |
| subscriber history | GET истории с пагинацией и очередью `low-priority` |
| provider failures | После 5 сбоев провайдера статус `dropped` |

## Конфигурация тестового окружения

Параметры заданы в `phpunit.xml`:

| Переменная | Значение | Назначение |
|------------|----------|------------|
| `APP_ENV` | `testing` | In-memory idempotency store |
| `DB_CONNECTION` | `sqlite` | БД в памяти |
| `DB_DATABASE` | `:memory:` | Без файла на диске |
| `QUEUE_CONNECTION` | `sync` | Синхронная «очередь» |
| `CACHE_STORE` | `array` | Без Redis |

Миграции выполняются автоматически (`RefreshDatabase`).

## Запуск в Docker (если установлен Docker)

```bash
make up
make test
# эквивалент:
docker compose exec app ./vendor/bin/pest
```

## Отладка

```bash
# Подробный вывод
./vendor/bin/pest -v

# Остановка на первой ошибке
./vendor/bin/pest --bail

# Покрытие (нужен Xdebug или PCOV)
./vendor/bin/pest --coverage
```

## Docker: ошибка сборки

Если `make up` падает на `composer install` в Dockerfile:

1. Убедитесь, что в образе **PHP 8.4+** и установлено расширение **sockets** (см. актуальный `Dockerfile`).
2. Пересоберите без кэша: `docker compose build --no-cache && docker compose up -d`
3. После старта: `docker compose exec app composer install` (том монтирует код с хоста).

## Устранение проблем

**`Class not found`** — выполните `composer dump-autoload -o`.

**Ошибки миграций** — удалите локальный `database/database.sqlite` (если есть) и перезапустите тесты; в CI используется только `:memory:`.

**Deprecation PHP 8.5** — в `bootstrap/app.php` предупреждения PDO подавляются; на результат тестов это не влияет.

## Связь с API-документацией

После прохождения тестов можно вручную проверить те же сценарии через Swagger UI — см. [README.md](../README.md#документация-api).
