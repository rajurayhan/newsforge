<?php

declare(strict_types=1);

use App\Modules\Audience\Models\Reader;

it('shows the Bangla reader sign-in page without leftover English', function (): void {
    enableBanglaEditions();

    $this->get('/account/sign-in')
        ->assertOk()
        ->assertSee('<html lang="bn"', false)
        ->assertSee('সাইন ইন')
        ->assertSee('সাইন-ইন লিংক পাঠান')
        ->assertSee('ইমেইল ঠিকানা')
        ->assertSee('পাসওয়ার্ড')
        ->assertSee('পাসওয়ার্ড দিয়ে সাইন ইন')
        ->assertSee('এই ডিভাইসে সাইন ইন রাখুন')
        ->assertSee('পাসওয়ার্ড ভুলে গেছেন?')
        ->assertSee('অ্যাকাউন্ট নেই?')
        ->assertSee('লিংক খুললেই অ্যাকাউন্ট তৈরি হয়')
        ->assertSee('noindex, nofollow', false)
        ->assertDontSee('E-mail address')
        ->assertDontSee('Sign in with a password')
        ->assertDontSee('Keep me signed in on this device')
        ->assertDontSee('Forgot your password?')
        ->assertDontSee('The account is made when you open the link')
        ->assertDontSee('E-mail me a sign-in link');
});

it('shows Bangla copy on the related reader account pages', function (): void {
    enableBanglaEditions();

    $this->get('/account/register')
        ->assertOk()
        ->assertSee('অ্যাকাউন্ট খুলুন')
        ->assertSee('অ্যাকাউন্ট খোলা ফ্রি, কার্ড লাগে না')
        ->assertSee('নাম')
        ->assertSee('কমপক্ষে ১০ অক্ষর')
        ->assertSee('শর্তাবলি')
        ->assertDontSee('The account is free and needs no card')
        ->assertDontSee('Create an account')
        ->assertDontSee('At least 10 characters');

    $this->get('/account/forgot-password')
        ->assertOk()
        ->assertSee('নতুন পাসওয়ার্ড')
        ->assertSee('অ্যাকাউন্টের ইমেইল ঠিকানা লিখুন')
        ->assertSee('সাইন ইনে ফিরে যান')
        ->assertDontSee('New password')
        ->assertDontSee('Enter your account')
        ->assertDontSee('Back to sign in');
});

it('explains a failed Bangla sign-in in Bangla', function (): void {
    enableBanglaEditions();
    Reader::query()->create(['email' => 'pathok@example.com', 'name' => 'পাঠক', 'password' => 'a-long-reader-password', 'locale' => 'bn']);

    $this->from('/account/sign-in')
        ->post('/account/sign-in', ['email' => 'pathok@example.com', 'password' => 'wrong-password-here', 'form' => 'password'])
        ->assertRedirect('/account/sign-in')
        ->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toBe('ঠিকানা ও পাসওয়ার্ড মিলছে না। ইমেইল লিংক দিয়েও সাইন ইন করতে পারেন।');

    $this->from('/account/sign-in')
        ->post('/account/sign-in', ['email' => 'not-an-email', 'password' => 'a-long-reader-password', 'form' => 'password'])
        ->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toContain('ইমেইল ঠিকানা')
        ->and(session('errors')->first('email'))->not->toContain('must be a valid email');
});

it('keeps the English reader sign-in page in English', function (): void {
    enableBanglaEditions();

    $this->get('/en/account/sign-in')
        ->assertOk()
        ->assertSee('<html lang="en"', false)
        ->assertSee('Sign in')
        ->assertSee('E-mail address')
        ->assertSee('E-mail me a sign-in link')
        ->assertDontSee('সাইন-ইন লিংক পাঠান');
});
