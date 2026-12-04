<?php

namespace App\Enums;

enum AccessType: string
{
    case Tag = 'tag';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Tag => 'Tag',
            self::Manual => 'Manual',
        };
    }
}
