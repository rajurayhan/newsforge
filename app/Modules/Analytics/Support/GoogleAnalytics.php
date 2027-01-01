<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Support;

use App\Modules\Platform\Contracts\Consent;

/**
 * Google Analytics 4 on the public site. The Measurement ID comes from the
 * environment; gtag.js is rendered only after the reader agrees to tracking,
 * and never on the confidential tip page.
 */
final class GoogleAnalytics
{
    public const string PURPOSE = 'tracking';

    /** A GA4 Measurement ID: G- followed by letters and digits. */
    private const string ID = '/^G-[A-Z0-9]{6,20}$/';

    public static function parse(mixed $configured): ?string
    {
        if (! is_string($configured)) {
            return null;
        }

        $id = strtoupper(trim($configured));

        return preg_match(self::ID, $id) === 1 ? $id : null;
    }

    public static function measurementId(): ?string
    {
        return self::parse(config('newsforge.google_analytics_id'));
    }

    public static function inUse(): bool
    {
        return self::measurementId() !== null;
    }

    /** The ID to put in the public <head>, or null when the tag must stay off. */
    public static function idForPublicPage(): ?string
    {
        $id = self::measurementId();

        if ($id === null || request()->routeIs('tips', 'tips.*')) {
            return null;
        }

        $granted = rescue(static fn (): bool => resolve(Consent::class)->granted(self::PURPOSE), false, report: false);

        return $granted ? $id : null;
    }
}
