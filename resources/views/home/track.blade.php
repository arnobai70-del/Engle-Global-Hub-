{{-- The student portal. The phone screen is a drawing, not real data. --}}
@feature('student-consultancy')
@pageblock('home.track', 'Follow Your File Online')
<section class="eh-section eh-track" aria-labelledby="track-title">
    <div class="eh-track-copy">
        <h2 id="track-title"><x-site.accent :text="__('Follow Your File *Online*')" /></h2>
        <p>{{ __('Log in any time, from any phone.') }}</p>
        @auth
            <a class="eh-btn eh-btn-navy" href="@pagelink('home.my-applications', route('student.applications.index'), 'My Applications')">{{ __('My Applications') }}</a>
        @else
            <a class="eh-btn eh-btn-navy" href="@pagelink('home.student-login', route('login'), 'Student Login')">{{ __('Student Login') }}</a>
        @endauth
    </div>
    <div class="eh-track-phone" aria-hidden="true">
        <x-site.photo photo="home.phone" width="732" height="732" />
        @unless(app(\App\Services\Content\PageState::class)->hasOwnImage('home.phone'))
        <div class="eh-track-screen">
            <strong>{{ __('My Application') }}</strong>
            <span><x-site.line-icon name="circle-check" size="15" />{{ __('Documents') }}</span>
            <span><x-site.line-icon name="circle-check" size="15" />{{ __('Application') }}</span>
            <span><x-site.line-icon name="circle-dot" size="15" />{{ __('Offer letter') }}</span>
            <span><x-site.line-icon name="circle" size="15" />{{ __('Student Pass') }}</span>
        </div>
        @endunless
    </div>
    @php($portalUrl = auth()->check() ? route('student.applications.index') : route('login'))
    <ul class="eh-track-links">
        <li><a href="{{ $portalUrl }}"><x-site.line-icon name="activity" size="26" />{{ __('Status') }}</a></li>
        <li><a href="{{ $portalUrl }}"><x-site.line-icon name="folder-open" size="26" />{{ __('Documents') }}</a></li>
        <li><a href="{{ $portalUrl }}"><x-site.line-icon name="message-circle" size="26" />{{ __('Messages') }}</a></li>
        <li><a href="{{ $portalUrl }}"><x-site.line-icon name="calendar" size="26" />{{ __('Timeline') }}</a></li>
    </ul>
</section>
@endpageblock
@endfeature
