# Relief Connect - Agent Context Document

> **Purpose**: This document provides AI/LLM agents with complete context about the project structure, conventions, and practices to ensure consistent and correct code generation.

---

## PROJECT IDENTITY

```yaml
name: Relief Connect
description: A donation management platform connecting donors with NGOs
version: 1.0.0-dev
status: In Development
```

---

## TECHNOLOGY STACK

| Layer           | Technology               | Version            |
| --------------- | ------------------------ | ------------------ |
| Framework       | Laravel                  | 12.x               |
| Language        | PHP                      | 8.2+               |
| Database        | PostgreSQL               | 14+                |
| ORM             | Eloquent                 | (Laravel built-in) |
| Frontend Engine | Blade                    | (Laravel built-in) |
| CSS Framework   | Bootstrap                | 5.x                |
| Build Tool      | Vite                     | (Laravel default)  |
| Authentication  | Laravel Auth + Socialite | -                  |
| Email           | SendGrid (SMTP)          | -                  |
| Cache/Session   | Database                 | (PostgreSQL)       |

> **Note**: This project uses PostgreSQL for database, sessions, cache, and queues. No Redis or external cache services required.

---

## IMPLEMENTED FEATURES

### ✅ Authentication (Module 1) - COMPLETED

The authentication system is fully implemented with the following components:

#### Files Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   └── Auth/
│   │       ├── AuthController.php          # Login, Register, Logout
│   │       └── GoogleAuthController.php    # Google OAuth
│   ├── Middleware/
│   │   └── CheckRole.php                   # Role-based access control
│   └── Requests/
│       └── Auth/
│           ├── LoginRequest.php            # Login validation
│           └── RegisterRequest.php         # Registration validation
├── Models/
│   └── User.php                            # User model with UUID & roles
resources/views/
├── layouts/
│   └── app.blade.php                       # Base layout with nav & flash messages
└── auth/
    ├── login.blade.php                     # Login form with Google OAuth
    └── register.blade.php                  # Registration form with Google OAuth
```

#### Routes (in routes/web.php)

```php
// Guest routes
Route::get('/login', ...)->name('login');
Route::post('/login', ...);
Route::get('/register', ...)->name('register');
Route::post('/register', ...);
Route::get('/auth/google', ...)->name('auth.google');
Route::get('/auth/google/callback', ...);

// Authenticated routes
Route::post('/logout', ...)->name('logout');
```

#### Using Authentication in New Features

**Protecting routes with authentication:**

```php
Route::middleware('auth')->group(function () {
    // Routes here require login
});
```

**Protecting routes by role:**

```php
Route::middleware(['auth', 'role:admin'])->group(function () {
    // Admin only routes
});

Route::middleware(['auth', 'role:admin,ngo'])->group(function () {
    // Admin or NGO routes
});

Route::middleware(['auth', 'role:donor'])->group(function () {
    // Donor only routes
});
```

**Checking roles in controllers:**

```php
// Using the hasRole() method
if ($request->user()->hasRole('admin', 'ngo')) {
    // User is admin or NGO
}

// Using specific role methods
if ($request->user()->isAdmin()) { ... }
if ($request->user()->isNgo()) { ... }
if ($request->user()->isDonor()) { ... }
```

**Checking roles in Blade templates:**

```blade
@auth
    @if(auth()->user()->hasRole('admin'))
        {{-- Admin content --}}
    @endif

    @if(auth()->user()->hasRole('admin', 'ngo'))
        {{-- Admin or NGO content --}}
    @endif
@endauth

@guest
    {{-- Guest content --}}
@endguest
```

**Getting the authenticated user:**

```php
// In controllers
$user = $request->user();
$user = auth()->user();

// User properties
$user->id;      // UUID
$user->name;
$user->email;
$user->role;    // 'admin', 'ngo', or 'donor'
```

---

## DIRECTORY STRUCTURE

```
relief-connect/
├── app/
│   ├── Http/
│   │   ├── Controllers/          # All controllers
│   │   │   ├── Auth/             # Authentication controllers
│   │   │   └── ...               # Feature controllers
│   │   ├── Middleware/           # Custom middleware
│   │   └── Requests/             # Form Request validation classes
│   ├── Models/                   # Eloquent models
│   ├── Services/                 # Business logic services (create as needed)
│   ├── Enums/                    # PHP Enums (create as needed)
│   └── Providers/                # Service providers
├── config/                       # Configuration files
├── database/
│   ├── factories/                # Model factories for testing/seeding
│   ├── migrations/               # Database migrations
│   └── seeders/                  # Database seeders
├── docs/                         # Project documentation
│   ├── AGENT_CONTEXT.md          # This file
│   └── REQUIREMENTS.md           # Detailed requirements spec
├── public/                       # Public assets
├── resources/
│   ├── css/                      # Stylesheets
│   ├── js/                       # JavaScript
│   └── views/                    # Blade templates
│       ├── layouts/              # Layout templates
│       ├── components/           # Reusable Blade components
│       ├── auth/                 # Authentication views
│       └── ...                   # Feature-specific views
├── routes/
│   ├── web.php                   # Web routes
│   └── console.php               # Console commands
├── storage/                      # Application storage
└── tests/
    ├── Feature/                  # Feature tests
    └── Unit/                     # Unit tests
```

---

## CODING CONVENTIONS

### PHP / Laravel

```yaml
style_guide: PSR-12
type_hints: Required for all method parameters and return types
docblocks: Required for public methods
strict_types: Preferred (declare(strict_types=1))

naming:
    controllers: PascalCase + "Controller" suffix (e.g., DonationController)
    models: PascalCase singular (e.g., DonationPledge)
    migrations: snake_case with timestamp prefix
    form_requests: PascalCase + "Request" suffix (e.g., StorePledgeRequest)
    services: PascalCase + "Service" suffix (e.g., NotificationService)
    enums: PascalCase (e.g., PledgeStatus, UserRole)
```

### Database

```yaml
primary_keys: UUID (use $table->uuid('id')->primary())
foreign_keys: UUID with proper constraints
timestamps: Always include created_at, updated_at
soft_deletes: Use when data should be recoverable
table_names: snake_case plural (e.g., donation_pledges)
column_names: snake_case (e.g., reference_number)
```

### Blade Templates

```yaml
layouts: Extend from layouts.app
components: Use Blade components for reusable UI
styling: Bootstrap 5 classes
form_validation: Display errors using Bootstrap's invalid-feedback
flash_messages: Use Bootstrap alerts with session flash data
```

---

## DATA MODELS

### User

```php
// Primary user model with role-based access
Schema::create('users', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->string('name');
    $table->string('email')->unique();
    $table->timestamp('email_verified_at')->nullable();
    $table->string('password')->nullable();
    $table->enum('role', ['admin', 'ngo', 'donor'])->default('donor');
    $table->string('google_id')->nullable()->unique();
    $table->rememberToken();
    $table->timestamps();
});
```

### DonationDrive

```php
// Created by Admin or NGO users
Schema::create('donation_drives', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('created_by')->constrained('users');
    $table->string('title');
    $table->text('description')->nullable();
    $table->string('item_type');
    $table->integer('target_quantity');
    $table->integer('current_quantity')->default(0);
    $table->enum('urgency', ['low', 'medium', 'high'])->default('medium');
    $table->string('location');
    $table->enum('status', ['active', 'completed', 'cancelled'])->default('active');
    $table->timestamps();
});
```

### DonationPledge

```php
// Created by Donor users
Schema::create('donation_pledges', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('donor_id')->constrained('users');
    $table->foreignUuid('drive_id')->constrained('donation_drives');
    $table->string('reference_number')->unique(); // Format: REF-XXXXXX
    $table->string('item_type');
    $table->integer('quantity');
    $table->text('notes')->nullable();
    $table->enum('status', ['pending', 'approved', 'rejected', 'expired'])->default('pending');
    $table->timestamp('verification_deadline');
    $table->timestamp('verified_at')->nullable();
    $table->foreignUuid('verified_by')->nullable()->constrained('users');
    $table->timestamps();
});
```

### NotificationLog

```php
// Tracks all system notifications
Schema::create('notification_logs', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('recipient_user_id')->constrained('users');
    $table->enum('trigger_event', ['new_pledge', 'reminder_18h', 'expired_24h', 'verified', 'rejected']);
    $table->timestamp('sent_at');
    $table->enum('status', ['sent', 'failed'])->default('sent');
    $table->timestamps();
});
```

---

## USER ROLES & PERMISSIONS

```yaml
Admin:
    - Can create donation drives
    - Can view all donation drives
    - Can verify/reject donations
    - Can view global reports and analytics
    - Can manage users

NGO:
    - Can create donation drives
    - Can view own donation drives only
    - Can view reports for own drives only

Donor:
    - Can browse active donation drives
    - Can submit donation pledges
    - Can track own pledges
    - Can view own pledge history
```

---

## VALIDATION PATTERNS

### Using Form Requests

```php
// Always create a Form Request for POST/PUT/PATCH operations
// Location: app/Http/Requests/

// Example: app/Http/Requests/StorePledgeRequest.php
<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePledgeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === 'donor';
    }

    public function rules(): array
    {
        return [
            'drive_id' => ['required', 'uuid', 'exists:donation_drives,id'],
            'item_type' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
```

### Displaying Validation Errors in Blade

```blade
<div class="mb-3">
    <label for="quantity" class="form-label">Quantity</label>
    <input type="number"
           class="form-control @error('quantity') is-invalid @enderror"
           id="quantity"
           name="quantity"
           value="{{ old('quantity') }}">
    @error('quantity')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
```

---

## ERROR HANDLING

### Custom Error Pages

```yaml
locations:
    - resources/views/errors/404.blade.php # Not Found
    - resources/views/errors/403.blade.php # Forbidden
    - resources/views/errors/500.blade.php # Server Error

style: Bootstrap 5 with consistent branding
```

### Flash Messages Pattern

```php
// In Controller
return redirect()->route('pledges.index')
    ->with('success', 'Donation pledged successfully!');

// Or for errors
return redirect()->back()
    ->with('error', 'Invalid reference number.');
```

```blade
<!-- In Blade layout -->
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
```

---

## ROUTE ORGANIZATION

### Implemented Route Structure

```php
// routes/web.php (Current Implementation)

// Home page
Route::get('/', ...)->name('home');

// Guest routes (unauthenticated only)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);
});

// Authenticated routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // All authenticated users
    Route::get('/drives', ...)->name('drives.index');

    // Donor only
    Route::middleware('role:donor')->group(function () {
        Route::get('/pledges', ...)->name('pledges.index');
    });

    // NGO & Admin
    Route::middleware('role:admin,ngo')->group(function () {
        Route::get('/reports', ...)->name('reports.index');
    });

    // Admin only
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', ...)->name('dashboard');
        Route::get('/verification', ...)->name('verification.index');
    });
});
```

### Adding New Routes

When adding new feature routes, follow this pattern:

```php
// For features available to all authenticated users
Route::middleware('auth')->group(function () {
    Route::get('/new-feature', [NewFeatureController::class, 'index'])->name('new-feature.index');
});

// For role-specific features
Route::middleware(['auth', 'role:admin,ngo'])->group(function () {
    Route::resource('drives', DonationDriveController::class);
});
```

---

## MIDDLEWARE

### Custom Role Middleware

```php
// app/Http/Middleware/CheckRole.php
<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!$request->user() || !in_array($request->user()->role, $roles)) {
            abort(403, 'Unauthorized action.');
        }

        return $next($request);
    }
}
```

---

## REFERENCE NUMBER GENERATION

```php
// Pattern: REF-XXXXXX (6 alphanumeric characters)
// Location: Can be in a Service or Trait

use Illuminate\Support\Str;

public function generateReferenceNumber(): string
{
    do {
        $reference = 'REF-' . strtoupper(Str::random(6));
    } while (DonationPledge::where('reference_number', $reference)->exists());

    return $reference;
}
```

---

## SCHEDULED TASKS

### Pledge Expiry Jobs

```yaml
jobs:
    - name: SendPledgeReminders
      schedule: Every hour
      description: Find pledges pending >18 hours, send reminder email

    - name: ExpireStalePledges
      schedule: Every hour
      description: Find pledges pending >24 hours, mark as expired, notify donor
```

---

## TESTING CONVENTIONS

```yaml
location: tests/
types:
    - Feature: Full request lifecycle tests
    - Unit: Isolated class/method tests

naming: test_it_does_something() or testItDoesSomething()
factories: Use model factories for test data
database: Use RefreshDatabase trait for clean state
```

---

## IMPORTANT REMINDERS FOR AGENTS

1. **Always use UUIDs** for primary keys, not auto-incrementing integers
2. **Always create Form Requests** for data validation, never validate in controllers
3. **Use Enums** for status fields when possible (PHP 8.1+)
4. **Follow PSR-12** coding standards
5. **Add type hints** to all method parameters and return types
6. **Use Blade components** for reusable UI elements
7. **Flash messages** should use Bootstrap alert classes
8. **Check user permissions** before any action using middleware or policies
9. **Reference `docs/REQUIREMENTS.md`** for detailed functional specifications
10. **All timestamps** should be stored in UTC
11. **Authentication is implemented** - use `auth` middleware and `role:X` middleware for protection
12. **Extend layouts.app** for all new views to maintain consistent navigation
13. **Use SendGrid** for email (SMTP configuration in .env)
14. **Database for everything** - sessions, cache, queues all use PostgreSQL (no Redis)

---

## QUICK REFERENCE COMMANDS

```bash
# Create a controller
php artisan make:controller FeatureController

# Create a model with migration
php artisan make:model ModelName -m

# Create a Form Request
php artisan make:request StoreModelRequest

# Create middleware
php artisan make:middleware MiddlewareName

# Run migrations
php artisan migrate

# Run tests
php artisan test

# Clear caches
php artisan optimize:clear
```

---

## RELATED DOCUMENTS

-   `docs/REQUIREMENTS.md` - Detailed functional requirements and specifications
-   `README.md` - Project overview and setup instructions
-   `.env.example` - Environment configuration template
