<?php

declare(strict_types=1);

namespace App\Modules\Media\Data;

/**
 * An image as other modules see it, ready for a <picture>: per ratio, the
 * AVIF and WebP srcsets and a fallback, plus the newsroom's metadata in the
 * requested edition. Originals are never public (they keep EXIF and GPS);
 * a private (embargoed) image has no public URLs at all. Social previews
 * use the JPEG share crop when it exists, otherwise the WebP fallback.
 */
final readonly class MediaData
{
    /**
     * @param  array<string, list<ImageSource>>  $sources  ratio => sources
     * @param  array<string, string>  $fallbacks  ratio => URL of the middle WebP width
     */
    public function __construct(
        public int $id,
        public ?string $alt,
        public ?string $caption,
        public ?string $credit,
        public ?string $copyright,
        public ?int $width,
        public ?int $height,
        public bool $isPrivate,
        public bool $isAiGenerated,
        public array $sources,
        public array $fallbacks,
        public ?string $thumbUrl,
        public ?string $shareImageUrl = null,
        public ?int $shareImageWidth = null,
        public ?int $shareImageHeight = null,
        public ?string $shareImageType = null,
    ) {}

    /** Whether the crop's files exist (sizes are made in the background). */
    public function has(string $ratio): bool
    {
        return isset($this->fallbacks[$ratio]);
    }

    /**
     * The public URL used when a page is shared: the JPEG crop when it has
     * been generated, otherwise the wide WebP, then the card, then any other.
     * Originals stay private.
     */
    public function shareUrl(): ?string
    {
        if ($this->isPrivate) {
            return null;
        }

        if (is_string($this->shareImageUrl) && $this->shareImageUrl !== '') {
            return $this->shareImageUrl;
        }

        $url = $this->fallbacks['wide'] ?? $this->fallbacks['card'] ?? (array_first($this->fallbacks) ?? null);

        return is_string($url) && $url !== '' ? $url : null;
    }

    public function shareType(): ?string
    {
        return $this->shareUrl() === null ? null : $this->shareImageType;
    }

    public function shareWidth(): ?int
    {
        return $this->shareUrl() === null ? null : $this->shareImageWidth;
    }

    public function shareHeight(): ?int
    {
        return $this->shareUrl() === null ? null : $this->shareImageHeight;
    }
}
