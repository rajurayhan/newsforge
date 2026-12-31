<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;
use Normalizer;

/**
 * Bangla text: readable Latin addresses from Bangla headlines, one spelling
 * for search (য় typed as one character or two finds the same story), and
 * Bangla digits for dates and counts.
 */
final class Bangla
{
    private const array DIGITS = ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯'];

    /** Carbon's short month names, in full. */
    private const array MONTHS = ['জানু' => 'জানুয়ারি', 'ফেব' => 'ফেব্রুয়ারি', 'জুল' => 'জুলাই', 'আগ' => 'আগস্ট', 'সেপ' => 'সেপ্টেম্বর', 'সেপ্ট' => 'সেপ্টেম্বর', 'অক্টো' => 'অক্টোবর', 'নভে' => 'নভেম্বর', 'ডিসে' => 'ডিসেম্বর'];

    private const array VOWELS = ['অ' => 'o', 'আ' => 'a', 'ই' => 'i', 'ঈ' => 'i', 'উ' => 'u', 'ঊ' => 'u', 'ঋ' => 'ri', 'এ' => 'e', 'ঐ' => 'oi', 'ও' => 'o', 'ঔ' => 'ou'];

    private const array SIGNS = ['া' => 'a', 'ি' => 'i', 'ী' => 'i', 'ু' => 'u', 'ূ' => 'u', 'ৃ' => 'ri', 'ে' => 'e', 'ৈ' => 'oi', 'ো' => 'o', 'ৌ' => 'ou'];

    private const array CONSONANTS = [
        'ক' => 'k', 'খ' => 'kh', 'গ' => 'g', 'ঘ' => 'gh', 'ঙ' => 'ng', 'চ' => 'ch', 'ছ' => 'chh', 'জ' => 'j', 'ঝ' => 'jh', 'ঞ' => 'n',
        'ট' => 't', 'ঠ' => 'th', 'ড' => 'd', 'ঢ' => 'dh', 'ণ' => 'n', 'ত' => 't', 'থ' => 'th', 'দ' => 'd', 'ধ' => 'dh', 'ন' => 'n',
        'প' => 'p', 'ফ' => 'f', 'ব' => 'b', 'ভ' => 'bh', 'ম' => 'm', 'য' => 'j', 'র' => 'r', 'ল' => 'l', 'শ' => 'sh', 'ষ' => 'sh', 'স' => 's', 'হ' => 'h',
    ];

    private const string NUKTA = "\u{09BC}";

    private const string HASANTA = "\u{09CD}";

    /** One spelling per word: composed forms, no zero-width joiners, Latin digits. */
    public static function fold(string $text): string
    {
        $composed = Normalizer::normalize($text, Normalizer::FORM_C);

        return strtr(is_string($composed) ? $composed : $text, [...array_flip(self::DIGITS), "\u{200C}" => '', "\u{200D}" => '']);
    }

    public static function digits(string $text): string
    {
        return strtr($text, self::DIGITS);
    }

    /** Western digits on every edition except Bangla, where readers expect ০–৯. */
    public static function shown(int|string $value): string
    {
        $text = (string) $value;

        return app()->getLocale() === 'bn' ? self::digits($text) : $text;
    }

    /** A date as Bangla newspapers print it: Bangla digits and the month's full name. */
    public static function date(string $text): string
    {
        $text = preg_replace_callback('/\p{Bengali}+/u', static fn (array $m): string => self::MONTHS[$m[0]] ?? $m[0], $text) ?? $text;

        return self::digits($text);
    }

    /** An address from any text; Bangla is spelled as it is commonly written in Latin letters. */
    public static function slug(string $text): string
    {
        return Str::slug(preg_match('/\p{Bengali}/u', $text) === 1 ? self::latin($text) : $text);
    }

    public static function latin(string $text): string
    {
        $letters = mb_str_split(self::fold($text));
        $latin = '';
        $count = count($letters);

        for ($i = 0; $i < $count; $i++) {
            $letter = $letters[$i];

            if (! isset(self::CONSONANTS[$letter])) {
                $latin .= self::VOWELS[$letter] ?? self::SIGNS[$letter] ?? match ($letter) {
                    'ং' => 'ng', 'ৎ' => 't', 'ঃ', 'ঁ', self::HASANTA, self::NUKTA => '', '।' => ' ', '৳' => ' taka ', default => $letter,
                };

                continue;
            }

            $joined = $i > 0 && $letters[$i - 1] === self::HASANTA;
            $sound = self::CONSONANTS[$letter];

            if (($letters[$i + 1] ?? '') === self::NUKTA) {
                $sound = match ($letter) {
                    'য' => 'y', 'ড' => 'r', 'ঢ' => 'rh', default => $sound
                };
                $i++;
            } elseif ($joined && $letter === 'য') {
                $sound = 'y';
            }

            $latin .= $sound;
            $next = $letters[$i + 1] ?? '';

            if ($next === self::HASANTA || isset(self::SIGNS[$next])) {
                continue;
            }

            // The unwritten vowel: said between consonants and after a cluster, silent at the end of a word.
            if ($joined || preg_match('/^\p{Bengali}$/u', $next) === 1 && $next !== '।') {
                $latin .= 'o';
            }
        }

        return $latin;
    }
}
