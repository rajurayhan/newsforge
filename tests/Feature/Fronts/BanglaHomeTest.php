<?php

declare(strict_types=1);

use App\Modules\Content\Models\Article;
use App\Modules\Media\Actions\UploadMedia;
use App\Modules\Media\Contracts\MediaLibrary;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Settings\NewsroomSettings;
use App\Modules\Taxonomy\Actions\SaveCategory;
use App\Modules\Taxonomy\Models\Category;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Enough stories that the lead block cannot swallow the most-read list.
 * The oldest eight carry the views, so they stay unused until Most read.
 */
function seedMostReadFront(string $locale, string $headline, string $slug): void
{
    $stories = [];

    foreach (range(1, 20) as $i) {
        $stories[] = publishedArticle([
            'locale' => $locale,
            'headline' => "{$headline} {$i}",
            'slug' => "{$slug}-{$i}",
        ]);
        test()->travel(1)->minutes();
    }

    foreach (array_slice($stories, 0, 8) as $index => $story) {
        DB::table('page_views')->insert([
            'article_id' => $story->id,
            'day' => today()->toDateString(),
            'locale' => $locale,
            'views' => 80 - $index,
        ]);
    }

    test()->artisan('analytics:most-read')->assertSuccessful();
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

it('prints Most read ranks in Bangla digits on the Bangla homepage', function (): void {
    enableBanglaEditions();
    seedMostReadFront('bn', 'সর্বাধিক পঠিত খবর', 'sorbadhik-pathito');

    $html = (string) $this->get('/')->assertOk()->assertSee('সর্বাধিক পঠিত')->getContent();

    expect($html)->toContain('<ol class="nf-ranked">')
        ->and($html)->toContain('<span class="nf-ranked__n" aria-hidden="true">১</span>')
        ->and($html)->toContain('<span class="nf-ranked__n" aria-hidden="true">২</span>')
        ->and($html)->toContain('<span class="nf-ranked__n" aria-hidden="true">৩</span>')
        ->and($html)->not->toContain('<span class="nf-ranked__n" aria-hidden="true">1</span>');
});

it('keeps Most read ranks in Western digits on the Romanian homepage', function (): void {
    seedMostReadFront('ro', 'Cea mai citită știre', 'cea-mai-citita');

    $this->get('/')
        ->assertOk()
        ->assertSee('Cele mai citite')
        ->assertSee('<span class="nf-ranked__n" aria-hidden="true">1</span>', false)
        ->assertSee('<span class="nf-ranked__n" aria-hidden="true">2</span>', false)
        ->assertDontSee('<span class="nf-ranked__n" aria-hidden="true">১</span>', false);
});

it('shares the Bangla homepage with the site card, title and portal description', function (): void {
    enableBanglaEditions();
    resolve(NewsroomSettings::class)->fill([
        'name' => 'গোপালগঞ্জ২৪.কম',
        'tagline' => ['bn' => 'সত্যের পথে, গোপালগঞ্জের কণ্ঠ', 'en' => 'On the path of truth, the voice of Gopalganj'],
    ])->save();

    $photo = resolve(UploadMedia::class)->handle(banglaPhoto());
    $article = publishedArticle([
        'locale' => 'bn',
        'headline' => 'গোপালগঞ্জের খবর',
        'slug' => 'gopalganj-khobor',
        'lead_media_id' => $photo->id,
    ]);
    $share = resolve(MediaLibrary::class)->find($photo->id)?->shareUrl();
    $card = asset('images/og-default.png');
    $description = 'গোপালগঞ্জ জেলার সর্বশেষ সংবাদ, জাতীয় খবর, কৃষি ও অর্থনীতি, শিক্ষা ও সমাজ, খেলাধুলা এবং মতামত পড়তে ভিজিট করুন গোপালগঞ্জ২৪.কম।';

    expect($share)->toBeString()->not->toBeEmpty()->toContain('-og.jpg')->not->toContain('webp');

    $this->get('/')
        ->assertOk()
        ->assertSee('<title>গোপালগঞ্জ২৪.কম | সত্যের পথে, গোপালগঞ্জের কণ্ঠ</title>', false)
        ->assertSee('<meta property="og:title" content="গোপালগঞ্জ২৪.কম | সত্যের পথে, গোপালগঞ্জের কণ্ঠ">', false)
        ->assertSee('<meta name="description" content="'.$description.'">', false)
        ->assertSee('<meta property="og:description" content="'.$description.'">', false)
        ->assertSee('<meta property="og:image" content="'.$card.'">', false)
        ->assertDontSee('<meta property="og:image" content="'.$share.'">', false)
        ->assertSee('<meta property="og:image:type" content="image/png">', false)
        ->assertSee('<meta property="og:image:width" content="1200">', false)
        ->assertSee('<meta property="og:image:height" content="630">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);

    $this->get('/'.$article->slug)
        ->assertOk()
        ->assertSee('<meta property="og:image" content="'.$share.'">', false)
        ->assertDontSee('<meta property="og:image" content="'.$card.'">', false)
        ->assertSee('<meta property="og:image:type" content="image/jpeg">', false)
        ->assertSee('<meta name="twitter:image" content="'.$share.'">', false);
});

it('keeps Most read ranks in Western digits on the English homepage', function (): void {
    enableBanglaEditions();
    seedMostReadFront('en', 'Most read story', 'most-read-story');

    $this->get('/en')
        ->assertOk()
        ->assertSee('Most read')
        ->assertSee('<span class="nf-ranked__n" aria-hidden="true">1</span>', false)
        ->assertSee('<span class="nf-ranked__n" aria-hidden="true">2</span>', false)
        ->assertDontSee('<span class="nf-ranked__n" aria-hidden="true">১</span>', false);
});
