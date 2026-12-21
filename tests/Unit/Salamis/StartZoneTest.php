<?php

namespace Tests\Unit\Salamis;

use App\Games\Salamis\Enums\Side;
use App\Games\Salamis\StartZone;
use PHPUnit\Framework\TestCase;

class StartZoneTest extends TestCase
{
    public function test_persian_starts_on_the_north_side_at_least_four_from_center(): void
    {
        $this->assertSame([0, 4], StartZone::rows(Side::Persian));
        $this->assertTrue(StartZone::allows(Side::Persian, 0, 0));
        $this->assertTrue(StartZone::allows(Side::Persian, 4, 16));
        $this->assertFalse(StartZone::allows(Side::Persian, 5, 8));
        $this->assertFalse(StartZone::allows(Side::Persian, 14, 8));
    }

    public function test_greek_starts_on_the_low_south_side_at_least_four_from_center(): void
    {
        $this->assertSame([12, 16], StartZone::rows(Side::Greek));
        $this->assertTrue(StartZone::allows(Side::Greek, 12, 0));
        $this->assertTrue(StartZone::allows(Side::Greek, 16, 16));
        $this->assertFalse(StartZone::allows(Side::Greek, 11, 8));
        $this->assertFalse(StartZone::allows(Side::Greek, 2, 8));
    }

    public function test_columns_must_be_on_the_board(): void
    {
        $this->assertFalse(StartZone::allows(Side::Greek, 14, -1));
        $this->assertFalse(StartZone::allows(Side::Greek, 14, 17));
    }
}
