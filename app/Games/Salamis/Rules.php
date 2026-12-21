<?php

namespace App\Games\Salamis;

/**
 * Confirmed game constants. Source: game-shell/design/gameplay/basic-rules.md
 * (Jason, 2026-12-20). Change these only when the design documents change.
 */
final class Rules
{
    /** Game title (every browser tab) and tagline (home and join pages). */
    public const TITLE = 'The Battle of Salamis';

    public const TAGLINE = 'It is September 480 BC';

    /** Points for every civilization on the side holding the statue at the end of the game. */
    public const STATUE_POINTS = 3;

    /** 16 x 16 squares, so 17 x 17 intersections, indexed 0..16. */
    public const BOARD_INTERSECTIONS = 17;

    /** The central intersection (statue and tiny island). */
    public const CENTER = 8;

    /**
     * Starting boats must be at least this many intersections from the center
     * horizontal line. Rows run 0 (north) to 16 (south): Persian starts on the
     * north side (rows 0-4), Greek on the low/south side (rows 12-16) (Jason).
     */
    public const START_MIN_DISTANCE_FROM_CENTER = 4;

    /** Each side's boat IDs run 1..36 (G1-G36, P1-P36). */
    public const MAX_BOATS_PER_SIDE = 36;

    public const MAX_PLAYERS = 36;

    public const MIN_BOATS_PER_PLAYER = 2;
    public const MAX_BOATS_PER_PLAYER = 4;
    public const DEFAULT_BOATS_PER_PLAYER = 2;

    /** The teacher sets the turn length at game start; 90 seconds is the documented default. */
    public const DEFAULT_TURN_SECONDS = 90;
    public const MIN_TURN_SECONDS = 10;
    public const MAX_TURN_SECONDS = 600;

    /** A classroom game always has three civilizations per side. */
    public const CLASSROOM_CIVILIZATIONS_PER_SIDE = 3;

    /** Civilizations normally have 3-6 students; test games allow as few as 2. */
    public const CLASSROOM_MIN_STUDENTS_PER_CIVILIZATION = 3;
    public const TEST_MIN_STUDENTS_PER_CIVILIZATION = 2;
    public const MAX_STUDENTS_PER_CIVILIZATION = 6;

    /** A test game needs at least two civilizations of two students. */
    public const TEST_MIN_PLAYERS = 4;

    public const CIVILIZATION_NAME_MAX_LENGTH = 40;
}
