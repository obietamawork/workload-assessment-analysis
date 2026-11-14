<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Login aplikasi Flutter. Token yang diberikan hanya bisa membaca (ability "read")
 * dan berlaku 8 jam, sepanjang hari kerja; logout mencabutnya.
 */
class AuthController extends Controller
{
    private const TOKEN_HOURS = 8;

    private const MAX_ATTEMPTS = 5;

    /**
     * Hash bcrypt asli (cost 12) dari teks acak yang tidak dipakai siapa pun. Dicek saat email
     * tidak terdaftar, supaya lama jawaban sama dengan email yang terdaftar.
     */
    private const PLACEHOLDER_HASH = '$2y$12$kFm6.FpTWvkiGZULC7zhqunYsRtJ8KXtUE7MK7f9M87ySnnGBFVk.';

    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $email = Str::lower($credentials['email']);
        $limiterKey = 'api-login:'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_ATTEMPTS)) {
            $this->auditLogger->record(AuditEvent::LoginLocked, null, ['email' => $email, 'channel' => 'api']);

            return response()->json([
                'message' => 'Terlalu banyak percobaan masuk. Coba lagi dalam '.RateLimiter::availableIn($limiterKey).' detik.',
            ], 429);
        }

        $user = User::where('email', $email)->first();

        // Hash tetap diperiksa walau email tidak terdaftar, supaya waktu jawabannya tidak membocorkan email mana yang ada.
        $valid = Hash::check($credentials['password'], $user?->password ?? self::PLACEHOLDER_HASH);

        if ($user === null || ! $valid) {
            RateLimiter::hit($limiterKey, 60);
            $this->auditLogger->record(AuditEvent::LoginFailed, null, ['email' => $email, 'channel' => 'api']);

            return response()->json(['message' => 'Email atau kata sandi salah.'], 422);
        }

        RateLimiter::clear($limiterKey);
        $token = $user->createToken($credentials['device_name'] ?? 'Aplikasi Flutter', ['read'], now()->addHours(self::TOKEN_HOURS));
        $this->auditLogger->record(AuditEvent::TokenCreated, $user, [
            'token_id' => $token->accessToken->id,
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
        ]);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'user' => ['name' => $user->name, 'email' => $user->email],
        ], 201);
    }

    public function logout(Request $request): Response
    {
        $token = $request->user()->currentAccessToken();
        $this->auditLogger->record(AuditEvent::TokenRevoked, $request->user(), ['token_id' => $token->id]);
        $token->delete();

        return response()->noContent();
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['name' => $request->user()->name, 'email' => $request->user()->email]);
    }
}
