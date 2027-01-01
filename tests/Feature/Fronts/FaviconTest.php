<?php

declare(strict_types=1);

it('ships the Gopalganj24 favicon and touch-icon files', function (): void {
    $png = [
        'favicon-16x16.png' => [16, 16],
        'favicon-32x32.png' => [32, 32],
        'favicon-48x48.png' => [48, 48],
        'apple-touch-icon.png' => [180, 180],
        'android-chrome-192x192.png' => [192, 192],
        'android-chrome-512x512.png' => [512, 512],
    ];

    foreach ($png as $file => [$width, $height]) {
        $path = public_path($file);
        expect($path)->toBeFile();
        $size = getimagesize($path);
        expect($size)->not->toBeFalse()
            ->and($size[0])->toBe($width)
            ->and($size[1])->toBe($height)
            ->and($size['mime'])->toBe('image/png');
    }

    expect(public_path('favicon.ico'))->toBeFile()
        ->and(filesize(public_path('favicon.ico')))->toBeGreaterThan(0)
        ->and(public_path('favicon.svg'))->toBeFile()
        ->and((string) file_get_contents(public_path('favicon.svg')))->toContain('#B42318')
        ->and((string) file_get_contents(public_path('favicon.svg')))->toContain('viewBox="0 0 512 512"')
        ->and(public_path('site.webmanifest'))->toBeFile();

    $manifest = json_decode((string) file_get_contents(public_path('site.webmanifest')), true, 512, JSON_THROW_ON_ERROR);
    expect($manifest['icons'][0]['src'])->toBe('/android-chrome-192x192.png')
        ->and($manifest['icons'][1]['src'])->toBe('/android-chrome-512x512.png')
        ->and($manifest['theme_color'])->toBe('#B42318');
});

it('links the Gopalganj24 icons from the public layout', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('<link rel="icon" href="'.asset('favicon.ico').'" sizes="any">', false)
        ->assertSee('<link rel="icon" href="'.asset('favicon.svg').'" type="image/svg+xml">', false)
        ->assertSee('<link rel="icon" type="image/png" sizes="32x32" href="'.asset('favicon-32x32.png').'">', false)
        ->assertSee('<link rel="icon" type="image/png" sizes="16x16" href="'.asset('favicon-16x16.png').'">', false)
        ->assertSee('<link rel="apple-touch-icon" href="'.asset('apple-touch-icon.png').'">', false)
        ->assertSee('<link rel="manifest" href="'.asset('site.webmanifest').'">', false)
        ->assertDontSee(asset('newsforge/favicon.ico'), false)
        ->assertDontSee(asset('newsforge/favicon.svg'), false);
});

it('links the Gopalganj24 icons from the admin sign-in layout', function (): void {
    $this->get('/admin/login')
        ->assertOk()
        ->assertSee(asset('favicon.ico'), false)
        ->assertSee(asset('favicon.svg'), false)
        ->assertSee(asset('apple-touch-icon.png'), false)
        ->assertDontSee(asset('newsforge/favicon.ico'), false);
});
