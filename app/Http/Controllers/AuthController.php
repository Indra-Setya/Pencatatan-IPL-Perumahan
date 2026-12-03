<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        $configuredPin = (string) config('ipl.access_pin', '');

        if ($configuredPin === '' || $request->session()->get('ipl_authenticated') === true) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pin' => ['required', 'string', 'max:128'],
        ], [
            'pin.required' => 'Masukkan PIN atau kata sandi akses terlebih dahulu.',
        ]);

        $throttleKey = 'ipl-login:'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withErrors(['pin' => "Terlalu banyak percobaan salah. Silakan coba lagi dalam {$seconds} detik."])
                ->onlyInput('pin');
        }

        $configuredPin = (string) config('ipl.access_pin', '');
        $inputPin = $validated['pin'];

        $isValid = $configuredPin !== '' && (
            str_starts_with($configuredPin, '$2y$') || str_starts_with($configuredPin, '$argon2')
                ? Hash::check($inputPin, $configuredPin)
                : hash_equals($configuredPin, $inputPin)
        );

        if (! $isValid) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withErrors(['pin' => 'PIN atau kata sandi akses tidak sesuai.'])
                ->onlyInput('pin');
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
        $request->session()->put('ipl_authenticated', true);

        return redirect()
            ->intended(route('dashboard'))
            ->with('success', 'Berhasil masuk ke LokaIPL.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('ipl_authenticated');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Sesi Anda telah dikunci. Sampai jumpa kembali!');
    }
}
