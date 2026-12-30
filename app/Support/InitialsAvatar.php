<?php

namespace App\Support;

/**
 * A picture for someone with no photo: their initials ("VB" for Vanshika Bhatnagar) in white on a
 * colour picked from their name (the same name, the same colour), as an SVG data URI that works as
 * any <img src>. Used instead of the SoilnWater logo on teachers' cards and pages.
 */
class InitialsAvatar
{
    /** Calm colours that keep white letters readable */
    private const TITLES = ['dr', 'mr', 'mrs', 'ms', 'miss', 'prof', 'er', 'smt', 'shri', 'sri'];

    private const COLOURS = ['#2563eb', '#7c3aed', '#15803d', '#ea580c', '#db2777', '#0891b2', '#b45309', '#4f46e5', '#0f766e', '#be123c'];

    public static function initials(?string $name, string $fallback = 'T'): string
    {
        // (letters with their marks, so Hindi names keep their letters; titles like "Dr." left out)
        $words = array_values(array_filter(
            preg_split('/\s+/u', trim((string) preg_replace('/[^\p{L}\p{M}\p{N}\s]/u', ' ', (string) $name))) ?: [],
            fn (string $word) => $word !== '' && ! in_array(mb_strtolower($word), self::TITLES, true)
        ));

        if ($words === []) {
            return $fallback;
        }

        $first = mb_substr($words[0], 0, 1);
        $last = count($words) > 1 ? mb_substr($words[count($words) - 1], 0, 1) : '';

        return mb_strtoupper($first.$last);
    }

    public static function colour(?string $name): string
    {
        return self::COLOURS[crc32(mb_strtolower(trim((string) $name))) % count(self::COLOURS)];
    }

    public static function dataUri(?string $name, string $fallback = 'T'): string
    {
        $initials = htmlspecialchars(self::initials($name, $fallback), ENT_QUOTES | ENT_XML1, 'UTF-8');
        $colour = self::colour($name);

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="240" height="240" viewBox="0 0 240 240">'
            .'<rect width="240" height="240" fill="'.$colour.'"/>'
            .'<text x="50%" y="50%" dy=".35em" text-anchor="middle" fill="#ffffff" '
            .'font-family="Manrope, Inter, Segoe UI, Arial, sans-serif" font-size="'.(mb_strlen(self::initials($name, $fallback)) > 1 ? 96 : 110).'" font-weight="700">'
            .$initials.'</text></svg>';

        return 'data:image/svg+xml;charset=UTF-8,'.rawurlencode($svg);
    }
}
