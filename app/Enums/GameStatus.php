<?php

namespace App\Enums;

enum GameStatus: string
{
    /** Students are joining; the teacher groups civilizations and assigns sides. */
    case Lobby = 'lobby';

    /** Boat IDs are allocated; students choose start positions and facings (PM-0006b). */
    case Placement = 'placement';
}
