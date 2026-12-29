# Dancing — модуль аренды залов

Каркас мультитенантной SaaS-платформы. Первый модуль заменяет Bukza: компании, залы, публичная ссылка и вход по телефону.

## Стек

- PHP 8.3, Laravel 13, Inertia, Vue 3, TypeScript, Tailwind
- PostgreSQL 16, Redis 7
- Docker Compose

## Запуск

Нужны Docker и Docker Compose.

```bash
npm install
npm run build
docker compose up --build
```

Приложение: [http://localhost:8000](http://localhost:8000)

- PostgreSQL с хоста: `localhost:5433`
- Redis: `localhost:6379`

Для разработки интерфейса: `npm run dev`.

Вход: любой российский номер, код подтверждения `0000`.

Остановка:

```bash
docker compose down
```

## Полезные команды

```bash
docker compose exec app php artisan test
docker compose exec app php artisan migrate
```

Локальные тесты без Docker тоже возможны: `phpunit.xml` использует SQLite in-memory.

## Что уже работает

- OTP-вход по телефону
- Создание компании и первого зала
- Изоляция данных по `tenant_id`
- Залы и расписание по умолчанию 10:00–22:00
- Тарифы и расчёт цены на стыке окон
- Календарь: создание, перенос и отмена брони
- Публичная запись `/b/{slug}` со свободными слотами
- Кабинет клиента со своими бронями во всех компаниях
- Защита от пересечений: проверка в приложении и exclusion constraint в PostgreSQL
- События `booking.created` / `updated` / `cancelled` пишутся в outbox

## Следующий шаг

REST API, доставка webhooks и mock CRM с идемпотентностью.
