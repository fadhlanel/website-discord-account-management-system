<?php

namespace App\Enums;

enum DeliveryType: string
{
    case Manual = 'manual';
    case Automated = 'automated';
    case Scheduled = 'scheduled';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Automated => 'Automated',
            self::Scheduled => 'Scheduled',
        };
    }
}
