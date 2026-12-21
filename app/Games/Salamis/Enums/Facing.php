<?php

namespace App\Games\Salamis\Enums;

/** The direction a boat points. North is the top of the board (the Persian side). */
enum Facing: string
{
    case North = 'north';
    case East = 'east';
    case South = 'south';
    case West = 'west';

    /** Rotate 90 degrees right (command "r"). */
    public function right(): self
    {
        return match ($this) {
            self::North => self::East,
            self::East => self::South,
            self::South => self::West,
            self::West => self::North,
        };
    }

    /** Rotate 90 degrees left (command "l"). */
    public function left(): self
    {
        return match ($this) {
            self::North => self::West,
            self::West => self::South,
            self::South => self::East,
            self::East => self::North,
        };
    }

    /** True when the two directions cross at a right angle (north/south vs east/west). */
    public function crosses(self $other): bool
    {
        return in_array($this, [self::North, self::South], true) !== in_array($other, [self::North, self::South], true);
    }

    /** @return array{0: int, 1: int} [row change, column change] for one step forward */
    public function step(): array
    {
        return match ($this) {
            self::North => [-1, 0],
            self::South => [1, 0],
            self::East => [0, 1],
            self::West => [0, -1],
        };
    }
}
