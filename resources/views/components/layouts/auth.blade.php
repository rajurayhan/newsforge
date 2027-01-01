@props(['title', 'wide' => false])
{{-- Sign-in and install screens: the lockup over a single card on paper. wide: room for a list (install checks). --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#FAF9F7" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0E1116" media="(prefers-color-scheme: dark)">
    <title>{{ $title }} · Newsforge</title>
    @include('partials.admin.theme-script')
    @include('partials.site-icons')
    @vite(['resources/scss/admin/admin.scss', 'resources/js/admin/admin.js'])
    @livewireStyles
</head>
<body class="nf-auth d-flex flex-column">
    @include('demo.banner')
    <div class="page page-center">
        <main @class(['container py-4', 'container-tight' => ! $wide, 'container-narrow' => $wide]) id="content">
            <div class="text-center mb-4">
                <x-wordmark :size="36" />
            </div>
            <div class="card card-md">
                <div class="card-body">
                    {{ $before ?? '' }}
                    <h1 class="h2 text-center mb-4">{{ $title }}</h1>
                    {{ $slot }}
                </div>
            </div>
        </main>
    </div>
    @livewireScripts
</body>
</html>
