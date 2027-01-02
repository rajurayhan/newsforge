<?php

declare(strict_types=1);

use App\Modules\Media\Actions\UploadMedia;
use App\Modules\Media\Contracts\MediaLibrary;
use App\Modules\Platform\Settings\NewsroomSettings;
use App\Modules\Taxonomy\Actions\SaveCategory;
use App\Modules\Taxonomy\Models\Category;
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

it('uses the site share card on the homepage, not the lead story photo', function (): void {
    resolve(NewsroomSettings::class)->fill([
        'name' => 'Gazeta Deltei',
        'tagline' => ['ro' => 'Știri din Deltă'],
    ])->save();

    $item = resolve(UploadMedia::class)->handle(sharePhoto());
    $article = publishedArticle(['lead_media_id' => $item->id, 'headline' => 'Prima știre cu imagine', 'slug' => 'prima-stire-cu-imagine']);
    $share = resolve(MediaLibrary::class)->find($item->id)?->shareUrl();
    $card = asset('images/og-default.png');

    expect($share)->toBeString()->not->toBeEmpty()->toContain('-og.jpg')->not->toContain('webp');

    $this->get('/')
        ->assertOk()
        ->assertSee('<title>Gazeta Deltei | Știri din Deltă</title>', false)
        ->assertSee('<meta property="og:title" content="Gazeta Deltei | Știri din Deltă">', false)
        ->assertSee('<meta name="description" content="'.__('fronts.home_description').'">', false)
        ->assertSee('<meta property="og:description" content="'.__('fronts.home_description').'">', false)
        ->assertSee('<meta property="og:image" content="'.$card.'">', false)
        ->assertDontSee('<meta property="og:image" content="'.$share.'">', false)
        ->assertSee('<meta property="og:image:type" content="image/png">', false)
        ->assertSee('<meta property="og:image:width" content="1200">', false)
        ->assertSee('<meta property="og:image:height" content="630">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
        ->assertSee('<meta name="twitter:image" content="'.$card.'">', false);

    $this->get('/'.$article->slug)
        ->assertOk()
        ->assertSee('<meta property="og:image" content="'.$share.'">', false)
        ->assertDontSee('<meta property="og:image" content="'.$card.'">', false)
        ->assertSee('<meta property="og:image:type" content="image/jpeg">', false)
        ->assertSee('<meta property="og:image:width" content="1200">', false)
        ->assertSee('<meta property="og:image:height" content="630">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
        ->assertSee('<meta name="twitter:image" content="'.$share.'">', false)
        ->assertSee('type="image/avif"', false)
        ->assertSee('type="image/webp"', false)
        ->assertSee('<picture class="nf-picture nf-picture--wide">', false);

    $section = resolve(SaveCategory::class)->handle(new Category, ['parent_id' => null, 'name' => ['ro' => 'Delta']]);
    $article->update(['category_id' => $section->id]);

    $this->get('/delta')
        ->assertOk()
        ->assertSee('<meta property="og:image" content="'.$share.'">', false)
        ->assertSee('<meta property="og:image:type" content="image/jpeg">', false)
        ->assertSee('<meta name="twitter:image" content="'.$share.'">', false);
});

it('keeps a story share card on WebP until the JPEG conversion exists', function (): void {
    $item = resolve(UploadMedia::class)->handle(sharePhoto());
    $article = publishedArticle(['lead_media_id' => $item->id, 'headline' => 'Știre fără JPEG încă', 'slug' => 'stire-fara-jpeg-inca']);
    $file = $item->file();
    $generated = $file?->generated_conversions ?? [];
    unset($generated['og']);
    $file?->forceFill(['generated_conversions' => $generated])->save();
    $share = resolve(MediaLibrary::class)->find($item->id)?->shareUrl();

    expect($share)->toBeString()->toContain('webp');

    $this->get('/'.$article->slug)
        ->assertOk()
        ->assertSee('<meta property="og:image" content="'.$share.'">', false)
        ->assertSee('<meta property="og:image:type" content="image/webp">', false)
        ->assertSee('<meta name="twitter:image" content="'.$share.'">', false)
        ->assertSee('type="image/avif"', false)
        ->assertSee('type="image/webp"', false);
});

it('falls back to the site share card when a page has no picture of its own', function (): void {
    Storage::disk('public')->put('newsroom/logo.png', 'logo');
    resolve(NewsroomSettings::class)->fill(['name' => 'Gazeta Deltei', 'logo_path' => 'newsroom/logo.png'])->save();
    $logo = resolve(NewsroomSettings::class)->logo_path;
    $logoUrl = Storage::disk('public')->url((string) $logo);
    $card = asset('images/og-default.png');

    $section = resolve(SaveCategory::class)->handle(new Category, ['parent_id' => null, 'name' => ['ro' => 'Delta']]);
    publishedArticle(['headline' => 'Știre fără imagine', 'slug' => 'stire-fara-imagine', 'category_id' => $section->id]);

    $this->get('/')
        ->assertOk()
        ->assertSee('<meta property="og:image" content="'.$card.'">', false)
        ->assertDontSee('<meta property="og:image" content="'.$logoUrl.'">', false)
        ->assertSee('<meta property="og:image:type" content="image/png">', false)
        ->assertSee('<meta property="og:image:width" content="1200">', false)
        ->assertSee('<meta property="og:image:height" content="630">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);

    $this->get('/stire-fara-imagine')
        ->assertOk()
        ->assertSee('<meta property="og:image" content="'.$card.'">', false)
        ->assertDontSee('<meta property="og:image" content="'.$logoUrl.'">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);

    $this->get('/delta')
        ->assertOk()
        ->assertSee('<meta property="og:image" content="'.$card.'">', false)
        ->assertSee('<meta property="og:image:width" content="1200">', false)
        ->assertSee('<meta property="og:image:height" content="630">', false);
});
