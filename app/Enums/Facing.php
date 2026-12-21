<?php

namespace App\Enums;

/** The direction a boat points. North is the top of the board (the Persian side). */
enum Facing: string
{
    case North = 'north';
    case East = 'east';
    case South = 'south';
    case West = 'west';
}
