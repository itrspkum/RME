<?php

namespace App\Http\Requests\Auth;

use App\Enums\AuditAction;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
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
            'identity' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'identity.required' => 'Username atau email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ];
    }

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $identity = trim((string) $this->input('identity'));
        $field = filter_var($identity, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $candidate = User::query()->with('role')->where($field, $identity)->first();

        if ($candidate && ! $candidate->is_active) {
            AuditService::log(
                AuditAction::LOGIN_FAILED,
                'auth',
                "Percobaan login ditolak karena akun {$candidate->username} nonaktif.",
                $candidate,
                null,
                null,
                $candidate
            );

            throw ValidationException::withMessages([
                'identity' => 'Akun Anda berstatus nonaktif. Hubungi Administrator SIMRS.',
            ]);
        }

        if (! Auth::attempt([$field => $identity, 'password' => $this->input('password')], $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey(), 60);

            AuditService::log(
                AuditAction::LOGIN_FAILED,
                'auth',
                "Percobaan login gagal untuk identitas: {$identity}",
                $candidate,
                null,
                ['identity' => $identity],
                $candidate
            );

            throw ValidationException::withMessages([
                'identity' => 'Username/email atau password tidak sesuai.',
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

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'identity' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower((string) $this->input('identity')).'|'.$this->ip());
    }
}
