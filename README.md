# Тестовое задание: проектирование оформления заказа

## Состав решения

- [schema.sql](/home/k1ra/Projects/uz/schema.sql) — структура таблиц БД.
- [src/Domain/Order/Order.php](/home/k1ra/Projects/uz/src/Domain/Order/Order.php) — агрегат заказа.
- [src/Application/Checkout/CheckoutService.php](/home/k1ra/Projects/uz/src/Application/Checkout/CheckoutService.php) — базовая логика оформления заказа.
- [example.php](/home/k1ra/Projects/uz/example.php) — пример входных данных и сценария использования.

## Декомпозиция по сущностям

### 1. Заказ (`orders`)

Корневая сущность. Отвечает за:

- связь с пользователем;
- хранение контактных данных на момент заказа;
- статус заказа;
- итоговую сумму;
- связь с позициями заказа, доставкой и оплатой.

Почему так:

- телефон и e-mail хранятся прямо в заказе, а не только в `users`, потому что это снапшот контактных данных на момент покупки;
- итоговая сумма фиксируется в заказе, чтобы последующие изменения в каталоге товаров не меняли уже оформленный заказ.

### 2. Позиции заказа (`order_items`)

Отвечают за:

- состав заказа;
- количество;
- цену товара на момент покупки;
- сумму по строке.

Почему так:

- заказ не должен зависеть от текущих цен и текущего состояния каталога;
- каждая строка хранит `product_id` и снапшот названия/цены.

### 3. Доставка (`order_deliveries`)

Выделена в отдельную сущность. Отвечает за:

- тип доставки;
- специфичные для типа поля.

Поддерживаемые типы:

- `pickup` — требуется `pickup_point_id`;
- `address` — требуются `city`, `street`, `house`, опционально `apartment`.

Почему отдельная таблица:

- это отдельная зона ответственности;
- в будущем сюда удобно добавлять стоимость доставки, интервалы доставки, комментарий курьеру, трекинг, внешние идентификаторы служб.

### 4. Оплата (`order_payments`)

Выделена в отдельную сущность. Отвечает за:

- способ оплаты;
- статус оплаты;
- специфичные для способа поля.

Поддерживаемые способы:

- `card`;
- `credit` — требует `credit_provider` и `credit_term_months`.

Почему отдельная таблица:

- логика оплаты обычно развивается отдельно;
- в будущем сюда удобно добавить `payment_id` провайдера, `transaction_id`, webhook-статусы, ссылку на платёжную сессию.

### 5. Пользователь (`users`)

Справочная сущность. В задаче достаточно связи с заказом по `user_id`.

### 6. Товар (`products`)

Справочная сущность каталога. В заказе используется только как ссылка-источник; основные данные для расчёта фиксируются в `order_items`.

## Связи между таблицами

- `users 1:N orders`
- `orders 1:N order_items`
- `products 1:N order_items`
- `orders 1:1 order_deliveries`
- `orders 1:1 order_payments`

## Зоны ответственности

### Domain

- `Order` — агрегат заказа;
- `OrderItem` — позиция заказа;
- `Delivery` + типы доставки — правила валидации данных доставки;
- `Payment` + типы оплаты — правила валидации данных оплаты.

### Application

- `CheckoutRequest` — входной DTO сценария оформления;
- `CheckoutService` — orchestration: валидация, расчёт, сборка агрегата, вызов репозиториев.

### Infrastructure

- `OrderRepositoryInterface` — сохранение заказа;
- SQL-схема — хранение сущностей.

## Базовая логика оформления заказа

### Какие данные приходят

На вход сценария оформления должны прийти:

- `userId`
- `phone`
- `email`
- `items[]`
- `delivery`
- `payment`

Пример структуры:

```php
[
    'userId' => 10,
    'phone' => '+79990000000',
    'email' => 'user@example.com',
    'items' => [
        [
            'productId' => 1001,
            'productName' => 'iPhone 15',
            'price' => 89990,
            'quantity' => 1,
        ],
    ],
    'delivery' => [
        'type' => 'pickup',
        'pickupPointId' => 55,
    ],
    'payment' => [
        'method' => 'credit',
        'creditProvider' => 'Tinkoff',
        'creditTermMonths' => 12,
    ],
]
```

### Какие проверки нужны

#### Общие

- пользователь существует;
- телефон заполнен и валиден по формату;
- e-mail заполнен и валиден;
- список товаров не пустой;
- по каждой позиции `quantity > 0`, `price >= 0`;
- нет дублей товаров, либо дубли предварительно схлопываются.

#### Доставка

- тип доставки входит в допустимый список;
- для `pickup` передан `pickupPointId`;
- для `address` переданы `city`, `street`, `house`.

#### Оплата

- способ оплаты входит в допустимый список;
- для `credit` переданы `creditProvider` и `creditTermMonths`;
- срок кредита положительный и входит в допустимый диапазон.

#### Консистентность

- итоговая сумма рассчитывается на бэкенде, а не принимается от клиента как доверенное значение;
- сохранение заказа, доставки, оплаты и позиций должно идти в одной транзакции.

### Что и в каком порядке сохраняется

1. Принять запрос и собрать `CheckoutRequest`.
2. Провалидировать общие поля.
3. Провалидировать состав заказа.
4. Провалидировать доставку по типу.
5. Провалидировать оплату по способу.
6. Рассчитать суммы позиций и итоговую сумму заказа.
7. Создать агрегат `Order`.
8. В рамках одной транзакции:
   - сохранить `orders`;
   - сохранить `order_deliveries`;
   - сохранить `order_payments`;
   - сохранить `order_items`.
9. Зафиксировать транзакцию.
10. Вернуть `order_id`.

## ER Diagram

```mermaid
erDiagram
    USERS ||--o{ ORDERS : places
    ORDERS ||--|{ ORDER_ITEMS : contains
    PRODUCTS ||--o{ ORDER_ITEMS : referenced_by
    ORDERS ||--|| ORDER_DELIVERIES : has
    ORDERS ||--|| ORDER_PAYMENTS : has

    USERS {
        bigint id PK
    }

    PRODUCTS {
        bigint id PK
        varchar name
        decimal current_price
    }

    ORDERS {
        bigint id PK
        bigint user_id FK
        varchar phone
        varchar email
        varchar status
        decimal total_amount
        timestamp created_at
        timestamp updated_at
    }

    ORDER_ITEMS {
        bigint id PK
        bigint order_id FK
        bigint product_id FK
        varchar product_name
        decimal unit_price
        int quantity
        decimal line_total
    }

    ORDER_DELIVERIES {
        bigint id PK
        bigint order_id FK
        varchar delivery_type
        bigint pickup_point_id
        varchar city
        varchar street
        varchar house
        varchar apartment
    }

    ORDER_PAYMENTS {
        bigint id PK
        bigint order_id FK
        varchar payment_method
        varchar payment_status
        varchar credit_provider
        smallint credit_term_months
    }
```

## Sequence Diagram

```mermaid
sequenceDiagram
    actor Client
    participant CheckoutService
    participant Order
    participant OrderRepository
    participant DB

    Client->>CheckoutService: checkout(request)
    CheckoutService->>CheckoutService: validate request
    CheckoutService->>Order: create aggregate
    Order-->>CheckoutService: order with items, delivery, payment
    CheckoutService->>OrderRepository: save(order)
    OrderRepository->>DB: begin transaction
    OrderRepository->>DB: insert orders
    OrderRepository->>DB: insert order_deliveries
    OrderRepository->>DB: insert order_payments
    OrderRepository->>DB: insert order_items
    OrderRepository->>DB: commit
    OrderRepository-->>CheckoutService: orderId
    CheckoutService-->>Client: orderId
```

## Почему решение готово к расширению

- новые типы доставки можно добавить без изменения структуры `orders`;
- новые способы оплаты можно добавить без изменения структуры `orders`;
- логика валидации инкапсулирована в доменных объектах;
- платёжную и доставочную интеграцию можно вынести в отдельные сервисы;
- при необходимости `order_payments` легко расширяется до модели с несколькими попытками оплаты.
