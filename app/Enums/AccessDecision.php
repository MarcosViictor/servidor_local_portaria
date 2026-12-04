<?php

namespace App\Enums;

enum AccessDecision: string
{
    case Allowed = 'allowed';
    case Denied = 'denied';

    public function label(): string
    {
        return match ($this) {
            self::Allowed => 'Liberado',
            self::Denied => 'Negado',
        };
    }
}
