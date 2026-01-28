# Naxum TSA2 - Commission & Distributor Reports

Laravel 12 application for generating commission reports and top distributors reports.

## Features

### Task 1 - Commission Report
- Lists all orders with commission calculations
- Filters by distributor, invoice number, and date range
- Commission calculation based on referred distributor count tiers:
  - 0-4 distributors: 5%
  - 5-10 distributors: 10%
  - 11-20 distributors: 15%
  - 21-29 distributors: 20%
  - 30+ distributors: 30%

### Task 2 - Top Distributors Report
- Shows top 200 distributors ranked by total sales
- Dense ranking for distributors with equal sales
- Total sales calculated from orders by referred customers and distributors

## Requirements

- PHP 8.2+
- Composer
- MySQL 8.0+
- Laravel 12

## Installation

1. Clone the repository:
```bash
git clone https://github.com/sumeetbidhan/NaxumTSA2.git
cd NaxumTSA2
```

2. Install dependencies:
```bash
composer install
```

3. Configure environment:
```bash
cp .env.example .env
php artisan key:generate
```

4. Update `.env` with your database credentials:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nxm_assessment_2023
DB_USERNAME=root
DB_PASSWORD=
```

5. Import the database:
```bash
mysql -u root nxm_assessment_2023 < nxm_assessment_2023.sql
```

6. Create sessions table:
```sql
CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(255) NOT NULL PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    payload LONGTEXT NOT NULL,
    last_activity INT NOT NULL,
    INDEX sessions_user_id_index (user_id),
    INDEX sessions_last_activity_index (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

7. Start the server:
```bash
php artisan serve
```

8. Visit:
- http://localhost:8000/commission-report
- http://localhost:8000/top-distributors

## Architecture

- **Service-Repository Pattern**: Business logic in Services, database queries in Repositories
- **Thin Controllers**: Controllers only handle HTTP requests/responses
- **Blade Templates**: Server-side rendering with Tailwind CSS

## Project Structure

```
app/
├── Http/Controllers/     # Controllers
├── Models/                # Eloquent models
├── Repositories/          # Data access layer
├── Services/              # Business logic
└── Providers/            # Service providers

resources/views/           # Blade templates
routes/web.php             # Routes
tests/                     # Unit tests
```

