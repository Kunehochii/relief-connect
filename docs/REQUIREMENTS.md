# Relief Connect - Agent-Optimized Requirements Document

> **Purpose**: This document is optimized for AI/LLM agents to understand and implement the Relief Connect system. It provides structured, unambiguous specifications for each module.

---

## PROJECT CONTEXT

```yaml
project_name: Relief Connect
type: Donation Management Platform
framework: Laravel 12.x
frontend: Blade + Bootstrap 5
database: PostgreSQL
orm: Eloquent
auth: Laravel Built-in + Google OAuth (Socialite)
```

---

## USER ROLES

```yaml
roles:
    - name: Admin
      permissions:
          [create_drive, verify_donation, view_global_reports, manage_users]
      scope: global

    - name: NGO
      permissions: [create_drive, view_own_reports]
      scope: own_resources_only

    - name: Donor
      permissions: [browse_drives, submit_pledge, track_pledges]
      scope: own_pledges_only
```

---

## MODULE 1: USER AUTHENTICATION

### Data Model

```php
// User Model: app/Models/User.php
Schema::create('users', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->string('name');
    $table->string('email')->unique();
    $table->timestamp('email_verified_at')->nullable();
    $table->string('password')->nullable(); // Nullable for OAuth users
    $table->enum('role', ['admin', 'ngo', 'donor'])->default('donor');
    $table->string('google_id')->nullable()->unique();
    $table->rememberToken();
    $table->timestamps();
});
```

### Routes Required

```php
// routes/web.php
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Google OAuth
Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);
```

### Controllers Required

```yaml
AuthController:
    methods:
        - showLogin(): View - Display login form
        - login(LoginRequest): RedirectResponse - Authenticate user
        - showRegister(): View - Display registration form
        - register(RegisterRequest): RedirectResponse - Create new user
        - logout(): RedirectResponse - End session

GoogleAuthController:
    methods:
        - redirect(): RedirectResponse - Redirect to Google OAuth
        - callback(): RedirectResponse - Handle OAuth callback, create/login user
```

### Form Requests (Validation)

```php
// app/Http/Requests/LoginRequest.php
public function rules(): array
{
    return [
        'email' => ['required', 'email'],
        'password' => ['required', 'string'],
    ];
}

// app/Http/Requests/RegisterRequest.php
public function rules(): array
{
    return [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'unique:users,email'],
        'password' => ['required', 'string', 'min:8', 'confirmed'],
    ];
}
```

### Views Required

```yaml
views:
    - auth/login.blade.php
    - auth/register.blade.php
```

### Acceptance Criteria

```gherkin
Feature: User Authentication

  Scenario: User logs in with valid credentials
    Given a user exists with email "user@example.com" and password "password123"
    When the user submits login form with email "user@example.com" and password "password123"
    Then the user is redirected to dashboard
    And a session is created

  Scenario: User registers manually
    When a visitor fills registration form with valid data
    And clicks "Create Account"
    Then a new user record is created with role "donor"
    And the user is logged in automatically

  Scenario: User registers via Google OAuth
    When a visitor clicks "Sign up with Google"
    And authorizes the application
    Then a new user is created with google_id populated
    And password field is null
```

---

## MODULE 2: DONATION DRIVE MANAGEMENT

### Data Model

```php
// DonationDrive Model: app/Models/DonationDrive.php
Schema::create('donation_drives', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('created_by')->constrained('users')->onDelete('cascade');
    $table->string('title');
    $table->text('description')->nullable();
    $table->string('item_type'); // e.g., "Canned Goods", "Clothing", "Medical Supplies"
    $table->integer('target_quantity');
    $table->integer('current_quantity')->default(0);
    $table->enum('urgency', ['low', 'medium', 'high', 'critical'])->default('medium');
    $table->string('location');
    $table->enum('status', ['active', 'completed', 'cancelled'])->default('active');
    $table->timestamps();
});

// Relationships
class DonationDrive extends Model
{
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pledges(): HasMany
    {
        return $this->hasMany(DonationPledge::class, 'drive_id');
    }

    public function getProgressPercentageAttribute(): int
    {
        return $this->target_quantity > 0
            ? min(100, round(($this->current_quantity / $this->target_quantity) * 100))
            : 0;
    }
}
```

### Routes Required

```php
// routes/web.php (within auth middleware)
Route::middleware(['auth'])->group(function () {
    // Public viewing for all authenticated users
    Route::get('/drives', [DonationDriveController::class, 'index'])->name('drives.index');
    Route::get('/drives/{drive}', [DonationDriveController::class, 'show'])->name('drives.show');

    // Admin/NGO only
    Route::middleware(['role:admin,ngo'])->group(function () {
        Route::get('/drives/create', [DonationDriveController::class, 'create'])->name('drives.create');
        Route::post('/drives', [DonationDriveController::class, 'store'])->name('drives.store');
        Route::get('/drives/{drive}/edit', [DonationDriveController::class, 'edit'])->name('drives.edit');
        Route::put('/drives/{drive}', [DonationDriveController::class, 'update'])->name('drives.update');
    });
});
```

### Middleware Required

```php
// app/Http/Middleware/CheckRole.php
public function handle(Request $request, Closure $next, ...$roles): Response
{
    if (!in_array($request->user()->role, $roles)) {
        abort(403, 'Unauthorized action.');
    }
    return $next($request);
}
```

### Form Request

```php
// app/Http/Requests/StoreDriveRequest.php
public function rules(): array
{
    return [
        'title' => ['required', 'string', 'max:255'],
        'description' => ['nullable', 'string'],
        'item_type' => ['required', 'string', 'max:100'],
        'target_quantity' => ['required', 'integer', 'min:1'],
        'urgency' => ['required', 'in:low,medium,high,critical'],
        'location' => ['required', 'string', 'max:255'],
    ];
}
```

### Views Required

```yaml
views:
    - drives/index.blade.php # List all active drives
    - drives/show.blade.php # Single drive details + progress bar
    - drives/create.blade.php # Create drive form (Admin/NGO)
    - drives/edit.blade.php # Edit drive form (Admin/NGO)
```

### Acceptance Criteria

```gherkin
Feature: Donation Drive Management

  Scenario: Admin creates a donation drive
    Given the user is logged in as "Admin"
    When the user navigates to "Create New Donation Drive"
    And fills in title "Emergency Food Relief"
    And fills in item_type "Canned Goods"
    And fills in target_quantity "100"
    And selects urgency "High"
    And fills in location "Manila"
    And clicks "Create Drive"
    Then a new DonationDrive record is created
    And success message "Donation Drive Created" is displayed

  Scenario: Donor views available drives
    Given the user is logged in as "Donor"
    When the user navigates to "/drives"
    Then a list of active drives is displayed
    And each drive shows item_type, urgency, location, and progress_percentage
```

---

## MODULE 3: DONATION SUBMISSION (PLEDGING)

### Data Model

```php
// DonationPledge Model: app/Models/DonationPledge.php
Schema::create('donation_pledges', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('drive_id')->constrained('donation_drives')->onDelete('cascade');
    $table->foreignUuid('donor_id')->constrained('users')->onDelete('cascade');
    $table->string('reference_number')->unique(); // Format: REF-XXXXXX
    $table->string('item_type');
    $table->integer('quantity');
    $table->text('notes')->nullable();
    $table->enum('status', ['pending', 'approved', 'rejected', 'expired'])->default('pending');
    $table->timestamp('verified_at')->nullable();
    $table->timestamp('expires_at'); // created_at + 24 hours
    $table->timestamps();
});

// Model methods
class DonationPledge extends Model
{
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($pledge) {
            $pledge->reference_number = 'REF-' . strtoupper(Str::random(6));
            $pledge->expires_at = now()->addHours(24);
        });
    }

    public function drive(): BelongsTo
    {
        return $this->belongsTo(DonationDrive::class, 'drive_id');
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    public function isExpired(): bool
    {
        return $this->status === 'pending' && now()->gt($this->expires_at);
    }
}
```

### Routes Required

```php
Route::middleware(['auth', 'role:donor'])->group(function () {
    Route::get('/pledges', [PledgeController::class, 'index'])->name('pledges.index');
    Route::get('/drives/{drive}/pledge', [PledgeController::class, 'create'])->name('pledges.create');
    Route::post('/drives/{drive}/pledge', [PledgeController::class, 'store'])->name('pledges.store');
    Route::get('/pledges/{pledge}', [PledgeController::class, 'show'])->name('pledges.show');
});
```

### Form Request

```php
// app/Http/Requests/StorePledgeRequest.php
public function rules(): array
{
    return [
        'item_type' => ['required', 'string', 'max:100'],
        'quantity' => ['required', 'integer', 'min:1'],
        'notes' => ['nullable', 'string', 'max:500'],
    ];
}
```

### Views Required

```yaml
views:
    - pledges/index.blade.php # Donor's pledge history
    - pledges/create.blade.php # Pledge submission form
    - pledges/show.blade.php # Pledge details with reference number
```

### Acceptance Criteria

```gherkin
Feature: Donation Pledging

  Scenario: Donor submits a pledge
    Given the user is logged in as "Donor"
    And a donation drive "Emergency Food Relief" exists
    When the user navigates to the drive page
    And clicks "Pledge Donation"
    And fills in item_type "Canned Beans"
    And fills in quantity "10"
    And fills in notes "Will deliver by tomorrow"
    And clicks "Submit Pledge"
    Then a new DonationPledge is created with status "pending"
    And a unique reference_number is generated (format: REF-XXXXXX)
    And the user sees the reference_number and expires_at datetime
```

---

## MODULE 4: DONATION VERIFICATION

### Routes Required

```php
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/verification', [VerificationController::class, 'index'])->name('verification.index');
    Route::get('/verification/{pledge}', [VerificationController::class, 'show'])->name('verification.show');
    Route::post('/verification/verify', [VerificationController::class, 'verify'])->name('verification.verify');
});
```

### Controller Logic

```php
// app/Http/Controllers/Admin/VerificationController.php
public function index()
{
    $pendingPledges = DonationPledge::where('status', 'pending')
        ->where('expires_at', '>', now())
        ->with(['donor', 'drive'])
        ->orderBy('created_at', 'asc')
        ->paginate(20);

    return view('admin.verification.index', compact('pendingPledges'));
}

public function verify(VerifyPledgeRequest $request)
{
    $pledge = DonationPledge::where('reference_number', $request->reference_number)
        ->where('status', 'pending')
        ->first();

    if (!$pledge) {
        return back()->with('error', 'Invalid or inactive reference number.');
    }

    if ($pledge->isExpired()) {
        return back()->with('error', 'This pledge has expired.');
    }

    DB::transaction(function () use ($pledge) {
        $pledge->update([
            'status' => 'approved',
            'verified_at' => now(),
        ]);

        $pledge->drive->increment('current_quantity', $pledge->quantity);
    });

    // Trigger notification
    event(new PledgeVerified($pledge));

    return back()->with('success', 'Donation verified successfully.');
}
```

### Form Request

```php
// app/Http/Requests/VerifyPledgeRequest.php
public function rules(): array
{
    return [
        'reference_number' => ['required', 'string', 'regex:/^REF-[A-Z0-9]{6}$/'],
    ];
}
```

### Views Required

```yaml
views:
    - admin/verification/index.blade.php # List pending pledges
    - admin/verification/show.blade.php # Pledge details for verification
```

### Acceptance Criteria

```gherkin
Feature: Donation Verification

  Scenario: Admin approves valid pledge
    Given an Admin is logged in
    And a pending pledge exists with reference_number "REF-ABC123"
    When the Admin enters "REF-ABC123" in verification field
    And clicks "Verify"
    Then the pledge status changes to "approved"
    And pledge.verified_at is set to current timestamp
    And the donation drive current_quantity increases by pledge.quantity
    And success message "Donation verified successfully" is displayed

  Scenario: Admin enters invalid reference
    Given an Admin is logged in
    When the Admin enters "INVALID-REF" in verification field
    And clicks "Verify"
    Then error message "Invalid or inactive reference number" is displayed
    And no records are modified
```

---

## MODULE 5: AUTOMATED NOTIFICATIONS & EXPIRY

### Data Model

```php
// NotificationLog Model: app/Models/NotificationLog.php
Schema::create('notification_logs', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('recipient_user_id')->constrained('users')->onDelete('cascade');
    $table->foreignUuid('pledge_id')->nullable()->constrained('donation_pledges')->onDelete('set null');
    $table->enum('trigger_event', ['new_pledge', 'reminder_18h', 'expired_24h', 'verified', 'rejected']);
    $table->string('email_subject');
    $table->enum('status', ['sent', 'failed'])->default('sent');
    $table->text('error_message')->nullable();
    $table->timestamp('sent_at');
    $table->timestamps();
});
```

### Scheduled Commands

```php
// app/Console/Commands/SendPledgeReminders.php
// Runs every hour via scheduler
class SendPledgeReminders extends Command
{
    protected $signature = 'pledges:send-reminders';

    public function handle()
    {
        // Find pledges pending for > 18 hours but < 24 hours, not yet reminded
        $pledges = DonationPledge::where('status', 'pending')
            ->where('created_at', '<=', now()->subHours(18))
            ->where('created_at', '>', now()->subHours(24))
            ->whereDoesntHave('notifications', fn($q) => $q->where('trigger_event', 'reminder_18h'))
            ->get();

        foreach ($pledges as $pledge) {
            Mail::to($pledge->donor)->send(new PledgeReminderMail($pledge));
            NotificationLog::create([
                'recipient_user_id' => $pledge->donor_id,
                'pledge_id' => $pledge->id,
                'trigger_event' => 'reminder_18h',
                'email_subject' => 'Reminder: Your donation pledge expires soon',
                'sent_at' => now(),
            ]);
        }
    }
}

// app/Console/Commands/ExpirePledges.php
// Runs every hour via scheduler
class ExpirePledges extends Command
{
    protected $signature = 'pledges:expire';

    public function handle()
    {
        $expiredPledges = DonationPledge::where('status', 'pending')
            ->where('expires_at', '<=', now())
            ->get();

        foreach ($expiredPledges as $pledge) {
            $pledge->update(['status' => 'expired']);

            Mail::to($pledge->donor)->send(new PledgeExpiredMail($pledge));
            NotificationLog::create([
                'recipient_user_id' => $pledge->donor_id,
                'pledge_id' => $pledge->id,
                'trigger_event' => 'expired_24h',
                'email_subject' => 'Your donation pledge has expired',
                'sent_at' => now(),
            ]);
        }
    }
}
```

### Scheduler Configuration

```php
// app/Console/Kernel.php or routes/console.php (Laravel 11+)
Schedule::command('pledges:send-reminders')->hourly();
Schedule::command('pledges:expire')->hourly();
```

### Mail Classes Required

```yaml
mailables:
    - app/Mail/PledgeReminderMail.php # 18-hour reminder
    - app/Mail/PledgeExpiredMail.php # 24-hour expiry notification
    - app/Mail/PledgeVerifiedMail.php # Verification confirmation
    - app/Mail/NewPledgeMail.php # New pledge confirmation to donor
```

### Acceptance Criteria

```gherkin
Feature: Automated Notifications

  Scenario: System sends 18-hour reminder
    Given a pledge was created 18 hours ago with status "pending"
    When the hourly scheduler runs "pledges:send-reminders"
    Then an email is sent to the donor
    And a NotificationLog record is created with trigger_event "reminder_18h"

  Scenario: System expires 24-hour pledges
    Given a pledge was created 24 hours ago with status "pending"
    When the hourly scheduler runs "pledges:expire"
    Then the pledge status changes to "expired"
    And an email is sent to the donor
    And a NotificationLog record is created with trigger_event "expired_24h"
```

---

## MODULE 6: ANALYTICS & REPORTING

### Routes Required

```php
Route::middleware(['auth'])->group(function () {
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/generate', [ReportController::class, 'generate'])->name('reports.generate');
    Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
});
```

### Controller Logic

```php
// app/Http/Controllers/ReportController.php
public function index()
{
    $user = auth()->user();

    if ($user->role === 'admin') {
        // Global statistics
        $stats = [
            'total_drives' => DonationDrive::count(),
            'active_drives' => DonationDrive::where('status', 'active')->count(),
            'total_pledges' => DonationPledge::count(),
            'approved_pledges' => DonationPledge::where('status', 'approved')->count(),
            'pending_pledges' => DonationPledge::where('status', 'pending')->count(),
            'total_donors' => User::where('role', 'donor')->count(),
        ];
        $drives = DonationDrive::with('creator')->latest()->paginate(10);
    } else {
        // NGO sees only their own data
        $stats = [
            'total_drives' => DonationDrive::where('created_by', $user->id)->count(),
            'active_drives' => DonationDrive::where('created_by', $user->id)->where('status', 'active')->count(),
            'total_pledges' => DonationPledge::whereHas('drive', fn($q) => $q->where('created_by', $user->id))->count(),
            'approved_pledges' => DonationPledge::whereHas('drive', fn($q) => $q->where('created_by', $user->id))->where('status', 'approved')->count(),
        ];
        $drives = DonationDrive::where('created_by', $user->id)->latest()->paginate(10);
    }

    return view('reports.index', compact('stats', 'drives'));
}
```

### Views Required

```yaml
views:
    - reports/index.blade.php # Dashboard with statistics
    - reports/pdf.blade.php # PDF export template
```

### Acceptance Criteria

```gherkin
Feature: Analytics & Reporting

  Scenario: NGO generates report
    Given the user is logged in as "NGO"
    And the NGO has created 2 donation drives
    When the user navigates to "/reports"
    Then statistics show only data for drives created by this NGO
    And the drives list shows only this NGO's drives

  Scenario: Admin generates global report
    Given the user is logged in as "Admin"
    When the user navigates to "/reports"
    Then statistics show global data (all drives, all pledges)
    And the drives list shows all drives from all NGOs
```

---

## ERROR HANDLING

### Custom Error Pages Required

```yaml
views:
    - errors/403.blade.php # Forbidden - unauthorized access attempt
    - errors/404.blade.php # Not Found
    - errors/500.blade.php # Internal Server Error
```

### Flash Messages

```php
// In controllers, use:
return redirect()->route('drives.index')->with('success', 'Drive created successfully.');
return back()->with('error', 'Invalid reference number.');

// In Blade templates:
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif
```

---

## IMPLEMENTATION ORDER

```yaml
phase_1_foundation:
    - User model and migration
    - AuthController (login, register, logout)
    - GoogleAuthController (OAuth)
    - Auth views (login, register)
    - CheckRole middleware

phase_2_core_features:
    - DonationDrive model and migration
    - DonationDriveController
    - Drive views (index, show, create, edit)
    - DonationPledge model and migration
    - PledgeController
    - Pledge views (index, create, show)

phase_3_admin_features:
    - VerificationController
    - Verification views
    - NotificationLog model and migration

phase_4_automation:
    - Mail classes
    - Scheduled commands (reminders, expiry)
    - Event listeners

phase_5_reporting:
    - ReportController
    - Report views
    - PDF export (optional)

phase_6_polish:
    - Custom error pages
    - UI/UX improvements
    - Testing
```

---

## FILE STRUCTURE REFERENCE

```
app/
├── Console/
│   └── Commands/
│       ├── SendPledgeReminders.php
│       └── ExpirePledges.php
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── GoogleAuthController.php
│   │   ├── DonationDriveController.php
│   │   ├── PledgeController.php
│   │   ├── ReportController.php
│   │   └── Admin/
│   │       └── VerificationController.php
│   ├── Middleware/
│   │   └── CheckRole.php
│   └── Requests/
│       ├── LoginRequest.php
│       ├── RegisterRequest.php
│       ├── StoreDriveRequest.php
│       ├── StorePledgeRequest.php
│       └── VerifyPledgeRequest.php
├── Mail/
│   ├── NewPledgeMail.php
│   ├── PledgeReminderMail.php
│   ├── PledgeExpiredMail.php
│   └── PledgeVerifiedMail.php
└── Models/
    ├── User.php
    ├── DonationDrive.php
    ├── DonationPledge.php
    └── NotificationLog.php

database/
└── migrations/
    ├── 0001_01_01_000000_create_users_table.php
    ├── xxxx_xx_xx_create_donation_drives_table.php
    ├── xxxx_xx_xx_create_donation_pledges_table.php
    └── xxxx_xx_xx_create_notification_logs_table.php

resources/views/
├── auth/
│   ├── login.blade.php
│   └── register.blade.php
├── drives/
│   ├── index.blade.php
│   ├── show.blade.php
│   ├── create.blade.php
│   └── edit.blade.php
├── pledges/
│   ├── index.blade.php
│   ├── create.blade.php
│   └── show.blade.php
├── admin/
│   └── verification/
│       ├── index.blade.php
│       └── show.blade.php
├── reports/
│   ├── index.blade.php
│   └── pdf.blade.php
├── errors/
│   ├── 403.blade.php
│   ├── 404.blade.php
│   └── 500.blade.php
└── layouts/
    └── app.blade.php
```
