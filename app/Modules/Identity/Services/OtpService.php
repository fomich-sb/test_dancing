<?php

namespace App\Modules\Identity\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public function __construct(private PhoneNormalizer $phones) {}

    public function request(string $phone): string
    {
        $normalized = $this->phones->normalize($phone);

        if (! $this->phones->isValid($normalized)) {
            throw ValidationException::withMessages([
                'phone' => 'Введите номер в формате +7XXXXXXXXXX.',
            ]);
        }

        $code = (string) config('otp.test_code', '0000');

        Cache::put($this->cacheKey($normalized), [
            'code' => $code,
            'attempts' => 0,
        ], now()->addSeconds((int) config('otp.ttl_seconds', 300)));

        return $normalized;
    }

    public function verify(string $phone, string $code): string
    {
        $normalized = $this->phones->normalize($phone);
        $payload = Cache::get($this->cacheKey($normalized));

        if (! is_array($payload)) {
            throw ValidationException::withMessages([
                'code' => 'Сначала запросите код подтверждения.',
            ]);
        }

        $attempts = (int) ($payload['attempts'] ?? 0);

        if ($attempts >= (int) config('otp.max_attempts', 5)) {
            Cache::forget($this->cacheKey($normalized));

            throw ValidationException::withMessages([
                'code' => 'Слишком много попыток. Запросите код ещё раз.',
            ]);
        }

        if (! hash_equals((string) $payload['code'], $code)) {
            $payload['attempts'] = $attempts + 1;
            Cache::put(
                $this->cacheKey($normalized),
                $payload,
                now()->addSeconds((int) config('otp.ttl_seconds', 300)),
            );

            throw ValidationException::withMessages([
                'code' => 'Неверный код подтверждения.',
            ]);
        }

        Cache::forget($this->cacheKey($normalized));

        return $normalized;
    }

    private function cacheKey(string $phone): string
    {
        return 'otp:'.$phone;
    }
}
