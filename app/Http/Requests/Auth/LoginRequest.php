<?php

namespace App\Http\Requests\Auth;

use App\Application\Audit\Contracts\AuditTrail;
use App\Domain\Audit\AuditEvent;
use App\Domain\Audit\AuditEventType;
use App\Domain\Identity\Nip;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'nip' => ['required', 'string', 'max:255', function (string $attribute, mixed $value, \Closure $fail): void {
                $identifier = trim((string) $value);
                if (str_contains($identifier, '@')) {
                    if (filter_var($identifier, FILTER_VALIDATE_EMAIL) === false) {
                        $fail('Format email tidak valid.');
                    }

                    return;
                }

                if (preg_match('/\A[0-9]{18}\z/', $identifier) !== 1) {
                    $fail('Masukkan 18 digit NIP atau alamat email yang valid.');
                }
            }],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['nip' => 'NIP atau Email', 'password' => 'kata sandi'];
    }

    /**
     * Pesan gagal sengaja seragam agar tidak membocorkan apakah NIP terdaftar
     * atau akun nonaktif. Auth::attempt sudah memakai Timebox untuk mencegah
     * enumerasi akun lewat perbedaan waktu respons.
     *
     * @throws ValidationException
     */
    public function authenticate(AuditTrail $audit): void
    {
        $rawIdentifier = trim($this->string('nip')->toString());
        $isEmail = str_contains($rawIdentifier, '@');
        $normalizedIdentifier = $isEmail ? mb_strtolower($rawIdentifier) : Nip::fromString($rawIdentifier)->value;

        $throttleKey = 'login:'.hash('sha256', $normalizedIdentifier.'|'.$this->ip());
        $maxAttempts = (int) config('simapel.login.max_attempts');
        $auditContext = $isEmail
            ? ['email_hash' => hash('sha256', $normalizedIdentifier)]
            : ['nip_masked' => Nip::fromString($normalizedIdentifier)->masked()];

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            $audit->record(new AuditEvent(
                type: AuditEventType::LoginThrottled,
                description: 'Percobaan login dibatasi karena melebihi batas.',
                context: $auditContext + ['retry_after_seconds' => $seconds],
            ));
            event(new Lockout($this));

            throw ValidationException::withMessages([
                'nip' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $credentials = [
            $isEmail ? 'email' : 'nip' => $normalizedIdentifier,
            'password' => $this->string('password')->toString(),
            'is_active' => true,
        ];

        $authenticated = Auth::attempt($credentials);

        if (! $authenticated) {
            RateLimiter::hit($throttleKey, (int) config('simapel.login.decay_seconds'));

            $audit->record(new AuditEvent(
                type: AuditEventType::LoginFailed,
                description: 'Login gagal.',
                context: $auditContext,
            ));

            throw ValidationException::withMessages([
                'nip' => 'NIP/Email atau kata sandi salah, atau akun tidak aktif.',
            ]);
        }

        RateLimiter::clear($throttleKey);
    }
}
