<?php

namespace App\Enums;

enum CustomerSource: string
{
    case Discord = 'discord';
    case Whatsapp = 'whatsapp';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Discord => 'Discord',
            self::Whatsapp => 'WhatsApp',
            self::Manual => 'Manual',
        };
    }
}
