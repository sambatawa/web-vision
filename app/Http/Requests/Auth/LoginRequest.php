<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nik' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ];
    }

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = [
            'nik' => trim((string) $this->input('nik')),
            'password' => (string) $this->input('password'),
        ];

        if (! Auth::attempt($credentials, $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            Log::channel('security')->warning('auth.login_failed', [
                'nik' => $credentials['nik'],
                'ip' => $this->ip(),
            ]);

            throw ValidationException::withMessages([
                'nik' => 'NIK atau password tidak sesuai.',
            ]);
        }

        $user = Auth::user();
        if ($user && ! ($user->is_active ?? true)) {
            Auth::logout();
            throw ValidationException::withMessages([
                'nik' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi Admin.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        Log::channel('security')->warning('auth.login_lockout', [
            'nik' => trim((string) $this->input('nik')),
            'ip' => $this->ip(),
        ]);

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'nik' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower(trim((string) $this->input('nik'))).'|'.$this->ip());
    }
}
