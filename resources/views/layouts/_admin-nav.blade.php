{{-- Admin menu: only pages this person may open (App\Services\Admin\AdminMenu). --}}
<div class="admin-find" data-admin-find role="search">
    <input type="search" id="adminFind" placeholder="{{ __('Find a page or action') }}" aria-label="{{ __('Find a page or action') }}" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="adminFindResults" aria-autocomplete="list">
    <ul id="adminFindResults" role="listbox" aria-label="{{ __('Results') }}" hidden></ul>
    <p class="admin-find-empty" role="status" data-text="{{ __('Nothing found. Try another word.') }}" hidden></p>
    <script type="application/json" data-admin-find-entries>@json($adminMenu->searchable($adminUser, $adminSections), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE)</script>
</div>
<nav class="admin-nav" aria-label="{{ __('Admin menu') }}" data-admin-nav="{{ $adminUser->getKey() }}">
    @foreach ($adminSections as $section)
        <details class="admin-nav-group" data-section="{{ $section['key'] }}" @if ($section['active']) open data-current @endif>
            <summary class="admin-nav-title">{{ $section['label'] }} <span class="admin-nav-count" aria-hidden="true">{{ count($section['items']) }}</span></summary>
            @foreach ($section['items'] as $item)
                <a href="{{ $item['url'] }}" class="admin-nav-link {{ $item['active'] ? 'active' : '' }}" title="{{ $item['other'] }}" @if ($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
            @endforeach
        </details>
    @endforeach
</nav>
