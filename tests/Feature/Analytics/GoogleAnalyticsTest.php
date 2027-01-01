<?php

declare(strict_types=1);

use App\Modules\Analytics\Support\GoogleAnalytics;
use App\Modules\Platform\Consent\CookieConsent;

/*
| Google Analytics 4: the public site loads gtag.js only when a Measurement ID
| is configured and the reader agreed to tracking. Admin, sign-in and the tip
| page never load it. The Content-Security-Policy does not name script hosts,
| so it does not block Google's tag.
*/
function withGoogleAnalyticsConsent(): void
{
    test()->withCookie(CookieConsent::COOKIE, 'v1:'.GoogleAnalytics::PURPOSE);
}

it('omits the GA4 snippet on public pages when no Measurement ID is configured', function (): void {
    config(['newsforge.google_analytics_id' => null]);

    $this->get('/')->assertOk()
        ->assertDontSee('googletagmanager', false)
        ->assertDontSee('gtag(', false);
});

it('omits the GA4 snippet until the reader agrees to tracking', function (): void {
    config(['newsforge.google_analytics_id' => 'G-TEST123456']);

    $this->get('/')->assertOk()
        ->assertSee('Google Analytics')
        ->assertDontSee('googletagmanager', false)
        ->assertDontSee("gtag('config'", false);
});

it('renders the GA4 gtag.js snippet on public pages when configured and the reader agreed', function (): void {
    config(['newsforge.google_analytics_id' => '  G-TEST123456  ']);
    withGoogleAnalyticsConsent();

    $this->get('/')->assertOk()
        ->assertSee('https://www.googletagmanager.com/gtag/js?id=G-TEST123456', false)
        ->assertSee('window.dataLayer = window.dataLayer || [];', false)
        ->assertSee('function gtag(){dataLayer.push(arguments);}', false)
        ->assertSee("gtag('js', new Date());", false)
        ->assertSee('gtag(\'config\', "G-TEST123456");', false);
});

it('does not render the GA4 snippet on admin or sign-in pages even when configured', function (): void {
    config(['newsforge.google_analytics_id' => 'G-TEST123456']);
    withGoogleAnalyticsConsent();

    $this->get('/admin/login')->assertOk()
        ->assertDontSee('googletagmanager', false)
        ->assertDontSee('G-TEST123456', false);

    $this->actingAs(adminUser())->get('/admin')->assertOk()
        ->assertDontSee('googletagmanager', false)
        ->assertDontSee('G-TEST123456', false);
});

it('does not render the GA4 snippet on the tip page even when configured', function (): void {
    config(['newsforge.google_analytics_id' => 'G-TEST123456']);
    withGoogleAnalyticsConsent();

    $this->get('/ponturi')->assertOk()
        ->assertDontSee('googletagmanager', false)
        ->assertDontSee('G-TEST123456', false);
});

it('ignores a Measurement ID that is not a GA4 id', function (): void {
    config(['newsforge.google_analytics_id' => 'G-TEST<script>alert(1)</script>']);
    withGoogleAnalyticsConsent();

    $this->get('/')->assertOk()
        ->assertDontSee('googletagmanager', false)
        ->assertDontSee('alert(1)', false);
});

it('sends a Content-Security-Policy that does not block GA4', function (): void {
    config(['newsforge.google_analytics_id' => 'G-TEST123456']);
    withGoogleAnalyticsConsent();

    $response = $this->get('/');
    $csp = (string) $response->headers->get('Content-Security-Policy');

    $response->assertOk()->assertSee('https://www.googletagmanager.com/gtag/js?id=G-TEST123456', false);

    expect($csp)->toContain("frame-ancestors 'self'")
        ->and($csp)->toContain("base-uri 'self'")
        ->and($csp)->toContain("object-src 'none'")
        ->and($csp)->not->toContain('script-src')
        ->and($csp)->not->toContain('connect-src')
        ->and($csp)->not->toContain('googletagmanager')
        ->and($csp)->not->toContain('google-analytics');
});
