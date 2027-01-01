<?php

declare(strict_types=1);

use App\Modules\Analytics\Support\GoogleAnalytics;

it('accepts a GA4 Measurement ID and ignores empty or unsafe values', function (?string $input, ?string $expected): void {
    expect(GoogleAnalytics::parse($input))->toBe($expected);
})->with([
    'empty' => ['', null],
    'null' => [null, null],
    'spaces only' => ['   ', null],
    'trimmed test id' => ['  G-TEST123456  ', 'G-TEST123456'],
    'lowercase' => ['g-test123456', 'G-TEST123456'],
    'live-shaped id' => ['G-6VWLJCSR6T', 'G-6VWLJCSR6T'],
    'universal analytics' => ['UA-123456-1', null],
    'markup' => ['G-TEST<script>', null],
    'quotes' => ['G-TEST"onclick', null],
]);
