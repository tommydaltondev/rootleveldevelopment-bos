<?php

namespace App\Games\Salamis;

use App\Games\Salamis\Enums\GameMode;
use App\Games\Salamis\Enums\Side;

/**
 * Checks whether a lobby is ready to start. Returns human-readable problems for
 * the teacher; an empty list means the game can start.
 */
final class SetupValidator
{
    /**
     * @param  list<array{name: string, side: ?Side, students: int}>  $civilizations
     * @return list<string>
     */
    public static function problems(GameMode $mode, array $civilizations, int $boatsPerPlayer): array
    {
        $problems = [];
        $civsBySide = [Side::Greek->value => 0, Side::Persian->value => 0];
        $studentsBySide = [Side::Greek->value => 0, Side::Persian->value => 0];
        $totalStudents = 0;

        $minStudents = $mode === GameMode::Classroom
            ? Rules::CLASSROOM_MIN_STUDENTS_PER_CIVILIZATION
            : Rules::TEST_MIN_STUDENTS_PER_CIVILIZATION;

        foreach ($civilizations as $civ) {
            $totalStudents += $civ['students'];

            if ($civ['side'] === null) {
                $problems[] = "Assign {$civ['name']} to the Greek or Persian side.";
            } else {
                $civsBySide[$civ['side']->value]++;
                $studentsBySide[$civ['side']->value] += $civ['students'];
            }

            if ($civ['students'] < $minStudents) {
                $problems[] = "{$civ['name']} has {$civ['students']} student(s); each civilization needs at least {$minStudents}.";
            }
            if ($civ['students'] > Rules::MAX_STUDENTS_PER_CIVILIZATION) {
                $problems[] = "{$civ['name']} has {$civ['students']} students; the most allowed is ".Rules::MAX_STUDENTS_PER_CIVILIZATION.'.';
            }
        }

        foreach (Side::cases() as $side) {
            $count = $civsBySide[$side->value];
            if ($mode === GameMode::Classroom && $count !== Rules::CLASSROOM_CIVILIZATIONS_PER_SIDE) {
                $problems[] = "The {$side->label()} side has {$count} civilization(s); a classroom game needs exactly ".Rules::CLASSROOM_CIVILIZATIONS_PER_SIDE.'.';
            }
            if ($mode === GameMode::Test && $count < 1) {
                $problems[] = "The {$side->label()} side needs at least one civilization.";
            }

            $boats = $studentsBySide[$side->value] * $boatsPerPlayer;
            if ($boats > Rules::MAX_BOATS_PER_SIDE) {
                $problems[] = "The {$side->label()} side would have {$boats} boats; the most allowed is ".Rules::MAX_BOATS_PER_SIDE.'.';
            }
        }

        if ($mode === GameMode::Test && $totalStudents < Rules::TEST_MIN_PLAYERS) {
            $problems[] = "A test game needs at least ".Rules::TEST_MIN_PLAYERS." students ({$totalStudents} joined).";
        }

        return $problems;
    }
}
