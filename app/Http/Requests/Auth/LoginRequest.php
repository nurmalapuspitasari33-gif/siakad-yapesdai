<?php

namespace App\Http\Requests\Auth;

use App\Models\Siswa;
use App\Models\User;
use Closure;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, Closure|ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => [
                'bail',
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (
                        ! is_string($value)
                        || (
                            preg_match('/^\d{16}$/D', $value) !== 1
                            && filter_var($value, FILTER_VALIDATE_EMAIL) === false
                            && preg_match('/^[a-zA-Z0-9._-]+$/D', $value) !== 1
                        )
                    ) {
                        $fail('Masukkan nama pengguna, email yang valid, atau NIK yang terdiri dari 16 digit.');
                    }
                },
            ],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $identifier = trim($this->string('email')->toString());
        $isNik = preg_match('/^\d{16}$/D', $identifier) === 1;
        $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false;
        $identifierField = $isNik ? 'nik' : ($isEmail ? 'email' : 'username');
        $credentials = [
            $identifierField => $isNik ? $identifier : Str::lower($identifier),
            'password' => $this->input('password'),
        ];

        $authenticated = Auth::attempt($credentials, $this->boolean('remember'));

        if (! $authenticated && ! $isEmail) {
            $knownLoginExists = User::query()
                ->where($identifierField, $credentials[$identifierField])
                ->exists();
            $matchingStudents = $knownLoginExists
                ? collect()
                : Siswa::query()
                    ->where(fn ($query) => $query
                        ->where('nisn', $identifier)
                        ->orWhere('nis', $identifier))
                    ->limit(2)
                    ->get(['id', 'user_id']);

            if ($matchingStudents->count() === 1) {
                $authenticated = Auth::attempt([
                    'id' => $matchingStudents->first()->user_id,
                    'password' => $this->input('password'),
                ], $this->boolean('remember'));
            }
        }

        if (! $authenticated) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
