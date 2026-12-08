<?php

namespace App\Support;

/**
 * Draws a simple product cover as an SVG image (a text-based vector picture).
 *
 * Why: all products are fictional, so there is no real game art, and real
 * art would be copyrighted. Each cover gets a gradient, a few decorative
 * circles, the product name and a platform label.
 *
 * The same input always gives the same picture: colors and shapes are picked
 * from a hash of the seed (the product slug), not from random numbers.
 */
final class CoverArt
{
    public const WIDTH = 300;

    public const HEIGHT = 400;

    /** Gradient color pairs (from, to). One is picked per product. */
    private const PALETTES = [
        ['#ff3d7f', '#4b12c9'],
        ['#00c2ff', '#2b0fa8'],
        ['#ffb800', '#e0306a'],
        ['#00e0a1', '#04506b'],
        ['#ff7a00', '#6a12d6'],
        ['#3dd9ff', '#0b1a6e'],
        ['#9be15d', '#00796b'],
        ['#ff4fd8', '#2d0a5e'],
    ];

    /** Max characters per text line and max number of lines for the name. */
    private const LINE_LENGTH = 12;

    /** Room for text: picture width minus 24px padding on both sides. */
    private const TEXT_WIDTH = 252;

    /** Bold uppercase Arial letters are roughly 0.72 x font size wide. */
    private const CHAR_WIDTH_RATIO = 0.72;

    private const MAX_LINES = 4;

    public static function svg(string $name, string $label, string $seed): string
    {
        $hash = crc32($seed);
        [$from, $to] = self::PALETTES[$hash % count(self::PALETTES)];

        // Two decorative circles whose position/size depend on the hash.
        $circle1 = [($hash >> 3) % 300, ($hash >> 7) % 220, 90 + ($hash >> 11) % 80];
        $circle2 = [($hash >> 13) % 300, 160 + ($hash >> 17) % 200, 50 + ($hash >> 21) % 60];

        $lines = self::wrap(mb_strtoupper($name), self::LINE_LENGTH, self::MAX_LINES);
        // Biggest font (max 38px) at which the longest line still fits the width.
        $longestLine = max(array_map('mb_strlen', $lines));
        $fontSize = min(38, (int) floor(self::TEXT_WIDTH / ($longestLine * self::CHAR_WIDTH_RATIO)));
        $tspans = '';
        foreach ($lines as $index => $line) {
            $dy = $index === 0 ? 0 : 1.15;
            $tspans .= '<tspan x="24" dy="'.$dy.'em">'.self::escape($line).'</tspan>';
        }

        $label = self::escape($label);
        $labelWidth = 24 + (int) ceil(mb_strlen(html_entity_decode($label)) * 9.2);
        $font = 'Arial, Helvetica, sans-serif';

        return <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" width="300" height="400" viewBox="0 0 300 400">
          <defs>
            <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
              <stop offset="0" stop-color="{$from}"/>
              <stop offset="1" stop-color="{$to}"/>
            </linearGradient>
          </defs>
          <rect width="300" height="400" fill="url(#bg)"/>
          <circle cx="{$circle1[0]}" cy="{$circle1[1]}" r="{$circle1[2]}" fill="#ffffff" fill-opacity="0.12"/>
          <circle cx="{$circle2[0]}" cy="{$circle2[1]}" r="{$circle2[2]}" fill="#ffffff" fill-opacity="0.08"/>
          <text x="24" y="80" font-family="{$font}" font-size="{$fontSize}" font-weight="800" fill="#ffffff">{$tspans}</text>
          <rect x="24" y="340" rx="6" width="{$labelWidth}" height="34" fill="#000000" fill-opacity="0.35"/>
          <text x="36" y="362" font-family="{$font}" font-size="15" font-weight="700" fill="#ffffff">{$label}</text>
        </svg>
        SVG;
    }

    /**
     * Splits text into lines of at most $maxLength characters, breaking
     * between words. Text that doesn't fit in $maxLines ends with "…".
     *
     * @return list<string>
     */
    public static function wrap(string $text, int $maxLength, int $maxLines): array
    {
        $lines = [];
        $current = '';

        foreach (preg_split('/\s+/', trim($text)) as $word) {
            $candidate = $current === '' ? $word : "{$current} {$word}";

            if (mb_strlen($candidate) <= $maxLength || $current === '') {
                $current = $candidate;
            } else {
                $lines[] = $current;
                $current = $word;
            }
        }
        $lines[] = $current;

        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $lines[$maxLines - 1] = rtrim($lines[$maxLines - 1], ' :,').'…';
        }

        return $lines;
    }

    /** Escapes &, <, >, " and ' so text can't break (or inject into) the SVG/XML. */
    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
