# Offshore Wind Farm REST API

A robust, database-backed REST API for monitoring and controlling an offshore wind farm. This backend acts as a middle-layer between an external third-party turbine API and a frontend application, ensuring data resilience, caching, and security.

## Tech Stack

- **Framework:** Laravel 12 (PHP 8.2+)
- **Database:** MySQL / MariaDB
- **Authentication:** Laravel Sanctum (Bearer Tokens)
- **HTTP Client:** Laravel HTTP Client (with timeout handling)
- **Testing:** Jest & Supertest (Integration tests)

## Key Features

- **Role-Based Access Control:** Three roles (`anonymous`, `operator`, `admin`) with strict endpoint protection.
- **Data Freshness & Caching:** Fetches live data from the external API. If the upstream fails, it gracefully serves data from the database (marked as `cached`), or flags missing properties as `missing`.
- **State Machine:** Validates turbine state transitions (Started → Shutdown → Maintenance → Shutdown → Started).
- **Alerts System:** Automatically triggers a `HighRPM` alert when RPM exceeds 60, with deduplication logic and operator acknowledgment.
- **Log Parser:** Fetches raw plaintext logs from the external API, parses multi-line messages, normalizes levels, and stores them efficiently with deduplication.
- **RFC 7807 Compliance:** Returns standard `application/problem+json` error responses for all API failures.

## Installation & Setup

1. **Clone the repository:**
    bash
    git clone <your-repo-url>
    cd windfarm-api

2. **Install dependencies:**
   bash
   composer install

3. **Environment Setup:**
   Copy .env.example to .env and configure your database and mock API credentials:
   env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=windfarmsec
   DB_USERNAME=root
   DB_PASSWORD=

    MOCK_API_URL=http://localhost:4000
    MOCK_API_TOKEN=SECRET_TOKEN_123

4. **Generate Application Key:**
   bash
   php artisan key:generate

5. **Run Migrations & Seeders:**
   bash
   php artisan migrate:fresh --seed

6. **Start the Server:**
   bash
   php artisan serve --port=8080
