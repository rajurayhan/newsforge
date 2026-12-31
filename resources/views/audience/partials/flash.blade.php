@if (session('reader_status'))
    <p class="nf-notice nf-notice--ok" role="status">{{ session('reader_status') }}</p>
@endif
@if ($errors->any())
    <div class="nf-notice nf-notice--error" role="alert">
        @if ($errors->count() === 1)
            <p>{{ \App\Support\Bangla::shown($errors->first()) }}</p>
        @else
            <ul>@foreach ($errors->all() as $error)<li>{{ \App\Support\Bangla::shown($error) }}</li>@endforeach</ul>
        @endif
    </div>
@endif
