<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php $adminCompanyName = app(\App\Services\SiteFacts::class)->companyName(); @endphp
    <title>@yield('title', 'Admin') | {{ $adminCompanyName }}</title>

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Instrument Sans, built from the Vite font manifest. --}}
    {{ Vite::fonts() }}

    @php
        /*
         * Cache-busted like the site theme: this file lives in public/ rather
         * than the Vite manifest, so the modification time stands in for the
         * content hash a build would otherwise provide.
         */
        $themeCss = static function (string $file): string {
            $modifiedAt = @filemtime(public_path($file));

            return asset($file).($modifiedAt ? '?v='.$modifiedAt : '');
        };
    @endphp

    {{-- Additive mockup styling for the admin shell; scoped to `.egha-`. --}}
    <link rel="stylesheet" href="{{ $themeCss('css/egh-admin.css') }}">

    <style>
        /*
        |--------------------------------------------------------------------------
        | Compatibility utilities for existing Admin pages
        |--------------------------------------------------------------------------
        */

        .egh-content {
            min-width: 0;
            width: 100%;
            box-sizing: border-box;
            padding: 28px;
        }

        .egh-content > * {
            min-width: 0;
            max-width: 100%;
            box-sizing: border-box;
        }

        .egh-card {
            min-width: 0;
            max-width: 100%;
            box-sizing: border-box;
            overflow-x: auto;
            padding: 20px;
            border: 1px solid #e1e7f0;
            border-radius: 14px;
            background: #ffffff;
            box-shadow: 0 6px 24px rgba(21,45,82,.04);
        }

        .egh-button {
            min-height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-sizing: border-box;
            padding: 9px 14px;
            border: 0;
            border-radius: 9px;
            background: #315ff4;
            color: #ffffff;
            cursor: pointer;
            font: inherit;
            font-size: 13px;
            font-weight: 750;
            text-decoration: none;
        }

        .egh-button.secondary {
            border: 1px solid #dbe3ef;
            background: #eef2f7;
            color: #273852;
        }

        .egh-alert {
            margin: 0 28px 18px;
            padding: 12px 14px;
            border: 1px solid #ccebd8;
            border-radius: 10px;
            background: #eefaf2;
            color: #22643b;
        }

        .egh-content input:not([type="checkbox"]):not([type="radio"]),
        .egh-content select,
        .egh-content textarea {
            max-width: 100%;
            box-sizing: border-box;
        }

        .egh-content form.egh-card > p > label {
            display: block;
            max-width: 640px;
            color: #263d58;
            font-weight: 700;
        }

        .egh-content form.egh-card > p input:not([type="checkbox"]):not([type="radio"]),
        .egh-content form.egh-card > p select,
        .egh-content form.egh-card > p textarea {
            width: 100%;
            min-height: 42px;
            margin-top: 7px;
            padding: 9px 11px;
            border: 1px solid #cfd9e7;
            border-radius: 9px;
            background: #ffffff;
            color: #172944;
            font: inherit;
        }

        .egh-content table {
            max-width: 100%;
        }

        .egh-content td,
        .egh-content th {
            overflow-wrap: anywhere;
        }

        .admin-footer {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            padding: 18px 28px;
            border-top: 1px solid #e5eaf1;
            background: #ffffff;
            color: #7a8798;
            font-size: 12px;
        }

        .egh-skip-link {
            position: fixed;
            z-index: 2000;
            top: 8px;
            left: 8px;
            padding: 9px 12px;
            border-radius: 8px;
            background: #ffffff;
            color: #163657;
            font-weight: 700;
            text-decoration: none;
            transform: translateY(-150%);
        }

        .egh-skip-link:focus {
            transform: translateY(0);
        }

        @media (max-width: 900px) {
            .egh-content {
                padding: 16px;
            }

            .egh-card {
                padding: 16px;
            }

            .egh-content table {
                min-width: 560px;
            }

            .admin-footer {
                padding: 16px;
                flex-direction: column;
            }
        }
    </style>

    @stack('head')
    <link rel="stylesheet" href="{{ $themeCss('css/egh-sg-admin.css') }}">
    <link rel="stylesheet" href="{{ $themeCss('css/egh-motion.css') }}">
</head>

@php
    $adminUser = auth()->user();
    $adminRole = $adminUser?->mainRole();
    $adminRoleLabel = __($adminRole ? \App\Models\User::roleLabel($adminRole) : 'Admin');
    $adminMenu = app(\App\Services\Admin\AdminMenu::class);
    $adminSections = $adminUser === null ? [] : $adminMenu->for($adminUser, request());
    $adminQueue = $adminUser === null ? null : \App\Services\Admin\WorkQueues::requested(request());
@endphp

<body class="admin-body">

<a href="#admin-main" class="egh-skip-link">
    Skip to admin content
</a>

<div class="admin-shell">

    <aside
        class="admin-sidebar"
        id="adminSidebar"
        aria-label="Administration"
    >
        <div class="admin-brand">
            <div class="admin-brand-mark" aria-hidden="true">
                <img src="{{ rescue(fn () => app(\App\Services\HomepageContentService::class)->mediaUrl(app(\App\Services\SettingService::class)->get('general', 'logo_path'), asset('images/eagle-global-hub-logo.png')), asset('images/eagle-global-hub-logo.png'), false) }}" alt="" width="240" height="241">
            </div>

            <div class="admin-brand-copy">
                <strong>{{ $adminCompanyName }}</strong>
                <span>{{ $adminRoleLabel }}</span>
            </div>
        </div>

        @include('layouts._admin-nav')
    </aside>

    <button
        type="button"
        class="admin-sidebar-backdrop"
        id="adminSidebarBackdrop"
        aria-label="Close navigation"
        hidden
    ></button>

    <div class="admin-main">

        <header class="admin-topbar">
            <div class="admin-topbar-left">
                <button
                    type="button"
                    class="admin-menu-button"
                    id="adminMenuButton"
                    aria-controls="adminSidebar"
                    aria-expanded="false"
                    aria-label="Toggle navigation"
                >
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>

            <div class="admin-topbar-actions">
                <div class="admin-user">
                    <div class="admin-user-avatar">
                        {{ strtoupper(substr($adminUser?->name ?? 'A', 0, 1)) }}
                    </div>

                    <div class="admin-user-copy">
                        <strong>{{ $adminUser?->name ?? 'Admin User' }}</strong>
                        <span>{{ $adminRoleLabel }}</span>
                    </div>
                </div>

                <nav class="admin-language" aria-label="{{ __('Language') }}">
                    @foreach (config('localization.supported') as $code => $name)
                        <a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}" lang="{{ $code }}" @if (app()->getLocale() === $code) aria-current="true" @endif>{{ $name }}</a>
                    @endforeach
                </nav>

                <a class="admin-topbar-link admin-topbar-2fa" href="{{ route('two-factor.setup') }}">2FA</a>

                <a class="admin-topbar-link admin-topbar-site-link" href="{{ route('home') }}">{{ __('View site') }}</a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="admin-topbar-link" type="submit">{{ __('Sign out') }}</button>
                </form>
            </div>
        </header>

        <main
            id="admin-main"
            class="@yield('page-class', 'admin-page')"
        >
            {{-- One flash message per page: skipped when the page already shows the same message itself. --}}
            @if (
                session('status')
                && ! request()->routeIs('admin.settings.*')
                && ! request()->routeIs('admin.features.*')
                && ! str_contains($__env->yieldContent('content'), e(session('status')))
            )
                <div class="egh-alert" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if ($adminQueue !== null)
                <p class="admin-queue-note"><strong>{{ __(\App\Services\Admin\WorkQueues::QUEUES[$adminQueue][0]) }}</strong> <a href="{{ request()->fullUrlWithoutQuery(['queue', 'page']) }}">{{ __('Show the whole list') }}</a></p>
            @endif

            <x-site.unshown-errors :content="$__env->yieldContent('content')" class="egh-alert is-error" />
            @yield('content')
        </main>

        <footer class="admin-footer">
            <span>
                &copy; {{ date('Y') }} {{ $adminCompanyName }}. All rights reserved.
            </span>

            <span>
                Version 1.0.0
            </span>
        </footer>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const menuButton = document.getElementById('adminMenuButton');
    const sidebar = document.getElementById('adminSidebar');
    const backdrop = document.getElementById('adminSidebarBackdrop');

    if (!menuButton || !sidebar || !backdrop) {
        return;
    }

    const setOpen = function (open) {
        const mobileOpen = Boolean(open) && window.innerWidth <= 1024;

        sidebar.classList.toggle('is-open', mobileOpen);
        document.body.classList.toggle('admin-nav-open', mobileOpen);
        backdrop.hidden = !mobileOpen;

        menuButton.setAttribute(
            'aria-expanded',
            mobileOpen ? 'true' : 'false'
        );
    };

    menuButton.addEventListener('click', function () {
        setOpen(!sidebar.classList.contains('is-open'));
    });

    backdrop.addEventListener('click', function () {
        setOpen(false);
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 1024) {
            setOpen(false);
        }
    });

    sidebar
        .querySelectorAll('.admin-nav-link')
        .forEach(function (link) {
            link.addEventListener('click', function () {
                setOpen(false);
            });
        });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            setOpen(false);
        }
    });
});

// Repeatable form rows ([data-admin-section] with [data-item-row] rows and an [data-add-row] button):
// "Add row" copies the last row empty and gives it the next index (items[section][N][field]).
// Without JavaScript the button stays hidden and the form keeps its spare empty rows.
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-admin-section]').forEach(function (section) {
        const button = section.querySelector('[data-add-row]');
        if (!button) {
            return;
        }
        const maxRows = parseInt(button.getAttribute('data-max-rows') || '30', 10);
        const rows = function () {
            return section.querySelectorAll('[data-item-row]');
        };
        const update = function () {
            button.disabled = rows().length >= maxRows;
        };

        button.hidden = false;
        update();
        button.addEventListener('click', function () {
            const all = rows();
            const last = all[all.length - 1];
            if (!last || all.length >= maxRows) {
                return;
            }
            let next = 0;
            all.forEach(function (row) {
                next = Math.max(next, parseInt(row.getAttribute('data-row-index') || '0', 10) + 1);
            });

            const copy = last.cloneNode(true);
            copy.setAttribute('data-row-index', String(next));
            // A new row: no saved id, no "remove" box, no warnings about the copied row.
            copy.querySelectorAll('input[type="hidden"][name$="[id]"], [data-missing-source]').forEach(function (node) {
                node.remove();
            });
            copy.querySelectorAll('input[name$="[remove]"]').forEach(function (input) {
                const label = input.closest('label');
                (label || input).remove();
            });
            copy.querySelectorAll('input, textarea, select').forEach(function (field) {
                const name = field.getAttribute('name');
                if (name) {
                    field.setAttribute('name', name.replace(/^(items\[[^\]]+\])\[\d+\]/, '$1[' + next + ']'));
                }
                if (field.type === 'checkbox' || field.type === 'radio') {
                    field.checked = false;
                } else if (field.tagName === 'SELECT') {
                    field.selectedIndex = 0;
                } else {
                    field.value = '';
                }
            });

            last.after(document.createElement('hr'), copy);
            update();
            const first = copy.querySelector('input:not([type="hidden"]), textarea');
            if (first) {
                first.focus();
            }
        });
    });
});
</script>

<script src="{{ $themeCss('js/egh-admin.js') }}" defer></script>
<script src="{{ $themeCss('js/egh-motion.js') }}" data-hold="{{ __('Hold to delete') }}" defer></script>
@yield('scripts')

</body>
</html>
