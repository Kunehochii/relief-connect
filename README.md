# Relief Connect

A donation management platform built with Laravel that connects donors with NGOs and administrators to facilitate relief efforts.

## About

Relief Connect is a comprehensive donation management system that enables:

-   **User Authentication** - Secure login and registration (including Google OAuth)
-   **Donation Drive Management** - NGOs and Admins can create and manage donation campaigns
-   **Donation Submission** - Donors can pledge donations with unique reference tracking
-   **Donation Verification** - Admins can verify physical donations against pledges
-   **Automated Notifications** - Email reminders and expiry handling for pledges
-   **Analytics & Reporting** - Role-based reporting dashboards

## Tech Stack

-   **Framework**: Laravel 12.x (PHP 8.2+)
-   **Frontend**: Blade Templates, Bootstrap 5, HTML/CSS/JS
-   **Database**: PostgreSQL (hosted on Railway)
-   **ORM**: Eloquent
-   **Authentication**: Laravel built-in + Google OAuth (Socialite)

## Requirements

-   PHP 8.2 or higher
-   Composer
-   PostgreSQL 14+
-   Node.js & NPM (for frontend assets)

## Installation

1. **Clone the repository**

    ```bash
    git clone <repository-url>
    cd relief-connect
    ```

2. **Install PHP dependencies**

    ```bash
    composer install
    ```

3. **Install Node.js dependencies**

    ```bash
    npm install
    ```

4. **Configure environment**

    ```bash
    cp .env.example .env
    php artisan key:generate
    ```

5. **Configure database**

    Update `.env` with your PostgreSQL credentials:

    ```env
    DB_CONNECTION=pgsql
    DB_HOST=your-host
    DB_PORT=5432
    DB_DATABASE=your-database
    DB_USERNAME=your-username
    DB_PASSWORD=your-password
    ```

6. **Run migrations**

    ```bash
    php artisan migrate
    ```

7. **Build frontend assets**

    ```bash
    npm run build
    ```

8. **Start the development server**
    ```bash
    php artisan serve
    ```

## Development

### Running the Development Server

```bash
php artisan serve
npm run dev  # In a separate terminal for Vite HMR
```

### Running Tests

```bash
php artisan test
```

### Code Style

```bash
./vendor/bin/pint
```

## Project Structure

```
relief-connect/
├── app/
│   ├── Http/
│   │   ├── Controllers/     # Request handlers
│   │   ├── Middleware/      # HTTP middleware
│   │   └── Requests/        # Form Request validation classes
│   ├── Models/              # Eloquent models
│   └── Services/            # Business logic services
├── config/                  # Configuration files
├── database/
│   ├── factories/           # Model factories for testing
│   ├── migrations/          # Database migrations
│   └── seeders/             # Database seeders
├── docs/                    # Project documentation
├── public/                  # Publicly accessible files
├── resources/
│   ├── css/                 # Stylesheets
│   ├── js/                  # JavaScript files
│   └── views/               # Blade templates
├── routes/
│   ├── web.php              # Web routes
│   └── api.php              # API routes (if needed)
├── storage/                 # Application storage
└── tests/                   # Test files
```

## User Roles

| Role      | Permissions                                          |
| --------- | ---------------------------------------------------- |
| **Admin** | Full system access, verify donations, global reports |
| **NGO**   | Create/manage donation drives, view own reports      |
| **Donor** | Browse drives, pledge donations, track pledges       |

## License

This project is proprietary software.
