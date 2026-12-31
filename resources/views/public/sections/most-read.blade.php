<section class="nf-section" aria-labelledby="section-most-read">
    <h2 class="nf-section-heading" id="section-most-read">{{ $section->title }}</h2>
    <ol class="nf-ranked">
        @foreach ($section->stories as $story)
            @php($rank = (string) $loop->iteration)
            <li>
                <span class="nf-ranked__n" aria-hidden="true">{{ app()->getLocale() === 'bn' ? \App\Support\Bangla::digits($rank) : $rank }}</span>
                <a href="{{ $story->url }}">{{ $story->headline }}</a>
            </li>
        @endforeach
    </ol>
</section>
