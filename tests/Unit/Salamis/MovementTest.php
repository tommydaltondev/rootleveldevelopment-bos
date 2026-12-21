<?php

namespace Tests\Unit\Salamis;

use App\Games\Salamis\Enums\Facing;
use App\Games\Salamis\Command;
use App\Games\Salamis\Movement;
use PHPUnit\Framework\TestCase;

class MovementTest extends TestCase
{
    public function test_forward_moves_one_intersection_in_the_facing_direction(): void
    {
        $r = Movement::apply(14, 3, Facing::North, ['f', '0']);
        $this->assertSame([13, 3, Facing::North, false], [$r['row'], $r['col'], $r['facing'], $r['exploded']]);

        $r = Movement::apply(14, 3, Facing::East, ['f', 'f']);
        $this->assertSame([14, 5], [$r['row'], $r['col']]);
    }

    public function test_commands_apply_in_order(): void
    {
        $r = Movement::apply(14, 3, Facing::North, ['r', 'f']);
        $this->assertSame([14, 4, Facing::East], [$r['row'], $r['col'], $r['facing']]);

        $r = Movement::apply(14, 3, Facing::North, ['f', 'l']);
        $this->assertSame([13, 3, Facing::West], [$r['row'], $r['col'], $r['facing']]);
    }

    public function test_rotation_wraps_all_the_way_round(): void
    {
        $this->assertSame(Facing::North, Movement::apply(5, 5, Facing::West, ['r', '0'])['facing']);
        $this->assertSame(Facing::South, Movement::apply(5, 5, Facing::North, ['l', 'l'])['facing']);
    }

    public function test_stay_does_nothing(): void
    {
        $r = Movement::apply(2, 2, Facing::South, ['0', '0']);
        $this->assertSame([2, 2, Facing::South, false], [$r['row'], $r['col'], $r['facing'], $r['exploded']]);
    }

    public function test_hitting_the_edge_explodes_the_boat_where_it_is(): void
    {
        $r = Movement::apply(0, 4, Facing::North, ['f', 'r']); // the right turn never happens
        $this->assertSame([0, 4, Facing::North, true, 1], [$r['row'], $r['col'], $r['facing'], $r['exploded'], $r['explodedAtCommand']]);

        $r = Movement::apply(16, 15, Facing::East, ['f', 'f']); // second step leaves the board
        $this->assertSame([16, 16, true, 2], [$r['row'], $r['col'], $r['exploded'], $r['explodedAtCommand']]);
    }

    public function test_hitting_the_island_explodes_the_boat(): void
    {
        $r = Movement::apply(9, 8, Facing::North, ['f', 'l']);
        $this->assertSame([9, 8, Facing::North, true], [$r['row'], $r['col'], $r['facing'], $r['exploded']]);
    }

    public function test_blank_commands_become_stay_and_letters_are_case_insensitive(): void
    {
        $this->assertSame('0', Command::normalize(null));
        $this->assertSame('0', Command::normalize('  '));
        $this->assertSame('f', Command::normalize('F'));
        $this->assertNull(Command::normalize('x'));
    }
}
