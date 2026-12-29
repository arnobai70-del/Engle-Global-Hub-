{{-- The steps come from the page section "how-it-works" when it is published. @var list<array{title: string, text: string, time: string}> $steps --}}
@pageblock('home.how-it-works', 'Our Simple Process')
<section class="eh-section" id="how-it-works" aria-labelledby="how-title">
    <x-site.section-heading id="how-title" :text="__('Our Simple *Process*')" />
    <ol class="eh-steps">
        @foreach($steps as $step)
            <li><span class="eh-step-icon"><x-site.line-icon :name="['message-circle', 'book-open', 'file-text', 'id-card', 'plane-takeoff'][$loop->index] ?? 'circle-check'" size="34" /><span class="eh-step-number" aria-hidden="true">{{ $loop->iteration }}</span></span><h3>{{ $step['title'] }}</h3>@if($step['text'] !== '')<p>{{ $step['text'] }}</p>@endif @if($step['time'] !== '')<small>{{ $step['time'] }}</small>@endif</li>
        @endforeach
    </ol>
    <p class="eh-note">{{ __('Admission is decided by each institution and the Student Pass by Malaysia\'s Immigration Department. We never promise approval.') }}</p>
</section>
@endpageblock
