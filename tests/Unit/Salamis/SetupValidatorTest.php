<?php

namespace Tests\Unit\Salamis;

use App\Games\Salamis\Enums\GameMode;
use App\Games\Salamis\Enums\Side;
use App\Games\Salamis\SetupValidator;
use PHPUnit\Framework\TestCase;

class SetupValidatorTest extends TestCase
{
    private function civ(string $name, ?Side $side, int $students): array
    {
        return ['name' => $name, 'side' => $side, 'students' => $students];
    }

    private function fullClassroom(int $studentsEach = 4): array
    {
        return [
            $this->civ('Athens', Side::Greek, $studentsEach),
            $this->civ('Sparta', Side::Greek, $studentsEach),
            $this->civ('Corinth', Side::Greek, $studentsEach),
            $this->civ('Persia', Side::Persian, $studentsEach),
            $this->civ('Media', Side::Persian, $studentsEach),
            $this->civ('Lydia', Side::Persian, $studentsEach),
        ];
    }

    public function test_a_valid_classroom_game_has_no_problems(): void
    {
        $this->assertSame([], SetupValidator::problems(GameMode::Classroom, $this->fullClassroom(), 2));
    }

    public function test_classroom_game_allows_36_students_with_two_boats(): void
    {
        // 3 civilizations x 6 students x 2 boats = 36 boats per side, the maximum.
        $this->assertSame([], SetupValidator::problems(GameMode::Classroom, $this->fullClassroom(6), 2));
    }

    public function test_classroom_game_needs_three_civilizations_per_side(): void
    {
        $civs = array_slice($this->fullClassroom(), 0, 5); // only two Persian civilizations

        $problems = SetupValidator::problems(GameMode::Classroom, $civs, 2);

        $this->assertContains('The Persian side has 2 civilization(s); a classroom game needs exactly 3.', $problems);
    }

    public function test_classroom_civilizations_need_three_students(): void
    {
        $civs = $this->fullClassroom();
        $civs[0]['students'] = 2;

        $problems = SetupValidator::problems(GameMode::Classroom, $civs, 2);

        $this->assertContains('Athens has 2 student(s); each civilization needs at least 3.', $problems);
    }

    public function test_civilizations_cannot_exceed_six_students(): void
    {
        $civs = $this->fullClassroom();
        $civs[0]['students'] = 7;

        $problems = SetupValidator::problems(GameMode::Classroom, $civs, 2);

        $this->assertContains('Athens has 7 students; the most allowed is 6.', $problems);
    }

    public function test_every_civilization_needs_a_side(): void
    {
        $civs = $this->fullClassroom();
        $civs[0]['side'] = null;

        $problems = SetupValidator::problems(GameMode::Classroom, $civs, 2);

        $this->assertContains('Assign Athens to the Greek or Persian side.', $problems);
    }

    public function test_side_boat_cap_is_enforced(): void
    {
        // 3 x 4 students x 4 boats = 48 boats per side.
        $problems = SetupValidator::problems(GameMode::Classroom, $this->fullClassroom(4), 4);

        $this->assertContains('The Greek side would have 48 boats; the most allowed is 36.', $problems);
    }

    public function test_smallest_test_game_is_two_civilizations_of_two(): void
    {
        $civs = [
            $this->civ('Athens', Side::Greek, 2),
            $this->civ('Persia', Side::Persian, 2),
        ];

        $this->assertSame([], SetupValidator::problems(GameMode::Test, $civs, 2));
    }

    public function test_test_game_needs_four_students_and_both_sides(): void
    {
        $civs = [$this->civ('Athens', Side::Greek, 3)];

        $problems = SetupValidator::problems(GameMode::Test, $civs, 2);

        $this->assertContains('The Persian side needs at least one civilization.', $problems);
        $this->assertContains('A test game needs at least 4 students (3 joined).', $problems);
    }
}
