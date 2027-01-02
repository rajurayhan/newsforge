<?php

declare(strict_types=1);

namespace App\Modules\Listings\Support;

use App\Modules\Listings\Models\Listing;
use App\Modules\Platform\Contracts\MediaDisks;
use App\Support\Bangla;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A listing's photos: the original on the private disk (it keeps EXIF and
 * GPS), the sizes re-encoded as WebP on the public one, and a JPEG crop
 * for social previews.
 */
final readonly class Photos
{
    public function __construct(private MediaDisks $disks) {}

    /** @param array<array-key, mixed> $files */
    public function add(Listing $listing, array $files): void
    {
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $extension = match ($file->getMimeType()) {
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => 'jpg',
            };
            $name = Str::limit(Bangla::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)), 80, '') ?: 'foto';

            $listing->addMedia($file)->usingName($name)->usingFileName($name.'.'.$extension)
                ->storingConversionsOnDisk($this->disks->publicDisk())
                ->toMediaCollection(Listing::PHOTOS, $this->disks->privateDisk());
        }
    }

    /** @param array<array-key, mixed> $ids media ids of this listing to drop */
    public function remove(Listing $listing, array $ids): void
    {
        $ids = array_map(intval(...), array_filter($ids, is_numeric(...)));

        foreach ($listing->getMedia(Listing::PHOTOS) as $media) {
            if (in_array($media->id, $ids, true)) {
                $media->delete();
            }
        }
    }

    /** @return list<array{id: int, thumb: string|null, card: string|null, large: string|null, share: string|null, share_type: string|null, share_width: int|null, share_height: int|null}> */
    public static function of(Listing $listing): array
    {
        return array_values($listing->getMedia(Listing::PHOTOS)->map(static function (Media $media): array {
            $jpeg = $media->hasGeneratedConversion('og');
            $large = $media->hasGeneratedConversion('large') ? $media->getUrl('large') : null;
            $card = $media->hasGeneratedConversion('card') ? $media->getUrl('card') : null;

            return [
                'id' => $media->id,
                'thumb' => $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : null,
                'card' => $card,
                'large' => $large,
                'share' => $jpeg ? $media->getUrl('og') : ($large ?? $card),
                'share_type' => $jpeg ? 'image/jpeg' : (($large ?? $card) !== null ? 'image/webp' : null),
                'share_width' => $jpeg ? 1200 : null,
                'share_height' => $jpeg ? 630 : null,
            ];
        })->all());
    }
}
