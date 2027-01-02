<?php

declare(strict_types=1);

namespace App\Modules\Media\Console;

use App\Modules\Media\Support\Ratios;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Spatie\MediaLibrary\Conversions\Conversion;
use Spatie\MediaLibrary\Conversions\ConversionCollection;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

#[Description('Generate the JPEG share crop used in og:image and twitter:image; safe to stop and run again')]
#[Signature('media:share-conversions {--force : Recreate the JPEG even when it already exists}')]
final class ShareConversionsCommand extends Command
{
    public function handle(FileManipulator $files): int
    {
        $force = (bool) $this->option('force');
        $made = 0;
        $skipped = 0;
        $failed = 0;

        foreach (Media::query()->orderBy('id')->lazy() as $media) {
            if (! $this->registersShare($media)) {
                continue;
            }

            if (! $force && $media->hasGeneratedConversion(Ratios::SHARE)) {
                $skipped++;

                continue;
            }

            try {
                $files->createDerivedFiles($media, [Ratios::SHARE], onlyMissing: ! $force);
                $made++;
            } catch (Throwable $exception) {
                $failed++;
                $this->components->warn(sprintf('Media %d: %s', $media->id, $exception->getMessage()));
            }
        }

        $this->components->info(sprintf('%d share crop(s) queued or generated, %d already present, %d failed.', $made, $skipped, $failed));

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function registersShare(Media $media): bool
    {
        return ConversionCollection::createForMedia($media)
            ->contains(static fn (Conversion $conversion): bool => $conversion->getName() === Ratios::SHARE);
    }
}
