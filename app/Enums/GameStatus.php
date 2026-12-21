<?php

namespace App\Enums;

enum GameStatus: string
{
    /** Students are joining; the teacher groups civilizations and assigns sides. */
    case Lobby = 'lobby';

    /** Boat IDs are allocated; students choose start positions and facings. */
    case Placement = 'placement';

    /** Turns are being played. */
    case Playing = 'playing';
}
