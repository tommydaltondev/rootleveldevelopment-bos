<?php

namespace Tests\Unit\Salamis;

use App\Games\Salamis\CivilizationName;
use PHPUnit\Framework\TestCase;

class CivilizationNameTest extends TestCase
{
    public function test_names_match_ignoring_capitalization_and_extra_spaces(): void
    {
        $this->assertSame('athens', CivilizationName::normalize('Athens'));
        $this->assertSame('athens', CivilizationName::normalize('  ATHENS '));
        $this->assertSame('new sparta', CivilizationName::normalize("New   \t Sparta"));
    }

    public function test_clean_keeps_the_students_capitalization(): void
    {
        $this->assertSame('New Sparta', CivilizationName::clean('  New   Sparta '));
    }

    public function test_non_ascii_names_are_lower_cased(): void
    {
        $this->assertSame('αθήνα', CivilizationName::normalize('ΑΘΉΝΑ'));
    }
}
