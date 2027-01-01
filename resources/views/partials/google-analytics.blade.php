{{-- Google Analytics 4 (gtag.js): only with a Measurement ID, only after tracking consent, never on the tip page. --}}
@php($gaId = \App\Modules\Analytics\Support\GoogleAnalytics::idForPublicPage())
@if (is_string($gaId))
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', @json($gaId));
    </script>
@endif
