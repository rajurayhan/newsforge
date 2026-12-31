<?php

declare(strict_types=1);

use App\Support\Bangla;

it('spells Bangla headlines as readable addresses', function (string $headline, string $slug): void {
    expect(Bangla::slug($headline))->toBe($slug);
})->with([
    ['ঢাকায় জাতীয় নির্বাচনের প্রস্তুতি শুরু', 'dhakay-jatiy-nirbachoner-prostuti-shuru'],
    ['২০২৬ সালে ৫ লাখ টাকা', '2026-sale-5-lakh-taka'],
    ['Hot water returns', 'hot-water-returns'],
    ['Știri din Tulcea', 'stiri-din-tulcea'],
]);

it('gives one spelling to letters typed two ways', function (): void {
    expect(Bangla::fold("জাতী\u{09DF}"))->toBe(Bangla::fold("জাতী\u{09AF}\u{09BC}"));
});

it('prints dates with Bangla digits and full month names', function (): void {
    expect(Bangla::date('31 ডিসে 2026, 19:30'))->toBe('৩১ ডিসেম্বর ২০২৬, ১৯:৩০');
});

it('turns Western digits into Bangla digits', function (): void {
    expect(Bangla::digits('12'))->toBe('১২');
});
