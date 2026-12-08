<?php

/*
| Unit tests for the cover picture generator (pure PHP, no database).
*/

use App\Support\CoverArt;

it('returns an SVG image with the name and platform label', function () {
    $svg = CoverArt::svg('Starfall Odyssey', 'Steam', 'starfall-odyssey');

    expect($svg)
        ->toStartWith('<svg')
        ->toContain('STARFALL')
        ->toContain('ODYSSEY')
        ->toContain('Steam');
});

it('always draws the same picture for the same product', function () {
    expect(CoverArt::svg('A', 'Steam', 'same-slug'))
        ->toBe(CoverArt::svg('A', 'Steam', 'same-slug'));
});

it('escapes special characters so the SVG cannot be broken or injected', function () {
    $svg = CoverArt::svg('Tom & Jerry <script>', 'Steam "Deluxe"', 'x');

    expect($svg)
        ->toContain('TOM &amp; JERRY')
        ->toContain('&lt;SCRIPT&gt;')
        ->toContain('Steam &quot;Deluxe&quot;')
        ->not->toContain('<script>');
});

it('wraps long names into lines and cuts what does not fit', function () {
    expect(CoverArt::wrap('KINGDOM OF ASH AND EMBER', 12, 4))
        ->toBe(['KINGDOM OF', 'ASH AND', 'EMBER']);

    $lines = CoverArt::wrap('ONE TWO THREE FOUR FIVE SIX SEVEN EIGHT NINE TEN', 9, 2);
    expect($lines)->toHaveCount(2)
        ->and($lines[1])->toEndWith('…');
});
