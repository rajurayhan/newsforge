<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Support;

use App\Modules\Fronts\Data\Section;
use App\Modules\Media\Data\MediaData;

/**
 * The picture a front page offers when it is shared: the first public lead
 * photo on the page, lead story first. Pages without a picture of their own
 * use the site's default share card.
 */
final class FrontShareImage
{
    public const string DEFAULT_PATH = 'images/og-default.png';

    public const int WIDTH = 1200;

    public const int HEIGHT = 630;

    /** The 1200×630 site card used when a page has no picture of its own. */
    public static function defaultUrl(): string
    {
        return asset(self::DEFAULT_PATH);
    }

    public static function isDefault(?string $url): bool
    {
        return is_string($url) && $url !== '' && ($url === self::defaultUrl() || str_ends_with($url, '/'.self::DEFAULT_PATH));
    }

    public static function fallback(?string $url): string
    {
        return is_string($url) && $url !== '' ? $url : self::defaultUrl();
    }

    public static function type(?string $url): ?string
    {
        if (! is_string($url) || $url === '') {
            return null;
        }

        $path = strtolower((string) parse_url($url, PHP_URL_PATH));

        return match (true) {
            str_ends_with($path, '.png') => 'image/png',
            str_ends_with($path, '.jpg'), str_ends_with($path, '.jpeg') => 'image/jpeg',
            str_ends_with($path, '.webp') => 'image/webp',
            str_ends_with($path, '.gif') => 'image/gif',
            default => null,
        };
    }

    /**
     * @param  array{sections: list<Section>, media: array<int, MediaData>}  $front
     */
    public static function url(array $front): ?string
    {
        return self::media($front)?->shareUrl();
    }

    /**
     * @param  array{sections: list<Section>, media: array<int, MediaData>}  $front
     */
    public static function media(array $front): ?MediaData
    {
        foreach ($front['sections'] as $section) {
            foreach ([...$section->stories, ...$section->rail] as $story) {
                $media = $story->leadMediaId === null ? null : ($front['media'][$story->leadMediaId] ?? null);

                if ($media instanceof MediaData && $media->shareUrl() !== null) {
                    return $media;
                }
            }
        }

        return null;
    }
}
