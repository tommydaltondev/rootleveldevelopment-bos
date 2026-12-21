<?php

namespace App\Games\Salamis\Enums;

enum GameMode: string
{
    /** Real class: exactly three civilizations per side, 3-6 students each. */
    case Classroom = 'classroom';

    /** Team testing: smaller games are allowed (minimum 4 students). */
    case Test = 'test';
}
