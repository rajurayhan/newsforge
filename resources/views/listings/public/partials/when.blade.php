{{-- "19:00–21:00", "toată ziua", or "22 noi., 19:00 – 23 noi., 18:00" when it runs over days. --}}
@php
    $tz = config('app.timezone');
    $s = $start->timezone($tz)->locale($locale);
    $e = $end?->timezone($tz)->locale($locale);
@endphp
@if ($listing->all_day)
    {{ $e && ! $e->isSameDay($s) ? \App\Support\Bangla::shown($s->translatedFormat('j M').' – '.$e->translatedFormat('j M')) : __('listings.public.all_day') }}
@elseif ($e && ! $e->isSameDay($s))
    {{ \App\Support\Bangla::shown($s->translatedFormat('j M, H:i').' – '.$e->translatedFormat('j M, H:i')) }}
@else
    {{ \App\Support\Bangla::shown($s->format('H:i')) }}@if ($e)–{{ \App\Support\Bangla::shown($e->format('H:i')) }}@endif
@endif
