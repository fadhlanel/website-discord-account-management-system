<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Processing = 'processing';
    case Paid = 'paid';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Processing => 'Processing',
            self::Paid => 'Paid',
            self::Refunded => 'Refunded',
        };
    }
}
