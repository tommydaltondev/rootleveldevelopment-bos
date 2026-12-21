<?php

namespace App\Games\Salamis;

use App\Games\Salamis\Enums\Facing;
use App\Games\Salamis\Enums\Side;

/**
 * Works out who sinks whom after both sides have moved (Jason, 2026-12-20).
 * Pure logic: no database.
 *
 * - Only Greek and Persian boats sink each other; never the same letter.
 * - Clean kill: a boat sinks each enemy boat on the next intersection
 *   straight ahead, but only if it hits that boat's side (their directions
 *   cross at a right angle); hitting the front or back does nothing.
 *   Clean kills are resolved first.
 * - Coin flips, last: every Greek/Persian pair that ended on the same
 *   intersection flips once, all at the same time; the loser sinks and the
 *   winner's civilization scores. A boat that loses one flip still takes
 *   part in its other flips, and a boat being sunk can still sink others.
 * - A clean kill beats a coin flip: if the loser of a flip was already sunk
 *   by a clean kill, the flip has no effect (the clean killer keeps the
 *   point), but the cleanly-killed boat still flips against the enemies on
 *   its own intersection and can sink them.
 * - Scoring: a civilization gets one point per enemy boat it sank; two
 *   civilizations that both sink the same boat each get one point.
 */
final class Combat
{
    /**
     * @param  list<array{id: int, side: Side, civ: int, row: int, col: int, facing: Facing}>  $boats  boats afloat after movement
     * @param  callable(): bool  $greekWinsFlip
     * @return array{
     *     kills: list<array{victim: int, killer: int, civ: int, kind: string}>,
     *     flips: list<array{greek: int, persian: int, winner: int, effective: bool}>,
     *     sunk: list<int>,
     *     killers: list<int>,
     * }
     */
    public static function resolve(array $boats, callable $greekWinsFlip): array
    {
        $byId = [];
        $at = [];
        foreach ($boats as $b) {
            $byId[$b['id']] = $b;
            $at[$b['row'].','.$b['col']][] = $b;
        }

        $kills = [];
        $cleanlyKilled = [];

        // 1. Clean kills: the next intersection straight ahead, side hits only.
        foreach ($boats as $attacker) {
            [$dr, $dc] = $attacker['facing']->step();
            foreach ($at[($attacker['row'] + $dr).','.($attacker['col'] + $dc)] ?? [] as $target) {
                if ($target['side'] !== $attacker['side'] && $attacker['facing']->crosses($target['facing'])) {
                    $kills[] = ['victim' => $target['id'], 'killer' => $attacker['id'], 'civ' => $attacker['civ'], 'kind' => 'clean'];
                    $cleanlyKilled[$target['id']] = true;
                }
            }
        }

        // 2. Coin flips: every enemy pair sharing an intersection.
        $flips = [];
        foreach ($at as $group) {
            $greeks = array_values(array_filter($group, fn ($b) => $b['side'] === Side::Greek));
            $persians = array_values(array_filter($group, fn ($b) => $b['side'] === Side::Persian));
            foreach ($greeks as $g) {
                foreach ($persians as $p) {
                    [$winner, $loser] = $greekWinsFlip() ? [$g, $p] : [$p, $g];
                    $effective = ! isset($cleanlyKilled[$loser['id']]);
                    $flips[] = ['greek' => $g['id'], 'persian' => $p['id'], 'winner' => $winner['id'], 'effective' => $effective];
                    if ($effective) {
                        $kills[] = ['victim' => $loser['id'], 'killer' => $winner['id'], 'civ' => $winner['civ'], 'kind' => 'coin'];
                    }
                }
            }
        }

        return [
            'kills' => $kills,
            'flips' => $flips,
            'sunk' => array_values(array_unique(array_column($kills, 'victim'))),
            'killers' => array_values(array_unique(array_column($kills, 'killer'))),
        ];
    }

    /**
     * Points each civilization earned from these kills: one per distinct enemy boat.
     *
     * @param  list<array{victim: int, civ: int}>  $kills
     * @return array<int, int> civilization id => points
     */
    public static function points(array $kills): array
    {
        $pairs = [];
        foreach ($kills as $k) {
            $pairs[$k['civ'].':'.$k['victim']] = $k['civ'];
        }

        return array_count_values(array_values($pairs));
    }

    /**
     * Statue control, counted once at the end of the game: boats on the four
     * intersections directly north, south, east and west of the island.
     *
     * @param  list<array{side: Side, row: int, col: int}>  $boats  boats still afloat
     * @return array{greek: int, persian: int, winner: string} winner is greek, persian or tie
     */
    public static function statue(array $boats): array
    {
        $c = Rules::CENTER;
        $spots = [($c - 1).','.$c, ($c + 1).','.$c, $c.','.($c - 1), $c.','.($c + 1)];
        $count = ['greek' => 0, 'persian' => 0];
        foreach ($boats as $b) {
            if (in_array($b['row'].','.$b['col'], $spots, true)) {
                $count[$b['side']->value]++;
            }
        }

        $winner = $count['greek'] === $count['persian'] ? 'tie' : ($count['greek'] > $count['persian'] ? 'greek' : 'persian');

        return [...$count, 'winner' => $winner];
    }
}
