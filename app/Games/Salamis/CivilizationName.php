<?php

namespace App\Games\Salamis;

/**
 * Students type their own civilization name. Names that match ignoring
 * capitalization and extra spaces belong to the same civilization (Jason).
 */
final class CivilizationName
{
    /** Trim and collapse internal whitespace, keeping the student's capitalization. */
    public static function clean(string $name): string
    {
        return trim(preg_replace('/\s+/u', ' ', $name) ?? '');
    }

    /** The grouping key: cleaned and lower-cased. */
    public static function normalize(string $name): string
    {
        return mb_strtolower(self::clean($name), 'UTF-8');
    }
}
