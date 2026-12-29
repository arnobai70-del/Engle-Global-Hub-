{{-- The four visa pages. --}}
@pageblock('home.visas', 'Visas We Help With')
<section class="eh-section" aria-labelledby="visas-title">
    <x-site.section-heading id="visas-title" :text="__('Visas We *Help With*')" />
    <div class="eh-visas">
        <a class="eh-visa" href="@pagelink('home.student-visa', route('services.show', 'student-visa'), 'Student Visa')">
            <x-site.photo photo="home.visa-student" width="480" height="320" position="50% 30%" small />
            <span class="eh-visa-icon"><x-site.line-icon name="graduation-cap" size="27" /></span>
            <h3>{{ __('Student Visa') }}</h3>@if(count($countries) > 1)<p>{{ __(':count countries', ['count' => count($countries)]) }}</p>@endif
        </a>
        @feature('visa')
        <a class="eh-visa" href="@pagelink('home.tourist-visa', route('services.show', 'tourist-visa'), 'Tourist Visa')">
            <x-site.photo photo="home.visa-tourist" width="480" height="320" position="50% 30%" small />
            <span class="eh-visa-icon"><x-site.line-icon name="luggage" size="27" /></span>
            <h3>{{ __('Tourist Visa') }}</h3><p>{{ __('Checklist and documents') }}</p>
        </a>
        <a class="eh-visa" href="@pagelink('home.business-visa', route('services.show', 'business-visa'), 'Business Visa')">
            <x-site.photo photo="home.visa-business" width="480" height="320" position="50% 35%" small />
            <span class="eh-visa-icon"><x-site.line-icon name="handshake" size="27" /></span>
            <h3>{{ __('Business Visa') }}</h3><p>{{ __('Meetings and conferences') }}</p>
        </a>
        <a class="eh-visa" href="@pagelink('home.work-visa', route('work-visa.index'), 'Work Visa')">
            <x-site.photo photo="home.visa-work" width="480" height="320" position="50% 25%" small />
            <span class="eh-visa-icon"><x-site.line-icon name="hard-hat" size="27" /></span>
            <h3>{{ __('Work Visa') }}</h3><p>{{ __('Work permit guidance') }}</p>
        </a>
        @endfeature
    </div>
</section>
@endpageblock
