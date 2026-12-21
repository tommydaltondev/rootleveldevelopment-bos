<?php

namespace App\Games\Salamis;

/** A fair coin. Tests swap in a predictable one through the service container. */
class CoinFlipper
{
    public function flip(): bool
    {
        return random_int(0, 1) === 1;
    }
}
