{{-- The four newest published articles (Admin › Website content › Get Inspired). @var \Illuminate\Support\Collection $articles --}}
@if($articles->isNotEmpty())
@pageblock('home.inspired', 'Get Inspired')
<section class="eh-section" aria-labelledby="inspired-title">
    <x-site.section-heading id="inspired-title" :text="__('Get *Inspired*')" />
    <div class="eh-articles">
        @foreach($articles as $article)
            <a class="eh-article" href="{{ $article['url'] }}"><img src="{{ $article['photo'] }}" alt="{{ $article['alt'] }}" width="640" height="330" loading="lazy" decoding="async"><h3>{{ $article['title'] }}</h3></a>
        @endforeach
    </div>
</section>
@endpageblock
@endif
