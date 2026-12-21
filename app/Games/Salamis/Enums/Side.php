<?php

namespace App\Games\Salamis\Enums;

enum Side: string
{
    case Greek = 'greek';
    case Persian = 'persian';

    /** Faction letter used in boat IDs, e.g. G3 or P24. */
    public function prefix(): string
    {
        return match ($this) {
            self::Greek => 'G',
            self::Persian => 'P',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Greek => 'Greek',
            self::Persian => 'Persian',
        };
    }
}
