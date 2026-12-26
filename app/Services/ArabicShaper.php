<?php

namespace App\Services;

/**
 * Minimal Arabic shaper for dompdf.
 *
 * dompdf has no OpenType shaping and no bidi algorithm, so Arabic text would
 * print as disconnected letters in the wrong order. This class:
 *   1. replaces each letter with its contextual presentation form
 *      (isolated / final / initial / medial, Unicode block FE70–FEFF),
 *      including the mandatory lam-alef ligatures; then
 *   2. converts logical order to visual order for one line, keeping embedded
 *      Latin/digit runs (names, numbers, URLs) left-to-right and mirroring
 *      brackets.
 *
 * Intended for short single-line strings (certificate lines). Keep each line
 * in its own block in the PDF template so dompdf never wraps reversed text.
 */
class ArabicShaper
{
    /** code point => [isolated, final, initial, medial]; null = form does not exist. */
    private const FORMS = [
        0x0621 => [0xFE80, null, null, null],
        0x0622 => [0xFE81, 0xFE82, null, null],
        0x0623 => [0xFE83, 0xFE84, null, null],
        0x0624 => [0xFE85, 0xFE86, null, null],
        0x0625 => [0xFE87, 0xFE88, null, null],
        0x0626 => [0xFE89, 0xFE8A, 0xFE8B, 0xFE8C],
        0x0627 => [0xFE8D, 0xFE8E, null, null],
        0x0628 => [0xFE8F, 0xFE90, 0xFE91, 0xFE92],
        0x0629 => [0xFE93, 0xFE94, null, null],
        0x062A => [0xFE95, 0xFE96, 0xFE97, 0xFE98],
        0x062B => [0xFE99, 0xFE9A, 0xFE9B, 0xFE9C],
        0x062C => [0xFE9D, 0xFE9E, 0xFE9F, 0xFEA0],
        0x062D => [0xFEA1, 0xFEA2, 0xFEA3, 0xFEA4],
        0x062E => [0xFEA5, 0xFEA6, 0xFEA7, 0xFEA8],
        0x062F => [0xFEA9, 0xFEAA, null, null],
        0x0630 => [0xFEAB, 0xFEAC, null, null],
        0x0631 => [0xFEAD, 0xFEAE, null, null],
        0x0632 => [0xFEAF, 0xFEB0, null, null],
        0x0633 => [0xFEB1, 0xFEB2, 0xFEB3, 0xFEB4],
        0x0634 => [0xFEB5, 0xFEB6, 0xFEB7, 0xFEB8],
        0x0635 => [0xFEB9, 0xFEBA, 0xFEBB, 0xFEBC],
        0x0636 => [0xFEBD, 0xFEBE, 0xFEBF, 0xFEC0],
        0x0637 => [0xFEC1, 0xFEC2, 0xFEC3, 0xFEC4],
        0x0638 => [0xFEC5, 0xFEC6, 0xFEC7, 0xFEC8],
        0x0639 => [0xFEC9, 0xFECA, 0xFECB, 0xFECC],
        0x063A => [0xFECD, 0xFECE, 0xFECF, 0xFED0],
        0x0641 => [0xFED1, 0xFED2, 0xFED3, 0xFED4],
        0x0642 => [0xFED5, 0xFED6, 0xFED7, 0xFED8],
        0x0643 => [0xFED9, 0xFEDA, 0xFEDB, 0xFEDC],
        0x0644 => [0xFEDD, 0xFEDE, 0xFEDF, 0xFEE0],
        0x0645 => [0xFEE1, 0xFEE2, 0xFEE3, 0xFEE4],
        0x0646 => [0xFEE5, 0xFEE6, 0xFEE7, 0xFEE8],
        0x0647 => [0xFEE9, 0xFEEA, 0xFEEB, 0xFEEC],
        0x0648 => [0xFEED, 0xFEEE, null, null],
        0x0649 => [0xFEEF, 0xFEF0, null, null],
        0x064A => [0xFEF1, 0xFEF2, 0xFEF3, 0xFEF4],
    ];

    /** alef variant => [isolated lam-alef, final lam-alef] */
    private const LAM_ALEF = [
        0x0622 => [0xFEF5, 0xFEF6],
        0x0623 => [0xFEF7, 0xFEF8],
        0x0625 => [0xFEF9, 0xFEFA],
        0x0627 => [0xFEFB, 0xFEFC],
    ];

    private const TATWEEL = 0x0640;

    private const MIRROR = ['(' => ')', ')' => '(', '[' => ']', ']' => '[', '{' => '}', '}' => '{', '<' => '>', '>' => '<', '«' => '»', '»' => '«'];

    public static function containsArabic(string $text): bool
    {
        return (bool) preg_match('/\p{Arabic}/u', $text);
    }

    /** Shape + reorder one line for an LTR-only renderer. */
    public static function forPdf(string $text): string
    {
        if (! self::containsArabic($text)) {
            return $text;
        }

        return self::visualOrder(self::shape($text));
    }

    /** Contextual shaping (logical order is preserved). */
    public static function shape(string $text): string
    {
        $cps = array_values(array_map('mb_ord', mb_str_split($text)));
        $n = count($cps);
        $out = [];

        for ($i = 0; $i < $n; $i++) {
            $cp = $cps[$i];

            if (! isset(self::FORMS[$cp]) && $cp !== self::TATWEEL) {
                $out[] = $cp; // not a joining letter (space, harakah, Latin, digit…)
                continue;
            }

            $prev = self::neighbour($cps, $i, -1);
            $joinsPrev = $prev !== null && self::joinsForward($prev);

            // Lam + alef → mandatory ligature.
            $next = self::neighbour($cps, $i, 1, $nextIndex);
            if ($cp === 0x0644 && $next !== null && isset(self::LAM_ALEF[$next])) {
                $out[] = self::LAM_ALEF[$next][$joinsPrev ? 1 : 0];
                // drop the alef (and keep any transparent marks between them)
                for ($k = $i + 1; $k < $nextIndex; $k++) {
                    $out[] = $cps[$k];
                }
                $i = $nextIndex;
                continue;
            }

            if ($cp === self::TATWEEL) {
                $out[] = $cp;
                continue;
            }

            $forms = self::FORMS[$cp];
            $canJoinNext = $forms[2] !== null && $next !== null && self::joinsBackward($next);

            if ($joinsPrev && $canJoinNext && $forms[3] !== null) {
                $out[] = $forms[3];          // medial
            } elseif ($joinsPrev && $forms[1] !== null) {
                $out[] = $forms[1];          // final
            } elseif ($canJoinNext) {
                $out[] = $forms[2];          // initial
            } else {
                // Isolated form == the base letter's default glyph. Using the base
                // code point keeps fonts without FE.. isolated glyphs (Cairo) working.
                $out[] = $cp;                // isolated
            }
        }

        return implode('', array_map('mb_chr', $out));
    }

    /** Reverse to visual order, keeping LTR runs (Latin, digits, URLs) intact. */
    public static function visualOrder(string $text): string
    {
        $reversed = implode('', array_reverse(mb_str_split($text)));

        // Re-reverse each left-to-right run so it reads correctly.
        $reversed = preg_replace_callback(
            '/[A-Za-z0-9](?:[A-Za-z0-9.,:\/@_\-+\' ]*[A-Za-z0-9])?/u',
            fn ($m) => implode('', array_reverse(mb_str_split($m[0]))),
            $reversed
        );

        return strtr($reversed, self::MIRROR);
    }

    /** Nearest non-transparent code point before/after $i (harakat are skipped). */
    private static function neighbour(array $cps, int $i, int $dir, ?int &$index = null): ?int
    {
        for ($j = $i + $dir; $j >= 0 && $j < count($cps); $j += $dir) {
            if (self::isTransparent($cps[$j])) {
                continue;
            }
            $index = $j;

            return $cps[$j];
        }

        return null;
    }

    private static function isTransparent(int $cp): bool
    {
        return ($cp >= 0x064B && $cp <= 0x065F) || $cp === 0x0670;
    }

    /** Character can connect to the letter AFTER it (dual-joining or tatweel). */
    private static function joinsForward(int $cp): bool
    {
        return $cp === self::TATWEEL || (isset(self::FORMS[$cp]) && self::FORMS[$cp][2] !== null);
    }

    /** Character can connect to the letter BEFORE it. */
    private static function joinsBackward(int $cp): bool
    {
        return $cp === self::TATWEEL || (isset(self::FORMS[$cp]) && self::FORMS[$cp][1] !== null);
    }
}
