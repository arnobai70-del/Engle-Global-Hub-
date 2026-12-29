{{-- Service cards from Admin › Menus (homepage tiles). @var list<array<string, mixed>> $services --}}
@if($services !== [] && ! in_array(strtolower(trim((string) data_get($settings, 'show_services', '1'))), ['0', 'false', 'off', 'no'], true))
@pageblock('home.services', 'Our Services')
<section class="eh-section" aria-labelledby="services-title">
    <x-site.section-heading id="services-title" :text="__('Our *Services*')" />
    <div class="eh-cards" data-cards="{{ count($services) }}" style="--eh-columns: {{ \App\Services\Content\HomepageSections::columns(count($services)) }}">
        @foreach($services as $service)
            <a class="eh-service" href="{{ $service['url'] }}" @if($service['new_tab']) target="_blank" rel="noopener noreferrer" @endif>
                @if($service['photo'])<img class="eh-service-photo" src="{{ $service['photo'] }}" alt="{{ $service['photo_alt'] }}" width="72" height="56" loading="lazy" decoding="async">@else<x-site.line-icon :name="$service['icon']" size="40" />@endif
                <h3>{{ $service['title'] }}</h3>
                @if($service['body'] !== '')<p>{{ $service['body'] }}</p>@endif
            </a>
        @endforeach
    </div>
</section>
@endpageblock
@endif
