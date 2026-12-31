<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Support;

use App\Modules\Fronts\Data\Section;
use App\Modules\Media\Data\MediaData;

/**
 * The picture a front page offers when it is shared: the first public lead
 * photo on the page, lead story first.
 */
final class FrontShareImage
{
    /**
     * @param  array{sections: list<Section>, media: array<int, MediaData>}  $front
     */
    public static function url(array $front): ?string
    {
        foreach ($front['sections'] as $section) {
            foreach ([...$section->stories, ...$section->rail] as $story) {
                $media = $story->leadMediaId === null ? null : ($front['media'][$story->leadMediaId] ?? null);

                if ($media instanceof MediaData) {
                    $url = $media->shareUrl();

                    if ($url !== null) {
                        return $url;
                    }
                }
            }
        }

        return null;
    }
}
