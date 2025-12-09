<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    /**
     * Redirect the user to Google's OAuth page.
     */
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle the callback from Google OAuth.
     */
    public function callback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            return redirect()->route('login')
                ->with('error', 'Unable to authenticate with Google. Please try again.');
        }

        // Find existing user by google_id or email
        $user = User::where('google_id', $googleUser->getId())
            ->orWhere('email', $googleUser->getEmail())
            ->first();

        if ($user) {
            // Update google_id if user exists but registered via email
            if (!$user->google_id) {
                $user->update(['google_id' => $googleUser->getId()]);
            }
        } else {
            // Create new user
            $user = User::create([
                'name' => $googleUser->getName(),
                'email' => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'password' => null, // OAuth users don't have a password
                'role' => 'donor', // Default role for new registrations
                'email_verified_at' => now(), // Google emails are pre-verified
            ]);
        }

        Auth::login($user, remember: true);

        return redirect($this->redirectPath())
            ->with('success', 'Welcome to Relief Connect!');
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

        return match ($user->role) {
            'admin' => '/admin/dashboard',
            'ngo' => '/dashboard',
            'donor' => '/drives',
            default => '/',
        };
    }
}
