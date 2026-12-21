<?php

namespace Tests\Unit\Salamis;

use App\Games\Salamis\Enums\Facing;
use App\Games\Salamis\Enums\Side;
use App\Games\Salamis\Combat;
use PHPUnit\Framework\TestCase;

/** Each test is one of Jason's rules (design/gameplay/basic-rules.md, 2026-12-20). */
class CombatTest extends TestCase
{
    private const ATHENS = 1;
    private const SPARTA = 2;
    private const PERSIA = 3;
    private const MEDIA = 4;

    private static function boat(int $id, Side $side, int $civ, int $row, int $col, Facing $facing = Facing::North): array
    {
        return compact('id', 'side', 'civ', 'row', 'col', 'facing');
    }

    /** A coin that gives the listed results in order (true = Greek wins). */
    private static function coin(bool ...$results): callable
    {
        return function () use (&$results) {
            return array_shift($results) ?? throw new \LogicException('Unexpected extra coin flip');
        };
    }

    private static function noCoin(): callable
    {
        return fn () => throw new \LogicException('No coin flip expected');
    }

    public function test_a_boat_sinks_an_enemy_on_the_next_intersection_ahead(): void
    {
        $r = Combat::resolve([
            self::boat(1, Side::Greek, self::ATHENS, 10, 5, Facing::North),
            self::boat(2, Side::Persian, self::PERSIA, 9, 5, Facing::East),
        ], self::noCoin());

        $this->assertSame([2], $r['sunk']);
        $this->assertSame([1], $r['killers']);
        $this->assertSame([self::ATHENS => 1], Combat::points($r['kills']));
    }

    public function test_only_the_intersection_straight_ahead_counts(): void
    {
        $r = Combat::resolve([
            self::boat(1, Side::Greek, self::ATHENS, 10, 5, Facing::North),
            self::boat(2, Side::Persian, self::PERSIA, 9, 6, Facing::West),  // diagonal: safe
            self::boat(3, Side::Persian, self::PERSIA, 8, 5, Facing::West),  // two ahead: safe
            self::boat(4, Side::Persian, self::PERSIA, 11, 5, Facing::West), // behind: safe
        ], self::noCoin());

        $this->assertSame([], $r['sunk']);
    }

    public function test_boats_with_the_same_letter_never_sink_each_other(): void
    {
        $r = Combat::resolve([
            self::boat(1, Side::Greek, self::ATHENS, 10, 5, Facing::North),
            self::boat(2, Side::Greek, self::SPARTA, 9, 5, Facing::South), // aiming at each other
            self::boat(3, Side::Greek, self::SPARTA, 10, 5, Facing::East), // sharing boat 1's spot
        ], self::noCoin());

        $this->assertSame([], $r['sunk']);
        $this->assertSame([], $r['flips']);
    }

    public function test_only_a_hit_on_the_side_sinks_a_boat(): void
    {
        // G1 faces north; P1 is directly north of it (Jason's example).
        foreach (['east' => true, 'west' => true, 'north' => false, 'south' => false] as $facing => $sinks) {
            $r = Combat::resolve([
                self::boat(1, Side::Greek, self::ATHENS, 10, 5, Facing::North),
                self::boat(2, Side::Persian, self::PERSIA, 9, 5, Facing::from($facing)),
            ], self::noCoin());
            $this->assertSame($sinks ? [2] : [], $r['sunk'], "P1 facing {$facing}");
        }
    }

    public function test_a_boat_being_sunk_still_makes_its_own_kill(): void
    {
        // G1 hits P1's side while P1 hits G2's side.
        $r = Combat::resolve([
            self::boat(1, Side::Greek, self::ATHENS, 10, 5, Facing::North),
            self::boat(2, Side::Persian, self::PERSIA, 9, 5, Facing::East),
            self::boat(3, Side::Greek, self::SPARTA, 9, 6, Facing::North),
        ], self::noCoin());

        $this->assertEqualsCanonicalizing([2, 3], $r['sunk']);
        $this->assertSame([self::ATHENS => 1, self::PERSIA => 1], Combat::points($r['kills']));
    }

    public function test_two_civilizations_sinking_the_same_boat_each_score(): void
    {
        $r = Combat::resolve([
            // Hit from both sides at once: from the south and from the north.
            self::boat(1, Side::Greek, self::ATHENS, 10, 5, Facing::North),
            self::boat(2, Side::Greek, self::SPARTA, 8, 5, Facing::South),
            self::boat(3, Side::Persian, self::PERSIA, 9, 5, Facing::East),
        ], self::noCoin());

        $this->assertSame([3], $r['sunk']);
        $this->assertSame([self::ATHENS => 1, self::SPARTA => 1], Combat::points($r['kills']));
    }

    public function test_two_boats_of_one_civilization_sinking_one_boat_score_once(): void
    {
        $r = Combat::resolve([
            self::boat(1, Side::Greek, self::ATHENS, 10, 5, Facing::North),
            self::boat(2, Side::Greek, self::ATHENS, 8, 5, Facing::South),
            self::boat(3, Side::Persian, self::PERSIA, 9, 5, Facing::East),
        ], self::noCoin());

        $this->assertSame([self::ATHENS => 1], Combat::points($r['kills']));
        $this->assertEqualsCanonicalizing([1, 2], $r['killers']);
    }

    public function test_enemies_on_one_intersection_flip_and_the_loser_sinks(): void
    {
        $persianWins = Combat::resolve([
            self::boat(1, Side::Greek, self::ATHENS, 6, 6, Facing::East),
            self::boat(2, Side::Persian, self::PERSIA, 6, 6, Facing::West),
        ], self::coin(false));
        $this->assertSame([1], $persianWins['sunk']);
        $this->assertSame([self::PERSIA => 1], Combat::points($persianWins['kills']));

        $greekWins = Combat::resolve([
            self::boat(1, Side::Greek, self::ATHENS, 6, 6, Facing::East),
            self::boat(2, Side::Persian, self::PERSIA, 6, 6, Facing::West),
        ], self::coin(true));
        $this->assertSame([2], $greekWins['sunk']);
    }

    public function test_every_enemy_pair_on_a_crowded_intersection_flips_once(): void
    {
        // P5 (id 5) shares a spot with G3 and G4. P5 loses to G3 but still flips against G4, and wins.
        $r = Combat::resolve([
            self::boat(3, Side::Greek, self::ATHENS, 6, 6),
            self::boat(4, Side::Greek, self::SPARTA, 6, 6),
            self::boat(5, Side::Persian, self::PERSIA, 6, 6),
        ], self::coin(true, false));

        $this->assertCount(2, $r['flips']);
        $this->assertEqualsCanonicalizing([5, 4], $r['sunk']);
        $this->assertSame([self::ATHENS => 1, self::PERSIA => 1], Combat::points($r['kills']));
    }

    public function test_a_clean_kill_beats_a_coin_flip(): void
    {
        // Jason's example: P5 and G3 share a crossing; G8 is one space away pointing at P5.
        // G8 sinks P5. G3's flip against P5 cannot score; P5 still flips against G3.
        $boats = [
            self::boat(3, Side::Greek, self::ATHENS, 6, 6),
            self::boat(5, Side::Persian, self::PERSIA, 6, 6, Facing::East), // G8 hits its side
            self::boat(8, Side::Greek, self::SPARTA, 7, 6, Facing::North),
        ];

        $g3WinsFlip = Combat::resolve($boats, self::coin(true));
        $this->assertSame([5], $g3WinsFlip['sunk']);
        $this->assertSame([self::SPARTA => 1], Combat::points($g3WinsFlip['kills']));
        $this->assertFalse($g3WinsFlip['flips'][0]['effective']);

        $p5WinsFlip = Combat::resolve($boats, self::coin(false));
        $this->assertEqualsCanonicalizing([5, 3], $p5WinsFlip['sunk']);
        $this->assertSame([self::SPARTA => 1, self::PERSIA => 1], Combat::points($p5WinsFlip['kills']));
    }

    public function test_a_cleanly_killed_boat_flips_against_each_enemy_on_its_spot(): void
    {
        $r = Combat::resolve([
            self::boat(3, Side::Greek, self::ATHENS, 6, 6),
            self::boat(4, Side::Greek, self::ATHENS, 6, 6),
            self::boat(5, Side::Persian, self::PERSIA, 6, 6, Facing::East),
            self::boat(8, Side::Greek, self::SPARTA, 7, 6, Facing::North),
        ], self::coin(false, false));

        $this->assertEqualsCanonicalizing([5, 3, 4], $r['sunk']);
        // Persia sank two boats; Sparta sank P5. Athens gets nothing for P5.
        $this->assertSame([self::SPARTA => 1, self::PERSIA => 2], Combat::points($r['kills']));
    }

    public function test_statue_is_held_by_the_side_with_more_boats_on_the_four_neighbouring_spots(): void
    {
        $boats = [
            ['side' => Side::Greek, 'row' => 7, 'col' => 8],
            ['side' => Side::Greek, 'row' => 8, 'col' => 9],
            ['side' => Side::Persian, 'row' => 9, 'col' => 8],
            ['side' => Side::Persian, 'row' => 7, 'col' => 7], // diagonal: does not count
        ];
        $this->assertSame(['greek' => 2, 'persian' => 1, 'winner' => 'greek'], Combat::statue($boats));

        $this->assertSame('tie', Combat::statue([])['winner']);
    }
}
