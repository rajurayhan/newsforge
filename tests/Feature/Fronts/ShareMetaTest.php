<?php

declare(strict_types=1);

use App\Modules\Media\Actions\UploadMedia;
use App\Modules\Media\Contracts\MediaLibrary;
use App\Modules\Platform\Settings\NewsroomSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function sharePhoto(): UploadedFile
{
    $image = imagecreatetruecolor(1200, 800);
    imagefill($image, 0, 0, (int) imagecolorallocate($image, 20, 90, 80));
    $path = tempnam(sys_get_temp_dir(), 'nf').'.jpg';
    imagejpeg($image, $path, 80);

    return new UploadedFile($path, 'lead.jpg', 'image/jpeg', null, true);
}

it('uses the lead story photo as the homepage share image', function (): void {
    $item = resolve(UploadMedia::class)->handle(sharePhoto());
    $article = publishedArticle(['lead_media_id' => $item->id, 'headline' => 'Prima știre cu imagine', 'slug' => 'prima-stire-cu-imagine']);
    $share = resolve(MediaLibrary::class)->find($item->id)?->shareUrl();

    expect($share)->toBeString()->not->toBeEmpty();

    $this->get('/')
        ->assertOk()
        ->assertSee('<meta property="og:image" content="'.$share.'">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
        ->assertSee('<meta property="og:title"', false);

    $this->get('/'.$article->slug)
        ->assertOk()
        ->assertSee('<meta property="og:image" content="'.$share.'">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
});

it('falls back to the newsroom logo when a page has no picture of its own', function (): void {
    Storage::disk('public')->put('newsroom/logo.png', 'logo');
    resolve(NewsroomSettings::class)->fill(['name' => 'Gazeta Deltei', 'logo_path' => 'newsroom/logo.png'])->save();
    $logo = resolve(NewsroomSettings::class)->logo_path;
    $logoUrl = Storage::disk('public')->url((string) $logo);

    publishedArticle(['headline' => 'Știre fără imagine', 'slug' => 'stire-fara-imagine']);

    $this->get('/')
        ->assertOk()
        ->assertSee('<meta property="og:image" content="'.$logoUrl.'">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);

    $this->get('/stire-fara-imagine')
        ->assertOk()
        ->assertSee('<meta property="og:image" content="'.$logoUrl.'">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
});
