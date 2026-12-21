<?php

namespace App\Games\Salamis\Enums;

enum TurnPhase: string
{
    /** Students are entering commands; the timer is running. */
    case Entry = 'entry';

    /** Moves are resolved and shown; the teacher begins the next turn. */
    case Review = 'review';
}
