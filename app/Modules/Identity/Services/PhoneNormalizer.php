<?php

namespace App\Modules\Identity\Services;

class PhoneNormalizer
{
    public function normalize(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($digits) === 11 && str_starts_with($digits, '8')) {
            $digits = '7'.substr($digits, 1);
        }

        if (strlen($digits) === 10) {
            $digits = '7'.$digits;
        }

        return $digits;
    }

    public function isValid(string $phone): bool
    {
        $normalized = $this->normalize($phone);

        return (bool) preg_match('/^7\d{10}$/', $normalized);
    }
}
