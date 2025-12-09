<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Display the login form.
     */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /**
     * Handle a login request.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended($this->redirectPath())
                ->with('success', 'Welcome back!');
        }

        return back()
            ->withInput($request->only('email', 'remember'))
            ->with('error', 'The provided credentials do not match our records.');
    }

    /**
     * Display the registration form.
     */
    public function showRegister(): View
    {
        return view('auth.register');
    }

    /**
     * Handle a registration request.
     */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'donor', // Default role for new registrations
        ]);

        Auth::login($user);

        return redirect($this->redirectPath())
            ->with('success', 'Account created successfully. Welcome to Relief Connect!');
    }

    /**
     * Log the user out of the application.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')
            ->with('success', 'You have been logged out successfully.');
    }

    /**
     * Get the post-authentication redirect path based on user role.
     */
    protected function redirectPath(): string
    {
        $user = Auth::user();

        if (!$user) {
            return '/';
        }

        // Role-based redirect (can be customized per role)
        return match ($user->role) {
            'admin' => '/admin/dashboard',
            'ngo' => '/dashboard',
            'donor' => '/drives',
            default => '/',
        };
    }
}
