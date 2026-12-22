# Store Billing: Order and Inventory Mini-System

A small Laravel 12 application. Several billing counters record customer orders against one shared product stock.

## 1. Requirements

- PHP 8.2 or newer, with the extensions `pdo_pgsql`, `mbstring`, `dom`, `fileinfo` (and `pdo_sqlite` for the tests)
- Composer
- PostgreSQL 13 or newer

No Node.js or build step is needed.

## 2. Setup

Create an empty database called `store_billing`, then:

```
composer install
copy .env.example .env        (Linux/Mac: cp .env.example .env)
php artisan key:generate
php artisan migrate --seed
```

Set `DB_USERNAME` and `DB_PASSWORD` in `.env` if yours are different. Then use two terminals:

```
php artisan serve             (terminal 1: http://localhost:8000)
php artisan queue:work        (terminal 2: processes confirmation emails)
```

## 3. API

| Method | URL | Purpose |
|---|---|---|
| POST | `/api/orders` | Create an order |
| GET | `/api/customers/orders?email=` | Order history, newest first, 10 per page |
| GET | `/api/products/low-stock?threshold=` | Products below the threshold |
| GET | `/api/products` | Product list for the billing screen |
| GET | `/api/customers?email=` | Customer name for auto-fill |

Create an order (send the header `Accept: application/json`):

```json
{
  "email": "thomas@example.com",
  "name": "Thomas",
  "items": [
    {"product_id": 1, "quantity": 2},
    {"product_id": 2, "quantity": 5}
  ],
  "amount_paid": 200
}
```

| Status | Meaning |
|---|---|
| 201 | Order created |
| 409 | Not enough stock. `shortages` lists each product with requested and available quantity |
| 422 | Invalid input |

## 4. Database

| Table | Notes |
|---|---|
| `products` | Unique `code`; a CHECK constraint refuses negative `stock` |
| `customers` | Unique `email` |
| `orders` | One customer, stored totals, optional amount paid |
| `order_items` | One row per product, with name, price and tax copied at the time of sale so old bills never change |
| `jobs`, `failed_jobs`, `job_batches` | Laravel queue |

## 5. Many counters, one stock

`app/Services/OrderService.php` creates the order in one database transaction:

1. Lock the product rows with `SELECT ... FOR UPDATE`, always in id order to avoid deadlocks.
2. Check the stock. If anything is short, nothing is saved.
3. Save the customer, order and items, and deduct stock.
4. After the commit, dispatch the email job.

A second counter that wants the same product waits at step 1 and then sees the updated stock.

To check this with real parallel processes on PostgreSQL:

```
php artisan store:race-test --counters=10 --stock=5
```

Expected: 5 sold, 5 refused, 0 stock left.

## 6. Confirmation email

The queued job `SendOrderConfirmation` creates a PDF bill in `storage/app/private/invoices` and writes the simulated email to `storage/logs/emails.log`. No SMTP is used.

## 7. Tests

```
php artisan test
```

The tests use an in-memory SQLite database. SQLite has no row locks, so parallel orders are checked by the race test above.

## 8. Assumptions

- Prices exclude tax. Tax is calculated per line and rounded to the nearest paisa. Line total includes tax, as in the wireframe.
- The wireframe subtotal (₹210) does not match its two visible rows (₹150 before tax), so I treated those figures as illustrative.
- "Below threshold" means strictly less than. The default is `LOW_STOCK_THRESHOLD=10` in `.env`.
- If a customer email already exists, the saved name is kept. A new email needs a name. Emails are not case-sensitive.
- The same product on two lines is combined into one line.
- `amount_paid` is optional in the API because the brief lists only customer and items. If given, it must cover the grand total.
- Change is rounded to the nearest rupee for notes and coins (₹22.80 becomes ₹23, as in the wireframe).
- Login is not in the brief, so there is none. A real system would need it, because order history and bills contain customer data.

## 9. Possible next steps

- Counter login, and storing which counter made each bill
- An idempotency key, so a network retry cannot create the same order twice
- A stock movement table for restocking and returns

## 10. AI use

This project was developed with Claude. See [AI_WORKFLOW.md](AI_WORKFLOW.md) for how it was used, and [`/prompts`](prompts) for the prompt log (a selection, translated into English).
