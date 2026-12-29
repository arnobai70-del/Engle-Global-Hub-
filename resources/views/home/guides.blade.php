{{-- Guides and institutions; each link appears once its page has something published. --}}
@feature('student-consultancy')
@if($pageAvailable('consultancy.malaysia.guides.index') || $pageAvailable('consultancy.guides.index') || $pageAvailable('consultancy.malaysia.institutions.index'))
@pageblock('home.guides', 'Guide links')
<nav class="eh-section eh-guides" aria-label="{{ __('Study guides') }}">
    @if($pageAvailable('consultancy.malaysia.guides.index'))<a href="@pagelink('home.malaysia-guides', route('consultancy.malaysia.guides.index'), 'Malaysia Guides')"><x-site.line-icon name="book-open" size="19" />{{ __('Malaysia Guides') }}</a>@endif
    @if($pageAvailable('consultancy.guides.index'))<a href="@pagelink('home.singapore-guides', route('consultancy.guides.index'), 'Singapore Guides')"><x-site.line-icon name="book-open" size="19" />{{ __('Singapore Guides') }}</a>@endif
    @if($pageAvailable('consultancy.malaysia.institutions.index'))<a href="@pagelink('home.institutions-in-malaysia', route('consultancy.malaysia.institutions.index'), 'Institutions in Malaysia')"><x-site.line-icon name="school" size="19" />{{ __('Institutions in Malaysia') }}</a>@endif
</nav>
@endpageblock
@endif
@endfeature
