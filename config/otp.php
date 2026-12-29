<?php

return [
    'test_code' => env('OTP_TEST_CODE', '0000'),
    'ttl_seconds' => (int) env('OTP_TTL_SECONDS', 300),
    'max_attempts' => 5,
];
