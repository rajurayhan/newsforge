<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Support;

/**
 * Google Analytics 4 on the public site. The Measurement ID comes from the
 * environment; gtag.js is rendered whenever that ID is set, except on
 * sign-in pages and the confidential tip page.
 */
final class GoogleAnalytics
{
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

    /** The ID to put in the public <head>, or null when the tag must stay off. */
    public static function idForPublicPage(): ?string
    {
        $id = self::measurementId();

        if ($id === null || request()->routeIs(
            'tips',
            'tips.*',
            'readers.login.*',
            'readers.register.*',
            'readers.forgot.*',
            'readers.reset.*',
            'readers.link.*',
            'readers.verify.*',
            'readers.social.*',
        )) {
            return null;
        }

        return $id;
    }
}
