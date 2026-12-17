# Offshore Wind Farm API

A database-backed REST API for monitoring and controlling an offshore wind farm. The application acts as a middleware layer between an external turbine service and a frontend application, providing data synchronization, caching, access control, and fault tolerance.

## Tech Stack

- **Backend:** Laravel 12
- **Language:** PHP 8.2+
- **Database:** MySQL / MariaDB
- **Authentication:** Laravel Sanctum
- **API:** RESTful API
- **HTTP Client:** Laravel HTTP Client

## Key Features

### Authentication & Authorization

- Token-based authentication using Laravel Sanctum.
- Role-Based Access Control (RBAC) with three roles: `anonymous`, `operator`, and `admin`.
- Protected API endpoints with role-based permissions.

### Turbine Management

- Monitoring turbine status and operational data.
- State transition validation using a predefined state machine.
- Support for turbine states: `Started`, `Shutdown`, and `Maintenance`.

### External API Integration

- Synchronization with an external turbine API.
- Configurable HTTP timeouts and error handling.
- Database fallback when the external service is unavailable.
- Data freshness tracking with `cached` and `missing` indicators.

### Alerts System

- Automatic generation of `HighRPM` alerts when turbine RPM exceeds 60.
- Alert deduplication to prevent duplicate notifications.
- Operator acknowledgment of alerts.

### Log Management

- Retrieval and parsing of external system logs.
- Multi-line log message processing.
- Log level normalization.
- Duplicate log detection and prevention.

### Error Handling

- Standardized API error responses following RFC 7807 (Problem Details for HTTP APIs).
- Consistent error handling across API endpoints.

## Installation & Setup

### 1. Clone the repository

```bash
git clone https://github.com/lThe-onlyl/offshore-wind-farm-api.git
cd offshore-wind-farm-api
```

### 2. Install dependencies

```bash
composer install
```

### 3. Configure environment

Copy the example environment file:

```bash
cp .env.example .env
```

Configure your database connection and external API credentials in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=windfarm
DB_USERNAME=root
DB_PASSWORD=

MOCK_API_URL=http://localhost:4000
MOCK_API_TOKEN=your_mock_api_token
```

### 4. Generate application key

```bash
php artisan key:generate
```

### 5. Run database migrations

```bash
php artisan migrate --seed
```

### 6. Start the development server

```bash
php artisan serve --port=8080
```

The API will be available at:

`http://127.0.0.1:8080/api`

## Project Structure

```text
app/
├── Http/
│   ├── Controllers/
│   ├── Middleware/
│   └── Requests/
├── Models/
└── Services/

database/
├── migrations/
└── seeders/

routes/
└── api.php
```

## Environment Configuration

The application uses environment variables to configure database access, application settings, and external API integration.

Refer to `.env.example` for the available configuration options.

## License

This project is available under the MIT License.
