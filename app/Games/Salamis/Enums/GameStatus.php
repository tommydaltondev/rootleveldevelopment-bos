<?php

namespace App\Games\Salamis\Enums;

enum GameStatus: string
{
    /** Students are joining; the teacher groups civilizations and assigns sides. */
    case Lobby = 'lobby';

    /** Boat IDs are allocated; students choose start positions and facings. */
    case Placement = 'placement';

    /** Turns are being played. */
    case Playing = 'playing';

    /** The declared last turn is over, or one side has no boats left. */
    case Finished = 'finished';
}
