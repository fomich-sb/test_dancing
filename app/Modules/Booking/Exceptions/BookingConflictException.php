<?php

namespace App\Modules\Booking\Exceptions;

use RuntimeException;

class BookingConflictException extends RuntimeException
{
    public function __construct(string $message = 'Это время уже занято.')
    {
        parent::__construct($message);
    }
}
