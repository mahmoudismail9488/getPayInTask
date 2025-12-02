# Laravel Flash Sale API

## Overview

A high-concurrency API designed to sell limited-stock products during a flash sale. It ensures no overselling occurs using pessimistic database locking, supports short-lived holds, and handles payment processing via idempotent webhooks.

## 1. Assumptions & Invariants (Design Decisions)

-   **Source of Truth:** The `products.stock` column in the database is the absolute authority on inventory.
-   **Immediate Reservation:** Creating a "Hold" immediately decrements stock in the database. This prevents race conditions where multiple users see availability but fail to checkout later.
-   **Pessimistic Locking:** We use `lockForUpdate()` on the product row during hold creation. This forces concurrent requests to queue at the database level, preventing overselling even under burst traffic.
-   **Idempotency:** The Payment Webhook uses a unique `transaction_id` (idempotency key) to ensure that duplicate webhook events do not process the same order twice or corrupt stock levels.
-   **Expiration:** Holds are valid for a fixed duration (2 minutes). A scheduled background task releases expired holds and restores stock to the product.
-   **Caching:** Product availability is cached using the Database driver to improve read performance. The cache is explicitly invalidated (`Cache::forget`) whenever stock changes (Hold created or released) to prevent stale data.

## 2. Setup Instructions

### Prerequisites

-   PHP 8.2+
-   MySQL (InnoDB engine required for row locking)
-   Composer

### Installation

1.  **Clone the repository** (if using Git):
    ```bash
    git clone <repository-url>
    cd flash-sale
    ```
2.  **Install Dependencies:**
    ```bash
    composer install
    ```
3.  **Environment Setup:**

    -   Copy the example environment file:
        ```bash
        cp .env.example .env
        ```
    -   Update `.env` with your MySQL credentials:
        ```ini
        DB_CONNECTION=mysql
        DB_HOST=127.0.0.1
        DB_PORT=3306
        DB_DATABASE=flash_sale
        DB_USERNAME=root
        DB_PASSWORD=
        CACHE_STORE=database
        ```

4.  **Database Initialization:**
    Run migrations and seed the test product:
    ```bash
    php artisan migrate --seed --seeder=ProductSeeder
    php artisan make:cache-table
    php artisan migrate
    ```
    _This creates the schema and seeds one "Limited Edition Sneaker" with 10 items in stock._

## 3. How to Run & Test

### A. Run the Application

Start the local development server:

```bash
php artisan serve
```

The API will be available at http://127.0.0.1:8000.

### B. Automated Tests (Logic Verification)

    Run the standard PHPUnit feature tests. These verify:
    Hold creation and stock reduction.
    Expiry logic (restocking).
    Webhook idempotency.

```bash
php artisan test
```

### C. Concurrency Proof (Stress Test)

    A custom script (concurrency_test.php) is included to prove the system handles race conditions correctly.
    Ensure the server is running (php artisan serve).
    Open a new terminal window.
    Run the concurrency script:

```bash
php concurrency_test.php

```

Scenario: Sends 10 simultaneous requests to buy a product that only has 5 items in stock.

Expected Result: Exactly 5 requests succeed (201 Created), and exactly 5 fail (409 Conflict). The final database stock will be 0.

### 4. Background Processes (Hold Expiry)

The system requires a background worker to release stock from expired holds.

Manual Run (for testing):

```bash
php artisan holds:release

```

Production Setup: Add the Laravel scheduler to the server's crontab:

```bash
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

### 5. Logs & Metrics

Application Logs: Errors, stack traces, and debug information are written to: storage/logs/laravel.log

Hold Release Logs: When the holds:release command runs, it logs the number of released items to the console output (or log file if scheduled).
