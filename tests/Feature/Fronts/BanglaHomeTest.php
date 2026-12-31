<?php

declare(strict_types=1);

use App\Modules\Content\Models\Article;
use App\Modules\Media\Actions\UploadMedia;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Actions\SaveCategory;
use App\Modules\Taxonomy\Models\Category;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

function enableBanglaEditions(): void
{
    config(['newsforge.editions.locales' => ['ro', 'en', 'bn']]);
    enableEditions('bn', 'en');
}

function banglaPhoto(): UploadedFile
{
    $image = imagecreatetruecolor(1200, 800);
    imagefill($image, 0, 0, (int) imagecolorallocate($image, 30, 110, 100));
    $path = tempnam(sys_get_temp_dir(), 'nf').'.jpg';
    imagejpeg($image, $path, 80);

    return new UploadedFile($path, 'gopalganj.jpg', 'image/jpeg', null, true);
}

it('shows Bangla front-page labels instead of leftover English', function (): void {
    enableBanglaEditions();

    $section = resolve(SaveCategory::class)->handle(new Category, ['parent_id' => null, 'name' => ['bn' => 'গোপালগঞ্জ']]);
    $photo = resolve(UploadMedia::class)->handle(banglaPhoto());
    $oldest = [];

    foreach (range(1, 28) as $i) {
        $story = publishedArticle([
            'locale' => 'bn',
            'headline' => "গোপালগঞ্জের খবর {$i}",
            'slug' => "gopalganj-khobor-{$i}",
            'category_id' => $section->id,
            'lead_media_id' => $photo->id,
        ]);
        if ($i <= 5) {
            $oldest[] = $story;
        }
        $this->travel(1)->minutes();
    }

    publishedArticle([
        'locale' => 'bn',
        'headline' => 'একটি মতামত',
        'slug' => 'ekti-motamot',
        'genre' => 'opinion',
        'category_id' => $section->id,
    ]);

    foreach ($oldest as $story) {
        expect($story)->toBeInstanceOf(Article::class);
        DB::table('page_views')->insert(['article_id' => $story->id, 'day' => today()->toDateString(), 'locale' => 'bn', 'views' => 40]);
    }
    $this->artisan('analytics:most-read')->assertSuccessful();

    $this->get('/')
        ->assertOk()
        ->assertSee('<html lang="bn"', false)
        ->assertSee('আরও খবর')
        ->assertSee('সর্বাধিক পঠিত')
        ->assertSee('গোপালগঞ্জ-এর সব খবর')
        ->assertSee('>BN</a>', false)
        ->assertSee('>EN</a>', false)
        ->assertDontSee('More news')
        ->assertDontSee('Most read')
        ->assertDontSee('All stories in');

    expect(resolve(Editions::class)->default())->toBe('bn');
});
