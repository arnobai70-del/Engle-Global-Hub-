{{-- Countries, currencies, languages and categories share one menu entry; these tabs switch between them. --}}
<nav class="admin-tabs" aria-label="{{ __('Lists') }}">
    @foreach (\App\Services\Admin\AdminMenu::LISTS as [$label, $route])
        <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif>{{ __($label) }}</a>
    @endforeach
</nav>
