<?php

namespace Tests\Unit\Salamis;

use App\Games\Salamis\BoatAllocator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class BoatAllocatorTest extends TestCase
{
    public function test_two_boat_players_get_contiguous_blocks(): void
    {
        // Jason's example: two Persian players with two boats are P1-P2 and P3-P4.
        $this->assertSame(
            ['a' => [1, 2], 'b' => [3, 4]],
            BoatAllocator::allocate(['a', 'b'], 2),
        );
    }

    public function test_four_boat_players_get_contiguous_blocks(): void
    {
        // Jason's example: with four boats each they are P1-P4 and P5-P8.
        $this->assertSame(
            ['a' => [1, 2, 3, 4], 'b' => [5, 6, 7, 8]],
            BoatAllocator::allocate(['a', 'b'], 4),
        );
    }

    public function test_a_side_can_have_exactly_36_boats(): void
    {
        $blocks = BoatAllocator::allocate(range(1, 18), 2);

        $this->assertSame([35, 36], $blocks[18]);
    }

    public function test_a_side_cannot_exceed_36_boats(): void
    {
        $this->expectException(InvalidArgumentException::class);

        BoatAllocator::allocate(range(1, 10), 4); // 40 boats
    }

    public function test_boats_per_player_must_be_two_to_four(): void
    {
        $this->expectException(InvalidArgumentException::class);

        BoatAllocator::allocate([1], 5);
    }
}
