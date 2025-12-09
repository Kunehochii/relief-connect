<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\GoogleAuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Home page
Route::get('/', function () {
    return view('welcome');
})->name('home');

/*
|--------------------------------------------------------------------------
| Guest Routes (Unauthenticated users only)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    // Standard Authentication
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    // Google OAuth
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);
});

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    /*
    |--------------------------------------------------------------------------
    | Donation Drives (All authenticated users can view)
    |--------------------------------------------------------------------------
    */
    Route::get('/drives', function () {
        // Placeholder - will be implemented in Donation Drive feature
        return 'Donation Drives - Coming Soon';
    })->name('drives.index');

    /*
    |--------------------------------------------------------------------------
    | Donor Routes
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:donor')->group(function () {
        Route::get('/pledges', function () {
            // Placeholder - will be implemented in Pledges feature
            return 'My Pledges - Coming Soon';
        })->name('pledges.index');
    });

    /*
    |--------------------------------------------------------------------------
    | NGO & Admin Routes (Create/Manage Drives)
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:admin,ngo')->group(function () {
        Route::get('/reports', function () {
            // Placeholder - will be implemented in Reports feature
            return 'Reports - Coming Soon';
        })->name('reports.index');
    });

    /*
    |--------------------------------------------------------------------------
    | Admin Routes
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', function () {
            // Placeholder - will be implemented in Admin Dashboard feature
            return 'Admin Dashboard - Coming Soon';
        })->name('dashboard');

        Route::get('/verification', function () {
            // Placeholder - will be implemented in Verification feature
            return 'Verification - Coming Soon';
        })->name('verification.index');
    });
});
