{{-- Quick links to the six things most visitors come for. --}}
@pageblock('home.i-want-to', 'I want to')
<nav class="eh-section eh-want" aria-labelledby="want-title">
    <h2 id="want-title">{{ __('I want to') }}</h2>
    <ul>
        <li><a href="@pagelink('home.study-abroad', route('services.show', 'student-visa'), 'Study abroad')"><x-site.line-icon name="graduation-cap" />{{ __('Study abroad') }}</a></li>
        @feature('visa')
        <li><a href="@pagelink('home.get-a-visa', route('visa.index'), 'Get a visa')"><x-site.line-icon name="stamp" />{{ __('Get a visa') }}</a></li>
        @endfeature
        @feature('visa')
        <li><a href="@pagelink('home.work-abroad', route('work-visa.index'), 'Work abroad')"><x-site.line-icon name="briefcase" />{{ __('Work abroad') }}</a></li>
        @endfeature
        <li><a href="@pagelink('home.book-a-flight', route('services.show', 'air-ticket'), 'Book a flight')"><x-site.line-icon name="plane" />{{ __('Book a flight') }}</a></li>
        <li><a href="@pagelink('home.take-a-holiday', route('services.show', 'holiday-packages'), 'Take a holiday')"><x-site.line-icon name="tree-palm" />{{ __('Take a holiday') }}</a></li>
        <li><a href="@pagelink('home.grow-a-business', route('services.show', 'export-import'), 'Grow a business')"><x-site.line-icon name="ship" />{{ __('Grow a business') }}</a></li>
    </ul>
</nav>
@endpageblock
