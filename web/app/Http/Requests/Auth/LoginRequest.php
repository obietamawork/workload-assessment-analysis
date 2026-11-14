<?php

namespace App\Http\Requests\Auth;

use App\Enums\AuditEvent;
use App\Services\AuditLogger;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        return [
            // Urutan penting: "terlalu panjang" harus muncul sebelum "format tidak valid".
            'email' => ['required', 'string', 'max:255', 'email'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Email wajib diisi.',
            'email.string' => 'Format email tidak valid.',
            'email.max' => 'Email terlalu panjang.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.string' => 'Kata sandi tidak valid.',
            'password.max' => 'Kata sandi terlalu panjang.',
        ];
    }

    /**
     * Mencoba login. Pesan gagal sengaja sama untuk email yang tidak ada
     * dan password yang salah, supaya penyerang tidak bisa menebak email terdaftar.
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'))) {
            RateLimiter::hit($this->throttleKey(), self::DECAY_SECONDS);
            app(AuditLogger::class)->record(AuditEvent::LoginFailed, null, ['email' => $this->input('email')]);

            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }

        RateLimiter::clear($this->throttleKey());
    }

    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        app(AuditLogger::class)->record(AuditEvent::LoginLocked, null, ['email' => $this->input('email')]);

        throw ValidationException::withMessages([
            'email' => str_replace(
                ':seconds',
                (string) RateLimiter::availableIn($this->throttleKey()),
                'Terlalu banyak percobaan masuk. Coba lagi dalam :seconds detik.',
            ),
        ]);
    }

    /** Email sudah dinormalkan, jadi mengganti huruf besar/kecil tidak membuat kunci baru. */
    public function throttleKey(): string
    {
        return Str::transliterate($this->input('email').'|'.$this->ip());
    }
}
