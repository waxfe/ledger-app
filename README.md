# Ledger — Система учёта финансовых транзакций

Система двойной бухгалтерской записи (Ledger) на Laravel + MoonShine.

## Технологический стек

- PHP 8.3
- Laravel 12
- PostgreSQL
- MoonShine 4.x

## Установка и запуск

### 1. Клонировать репозиторий

```bash
git clone <url>
cd ledger
```

### 2. Установить зависимости

```bash
composer install
```

### 3. Настроить окружение

```bash
cp .env.example .env
php artisan key:generate
```

Заполнить `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=ledger-db
DB_USERNAME=postgres
DB_PASSWORD=your_password
```

### 4. Выполнить миграции и сидеры

```bash
php artisan migrate
php artisan db:seed
```

### 5. Создать пользователя админки

```bash
php artisan moonshine:user
```

### 6. Запустить сервер

```bash
php artisan serve
```

Админка доступна по адресу: `http://localhost:8000`

---

## Функциональность

- CRUD счетов (активы, пассивы, капитал, доходы, расходы)
- CRUD транзакций с проводками (двойная запись)
- Валидация: дебет = кредит, минимум 2 проводки
- Проведение транзакций (запрет изменения проведённых)
- Фильтрация транзакций по дате и счёту
- Экспорт транзакций в Excel
- Оборотно-сальдовая ведомость за период
- Автоматический расчёт остатков по счёту
- REST API с Basic Auth

---

## REST API

Базовый URL: `http://localhost:8000/api`

Аутентификация: **Basic Auth** (email и пароль пользователя MoonShine)

### Создание транзакции

**POST** `/api/transactions`

**Тело запроса:**
```json
{
    "date": "2026-04-25",
    "description": "Поступление от покупателя",
    "entries": [
        {"account_id": 1, "type": "debit", "amount": 1000},
        {"account_id": 2, "type": "credit", "amount": 1000}
    ]
}
```

**Успешный ответ (201):**
```json
{
    "message": "Транзакция создана успешно.",
    "transaction": {
        "id": 1,
        "date": "2026-04-25",
        "description": "Поступление от покупателя",
        "entries": [
            {"id": 1, "account_id": 1, "type": "debit", "amount": 1000},
            {"id": 2, "account_id": 2, "type": "credit", "amount": 1000}
        ]
    }
}
```

**Ошибка валидации (422):**
```json
{
    "message": "Сумма дебета (1000) не равна сумме кредита (500).",
    "errors": {
        "entries": ["Сумма дебета (1000) не равна сумме кредита (500)."]
    }
}
```

---

### Остатки по счёту

**GET** `/api/accounts/{id}/balance`

**Успешный ответ (200):**
```json
{
    "account": {
        "id": 1,
        "name": "Касса",
        "code": "50",
        "type": "asset"
    },
    "balance": {
        "debit": 5000.00,
        "credit": 3000.00,
        "net": 2000.00,
        "net_type": "debit"
    }
}
```

**Счёт не найден (404):**
```json
{
    "message": "Счёт не найден."
}
```

---

## Запуск тестов

```bash
php artisan test
```

или только Unit-тесты:

```bash
php artisan test tests/Unit
```