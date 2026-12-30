<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('admin.login');
    }

    public function login(Request $r)
    {
        $r->validate(['email' => 'required|email', 'password' => 'required']);
        $key = 'login:'.strtolower($r->email).'|'.$r->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).'s.']);
        }
        if (Auth::attempt($r->only('email', 'password') + ['is_active' => true], $r->boolean('remember'))) {
            RateLimiter::clear($key);
            $r->session()->regenerate();
            Auth::user()->update(['last_login_at' => now()]);

            return redirect()->intended('/admin');
        }
        RateLimiter::hit($key, 60);

        return back()->withErrors(['email' => 'Invalid credentials']);
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    public function unlockPin(Request $r)
    {
        $r->validate(['pin' => 'required|string']);
        $u = $r->user();
        abort_unless($u->pin_hash && password_verify($r->pin, $u->pin_hash), 422, 'Wrong PIN');
        $r->session()->put('pin_unlocked', true);

        return back();
    }
}
