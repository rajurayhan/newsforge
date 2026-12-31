<?php

declare(strict_types=1);

namespace App\Support;

use Brick\Money\Money;

/**
 * Money as readers read it: "49 lei" or "49,50 lei" in Romanian, "€5" or
 * "RON 49.50" in English, and Bangla digits on the Bangla edition. Whole
 * amounts drop the decimals, except on documents such as invoices, which
 * always show them (`exact`).
 */
final class MoneyFormat
{
    public static function format(Money $money, ?string $locale = null, bool $exact = false): string
    {
        $locale ??= app()->getLocale();
        $code = $money->getCurrency()->getCurrencyCode();

        if ($locale === 'ro' && $code === 'RON') {
            $whole = ! $exact && $money->getMinorAmount()->toInt() % 100 === 0;
            $number = number_format($money->getMinorAmount()->toInt() / 100, $whole ? 0 : 2, ',', '.');

            return $number.' lei';
        }

        $formatted = $money->formatToLocale($locale === 'ro' ? 'ro_RO' : 'en_GB', hideFractionIfWhole: ! $exact);

        return $locale === 'bn' ? Bangla::digits($formatted) : $formatted;
    }
}
