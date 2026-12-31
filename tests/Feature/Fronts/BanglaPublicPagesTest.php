<?php

declare(strict_types=1);

use App\Modules\Audience\Models\Reader;
use App\Modules\Content\Actions\AddArticleUpdate;
use App\Modules\Content\Data\UpdateKind;
use App\Modules\Listings\Actions\Publication;
use App\Modules\Listings\Models\Listing;
use Carbon\CarbonImmutable;

function banglaReader(): Reader
{
    return Reader::query()->create([
        'email' => 'pathok@example.com',
        'name' => 'পাঠক',
        'password' => 'a-long-reader-password',
        'email_verified_at' => now(),
        'locale' => 'bn',
    ]);
}

function banglaListing(string $type, array $values = []): Listing
{
    $listing = Listing::query()->create([
        'type' => $type,
        'status' => 'pending',
        'locale' => 'bn',
        'title' => match ($type) {
            'event' => 'গোপালগঞ্জের সাংস্কৃতিক সন্ধ্যা',
            'classified' => 'পুরোনো সাইকেল বিক্রি',
            default => 'স্থানীয় সংবাদদাতা চাই',
        },
        'slug' => match ($type) {
            'event' => 'gopalganj-sanskritik-sondha',
            'classified' => 'purono-saikel-bikri',
            default => 'sthaniyo-sangbaddata-chai',
        },
        'body' => 'বিজ্ঞাপনের জন্য যথেষ্ট লম্বা একটি বিবরণ।',
        'contact_name' => 'বার্তাকক্ষ',
        'contact_email' => 'listings@example.test',
        'locality' => 'গোপালগঞ্জ',
        'country' => 'BD',
        'submitted_at' => now(),
        ...match ($type) {
            'event' => ['venue' => 'শিল্পকলা একাডেমি', 'starts_at' => CarbonImmutable::now()->addDays(3)->setTime(19, 0), 'ends_at' => CarbonImmutable::now()->addDays(3)->setTime(21, 0), 'price' => 0],
            'classified' => ['offer' => 'sale', 'seller' => 'private', 'price' => 250000, 'currency' => 'RON'],
            default => ['employer' => 'গোপালগঞ্জ টাইমস', 'employment' => 'full_time', 'price' => 2000000, 'price_max' => 2500000, 'price_unit' => 'month', 'currency' => 'RON'],
        },
        ...$values,
    ]);
    resolve(Publication::class)->publish($listing);

    return $listing->refresh();
}

it('shows the eight Bangla footer pages without leftover English or Romanian', function (): void {
    enableBanglaEditions();
    $reader = banglaReader();

    $this->get('/corrections')
        ->assertOk()
        ->assertSee('<html lang="bn"', false)
        ->assertSee('সংশোধনী')
        ->assertSee('আমাদের ভুল হলে আমরা তা প্রকাশ্যে সংশোধন করি')
        ->assertSee('এখনো কোনো সংশোধনীর প্রয়োজন হয়নি।')
        ->assertDontSee('Corrections')
        ->assertDontSee('No correction has been needed yet')
        ->assertDontSee('Corecturi');

    $this->get('/events')
        ->assertOk()
        ->assertSee('অনুষ্ঠান')
        ->assertSee('আশপাশে কী হচ্ছে')
        ->assertSee('এখনো কোনো অনুষ্ঠান নেই।')
        ->assertSee('আসন্ন')
        ->assertSee('ক্যালেন্ডার')
        ->assertDontSee('Events')
        ->assertDontSee('No events coming up yet')
        ->assertDontSee('Evenimente');

    $this->get('/classifieds')
        ->assertOk()
        ->assertSee('বিজ্ঞাপন')
        ->assertSee('কাছের মানুষদের সঙ্গে কিনুন')
        ->assertSee('এখনো কোনো বিজ্ঞাপন নেই।')
        ->assertDontSee('Classifieds')
        ->assertDontSee('No ads yet')
        ->assertDontSee('Anunțuri');

    $this->get('/jobs')
        ->assertOk()
        ->assertSee('চাকরি')
        ->assertSee('আশপাশের নিয়োগকর্তাদের চাকরি।')
        ->assertSee('এখনো কোনো চাকরির বিজ্ঞাপন নেই।')
        ->assertDontSee('Jobs')
        ->assertDontSee('No jobs posted yet')
        ->assertDontSee('Joburi');

    $this->get('/tips')
        ->assertOk()
        ->assertSee('গোপনে তথ্য দিন')
        ->assertSee('আপনাকে আমরা যেভাবে রক্ষা করি')
        ->assertSee('আপনি যা জানাতে চান')
        ->assertSee('তথ্য পাঠান')
        ->assertDontSee('Send us a tip')
        ->assertDontSee('Send the tip')
        ->assertDontSee('Trimite-ne un pont');

    $this->get('/questions')
        ->assertOk()
        ->assertSee('বার্তাকক্ষকে প্রশ্ন করুন')
        ->assertSee('আপনার প্রশ্ন')
        ->assertSee('প্রশ্ন পাঠান')
        ->assertDontSee('Ask the newsroom')
        ->assertDontSee('Send the question')
        ->assertDontSee('Întreabă redacția');

    $this->actingAs($reader, 'reader')->get('/send-photos')
        ->assertOk()
        ->assertSee('ছবি বা ভিডিও পাঠান')
        ->assertSee('এতে কী দেখা যাচ্ছে?')
        ->assertSee('বার্তাকক্ষে পাঠান')
        ->assertDontSee('Send us photos or video')
        ->assertDontSee('Send to the newsroom')
        ->assertDontSee('Trimite-ne fotografii');

    $this->get('/cookies')
        ->assertOk()
        ->assertSee('কুকি সেটিংস')
        ->assertSee('প্রয়োজনীয়')
        ->assertSee('সব প্রত্যাখ্যান')
        ->assertSee('সব গ্রহণ')
        ->assertSee('পছন্দ সংরক্ষণ করুন')
        ->assertDontSee('Cookie settings')
        ->assertDontSee('Refuse all')
        ->assertDontSee('Save my choice')
        ->assertDontSee('Setări cookie');
});

it('shows the Bangla cookie banner and related public pages', function (): void {
    enableBanglaEditions();

    $this->get('/')
        ->assertOk()
        ->assertSee('কুকি প্রসঙ্গে')
        ->assertSee('সব প্রত্যাখ্যান')
        ->assertSee('প্রতিটি ধরন কী বোঝায়')
        ->assertDontSee('Cookies, briefly')
        ->assertDontSee('What each category means')
        ->assertDontSee('Cookie-uri, pe scurt');

    $this->get('/search')
        ->assertOk()
        ->assertSee('খুঁজুন')
        ->assertSee('আর্কাইভে খুঁজুন')
        ->assertSee('ফিল্টার')
        ->assertDontSee('Search the archive')
        ->assertDontSee('Filters');

    $this->get('/newsletters')
        ->assertOk()
        ->assertSee('নিউজলেটার')
        ->assertSee('এখনো কোনো নিউজলেটার নেই।')
        ->assertDontSee('Choose what you want to receive')
        ->assertDontSee('No newsletters yet');
});

it('prints Bangla listing labels, filters and digits on a published event', function (): void {
    enableBanglaEditions();
    banglaListing('event');

    $html = (string) $this->get('/events')->assertOk()
        ->assertSee('গোপালগঞ্জের সাংস্কৃতিক সন্ধ্যা')
        ->assertSee('প্রবেশ ফ্রি')
        ->assertDontSee('Free entry')
        ->getContent();

    expect($html)->toContain('২১:০০')
        ->and($html)->not->toContain('21:00');

    $this->get('/events?month='.now()->format('Y-m'))
        ->assertOk()
        ->assertSee('আগের মাস')
        ->assertSee('পরের মাস')
        ->assertDontSee('Previous month');
});

it('shows Bangla copy on listing submission forms and a short question error', function (): void {
    enableBanglaEditions();
    $reader = banglaReader();

    $this->actingAs($reader, 'reader')->get('/account/listings/new/event')
        ->assertOk()
        ->assertSee('অনুষ্ঠান যোগ করুন')
        ->assertSee('শিরোনাম')
        ->assertSee('অনুমোদনের জন্য পাঠান')
        ->assertDontSee('Add an event')
        ->assertDontSee('Send for approval');

    $this->from('/questions')
        ->post('/questions', ['question' => 'ছোট'])
        ->assertRedirect('/questions')
        ->assertSessionHasErrors('question', null, 'question');

    $error = (string) session('errors')->getBag('question')->first('question');
    expect($error)->toContain('প্রশ্ন')
        ->and($error)->not->toContain('question');

    $this->from('/questions')
        ->followingRedirects()
        ->post('/questions', ['question' => 'ছোট'])
        ->assertSee('১০')
        ->assertDontSee('কমপক্ষে 10');
});

it('pages the Bangla corrections list with Bangla digits', function (): void {
    enableBanglaEditions();
    $admin = adminUser();

    foreach (range(1, 31) as $i) {
        $story = publishedArticle([
            'locale' => 'bn',
            'headline' => "সংশোধনের খবর {$i}",
            'slug' => "songshodhon-khobor-{$i}",
        ]);
        resolve(AddArticleUpdate::class)->handle($story, UpdateKind::Correction, "নোট {$i}", $admin->id);
        $this->travel(1)->minutes();
    }

    $this->get('/corrections?page=2')
        ->assertOk()
        ->assertSee('পাতা ২ / ২')
        ->assertSee('নতুন খবর')
        ->assertDontSee('Page 2 of 2')
        ->assertDontSee('Newer');
});

it('keeps the English footer pages in English', function (): void {
    enableBanglaEditions();

    $this->get('/en/corrections')
        ->assertOk()
        ->assertSee('Corrections')
        ->assertDontSee('সংশোধনী');

    $this->get('/en/events')
        ->assertOk()
        ->assertSee('Events')
        ->assertDontSee('অনুষ্ঠান');

    $this->get('/en/questions')
        ->assertOk()
        ->assertSee('Ask the newsroom')
        ->assertDontSee('বার্তাকক্ষকে প্রশ্ন করুন');

    $this->get('/en/cookies')
        ->assertOk()
        ->assertSee('Cookie settings')
        ->assertDontSee('কুকি সেটিংস');

    $this->get('/cookies')
        ->assertOk()
        ->assertSee('কুকি সেটিংস')
        ->assertDontSee('Cookie settings');
});
