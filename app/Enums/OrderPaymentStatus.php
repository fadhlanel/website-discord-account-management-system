<?php

namespace App\Enums;

enum OrderPaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Processing = 'processing';
    case Paid = 'paid';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Unpaid',
            self::Processing => 'Processing',
            self::Paid => 'Paid',
            self::Refunded => 'Refunded',
        };
    }
}
