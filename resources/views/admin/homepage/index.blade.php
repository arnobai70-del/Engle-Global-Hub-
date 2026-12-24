@extends('layouts.admin')
@section('title', __('Homepage Content'))
@section('content')
@php
    $canManage = auth()->user()?->can('settings.manage') ?? false;
    $settingsAction = route('admin.homepage.settings.update');
    $photo = fn (?string $path): ?string => app(\App\Services\HomepageContentService::class)->mediaUrl($path);
    $sent = old('_form');
    $isShown = fn (string $key): bool => ! in_array(strtolower((string) ($homepage[$key] ?? '1')), ['0', 'false', 'off', 'no'], true);
@endphp
<x-admin.page-header :title="__('Homepage Content')" :description="__('Company name, contact details, social links, search text and content blocks. Each section saves by itself.')" icon="H" :eyebrow="__('Website')">
    <a class="egh-button secondary" href="{{ route('home') }}" target="_blank" rel="noopener">{{ __('View live homepage') }}</a>
</x-admin.page-header>
@unless($canManage)<div class="egh-alert is-error" role="note">{{ __('You can view this page but not change it: saving needs the settings.manage permission. Ask a super admin to make the change.') }}</div>@endunless
@if(session('status'))<div class="egh-alert" role="status">{{ session('status') }}</div>@endif

<div class="egh-card" id="homepage-settings"><h2>{{ __('Company and contact') }}</h2>
<x-admin.form :action="$settingsAction" method="PATCH" part="contact" class="is-plain"><fieldset class="admin-lock" @disabled(! $canManage)>
    <div class="stu-form-grid">
        <x-admin.form.field name="site_name" label="Site name" :value="$general['site_name'] ?? 'Eagle Global Hub LTD'" maxlength="120" required />
        <x-admin.form.field name="phone" type="tel" label="Phone" hint="With the country code, for example +8801953626481" :value="$contact['phone'] ?? null" maxlength="80" />
        <x-admin.form.field name="email" type="email" label="Email" :value="$contact['email'] ?? null" maxlength="180" />
        <x-admin.form.field name="address" label="Address" :value="$contact['address'] ?? null" maxlength="255" />
        <x-admin.form.photo name="logo" label="Logo" :current="$photo($general['logo_path'] ?? null)" />
    </div>
    <x-admin.form.group title="More options" :fields="['hours', 'site_tagline', 'footer_description']">
        <x-admin.form.field name="hours" label="Support hours" :value="$contact['hours'] ?? null" maxlength="120" />
        <x-admin.form.field name="site_tagline" label="Tagline" :value="$general['site_tagline'] ?? null" maxlength="180" />
        <x-admin.form.field name="footer_description" label="Footer description" :value="$general['footer_description'] ?? null" rows="3" maxlength="1000" full />
    </x-admin.form.group>
    <x-admin.form.actions save="Save this section" />
</fieldset></x-admin.form></div>

<details class="egh-card admin-group" id="social" @if($sent === 'social') open @endif><summary><strong>{{ __('Social links') }}</strong></summary><div class="admin-group-body">
<x-admin.form :action="$settingsAction" method="PATCH" part="social" class="is-plain"><fieldset class="admin-lock" @disabled(! $canManage)>
    <div class="stu-form-grid">
        @foreach(['facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube', 'tiktok' => 'TikTok'] as $key => $label)
        <x-admin.form.field :name="$key.'_url'" type="url" :label="$label" :value="$social[$key.'_url'] ?? null" maxlength="500" auto="https://" />
        @endforeach
    </div>
    <x-admin.form.actions save="Save this section" />
</fieldset></x-admin.form></div></details>

<details class="egh-card admin-group" id="seo" @if($sent === 'seo') open @endif><summary><strong>{{ __('Search engines and sharing') }}</strong> <span>{{ __('How the homepage looks on Google and Facebook') }}</span></summary><div class="admin-group-body">
<x-admin.form :action="$settingsAction" method="PATCH" part="seo" class="is-plain"><fieldset class="admin-lock" @disabled(! $canManage)>
    <div class="stu-form-grid">
        <x-admin.form.field name="seo_title" label="Search title (at most 70 letters)" :value="$seo['home_meta_title'] ?? $seoDefaults['title']" maxlength="70" required full />
        <x-admin.form.field name="seo_description" label="Search description (at most 180 letters)" :value="$seo['home_meta_description'] ?? $seoDefaults['description']" rows="2" maxlength="180" required full />
        <x-admin.form.photo name="og_image" label="Sharing photo" :current="$photo($seo['home_og_image'] ?? null)" />
    </div>
    <x-admin.form.group title="More options" :fields="['og_title', 'og_description', 'canonical_url', 'robots', 'twitter_card']">
        <x-admin.form.field name="og_title" label="Sharing title" :value="$seo['home_og_title'] ?? null" maxlength="100" auto="The search title" />
        <x-admin.form.field name="twitter_card" label="Photo size when shared on X" :value="$seo['home_twitter_card'] ?? 'summary_large_image'" :options="['summary_large_image' => __('Large image'), 'summary' => __('Small image')]" />
        <x-admin.form.field name="og_description" label="Sharing description" :value="$seo['home_og_description'] ?? null" rows="2" maxlength="250" auto="The search description" full />
        <x-admin.form.field name="canonical_url" type="url" label="Main address of the page" :value="$seo['home_canonical_url'] ?? null" maxlength="500" />
        <x-admin.form.field name="robots" label="Search engine rule" :value="$seo['home_robots'] ?? 'index,follow'" maxlength="120" />
    </x-admin.form.group>
    <x-admin.form.actions save="Save this section" />
</fieldset></x-admin.form></div></details>

<details class="egh-card admin-group" id="app" @if($sent === 'app') open @endif><summary><strong>{{ __('Mobile app links') }}</strong> <span>{{ __('The app page appears when a link is filled in') }}</span></summary><div class="admin-group-body">
<x-admin.form :action="$settingsAction" method="PATCH" part="app" class="is-plain"><fieldset class="admin-lock" @disabled(! $canManage)>
    <div class="stu-form-grid">
        <x-admin.form.field name="google_play_url" type="url" label="Google Play link" :value="$appSettings['google_play_url'] ?? null" maxlength="500" auto="https://" />
        <x-admin.form.field name="app_store_url" type="url" label="App Store link" :value="$appSettings['app_store_url'] ?? null" maxlength="500" auto="https://" />
    </div>
    <x-admin.form.actions save="Save this section" />
</fieldset></x-admin.form></div></details>

<div class="egh-card"><h2>{{ __('Texts, photos and sections of the homepage') }}</h2>
<p>{{ __('Other parts of the homepage have their own page:') }}</p>
<ul class="admin-link-list">
    @foreach([['admin.pages.edit', 'home', __('Homepage texts, photos and section order')], ['admin.menus.index', ['location' => 'home_tiles'], __('Service cards')], ['admin.news-ticker.index', [], __('News ticker')], ['admin.content.index', ['type' => 'faq'], __('Questions and answers')], ['admin.team-members.index', [], __('Team')], ['admin.facts.edit', [], __('Business facts & numbers')]] as [$linkRoute, $linkParameters, $linkLabel])
    @if(app(\App\Services\Admin\AdminAccess::class)->allows(auth()->user(), $linkRoute))<li><a class="stu-link" href="{{ route($linkRoute, $linkParameters) }}">{{ $linkLabel }}</a></li>@endif
    @endforeach
</ul></div>

<details class="egh-card admin-group" id="homepage-blocks" @if($sent === 'new-block' || str_starts_with((string) $sent, 'block-')) open @endif>
<summary><strong>{{ __('Content blocks') }}</strong> <span>{{ __('Extra footer links, and the blocks of the earlier homepage design') }}</span><i>{{ $blocks->flatten(1)->count() }}</i></summary><div class="admin-group-body">
@if($canManage)
<details class="admin-group" @if($sent === 'new-block') open @endif><summary><strong>{{ __('Add a content block') }}</strong></summary><div class="admin-group-body">
<x-admin.form :action="route('admin.homepage.blocks.store')" part="new-block" class="is-plain">@include('admin.homepage.partials.block-form', ['block' => null])</x-admin.form></div></details>
@endif
@foreach($sections as $sectionKey => $sectionLabel)
@continue(($blocks[$sectionKey] ?? collect())->isEmpty())
<h3>{{ __($sectionLabel) }} ({{ $blocks[$sectionKey]->count() }})</h3>
@foreach($blocks[$sectionKey] as $block)
<details class="admin-group" @if($sent === 'block-'.$block->id) open @endif><summary><strong>{{ $block->title ?: $block->key }}</strong> <span>{{ $block->is_active ? __('Shown') : __('Hidden') }}</span></summary><div class="admin-group-body">
<x-admin.form :action="route('admin.homepage.blocks.update', $block)" method="PATCH" :part="'block-'.$block->id" class="is-plain"><fieldset class="admin-lock" @disabled(! $canManage)>@include('admin.homepage.partials.block-form', ['block' => $block])</fieldset></x-admin.form>
@if($canManage)<form method="POST" action="{{ route('admin.homepage.blocks.destroy', $block) }}" onsubmit="return confirm(@js(__('Delete this block?')))">@csrf @method('DELETE')<button class="egh-button danger">{{ __('Delete') }}</button></form>@endif
</div></details>
@endforeach
@endforeach
</div></details>

<details class="egh-card admin-group" id="earlier-design" @if($sent === 'earlier') open @endif><summary><strong>{{ __('Texts of the earlier homepage design') }}</strong> <span>{{ __('Kept for reference; not shown on the website now') }}</span></summary><div class="admin-group-body">
<x-admin.form :action="$settingsAction" method="PATCH" part="earlier" class="is-plain"><fieldset class="admin-lock" @disabled(! $canManage)>
    <div class="stu-form-grid">
        <x-admin.form.field name="hero_eyebrow" label="Hero eyebrow" :value="$homepage['hero_eyebrow'] ?? null" maxlength="160" />
        <x-admin.form.field name="hero_title" label="Hero title" :value="$homepage['hero_title'] ?? 'Travel the World with'" maxlength="180" required />
        <x-admin.form.field name="hero_accent" label="Hero accent" :value="$homepage['hero_accent'] ?? 'Eagle Global Hub'" maxlength="120" />
        <x-admin.form.field name="hero_side_text" label="Hero side text" :value="$homepage['hero_side_text'] ?? null" rows="2" maxlength="255" />
        <x-admin.form.field name="hero_subtitle" label="Hero subtitle" :value="$homepage['hero_subtitle'] ?? null" rows="2" maxlength="500" full />
        @foreach(['services' => 'Services', 'destinations' => 'Destinations', 'benefits' => 'Why Choose', 'testimonials' => 'Testimonials', 'newsletter' => 'Newsletter'] as $key => $label)
        <x-admin.form.field :name="$key.'_title'" :label="$label.' title'" :value="$homepage[$key.'_title'] ?? null" maxlength="160" />
        <x-admin.form.field :name="$key.'_subtitle'" :label="$label.' subtitle'" :value="$homepage[$key.'_subtitle'] ?? null" maxlength="500" />
        @endforeach
        <x-admin.form.field name="app_title" label="App title" :value="$appSettings['app_title'] ?? null" maxlength="160" />
        <x-admin.form.field name="app_subtitle" label="App subtitle" :value="$appSettings['app_subtitle'] ?? null" maxlength="500" />
        <x-admin.form.field name="journey_title" label="Journey title" :value="$homepage['journey_title'] ?? null" maxlength="180" />
        <x-admin.form.field name="destination_autoplay_interval" type="number" min="1000" max="15000" step="100" label="Destination slider interval (milliseconds)" :value="$homepage['destination_autoplay_interval'] ?? '2200'" />
        <x-admin.form.field name="journey_copy" label="Journey text" :value="$homepage['journey_copy'] ?? null" rows="2" maxlength="600" full />
        <x-admin.form.photo name="hero_image" label="Hero photo" :current="$photo($homepage['hero_image'] ?? null)" />
        <x-admin.form.photo name="journey_background" label="Journey background" :current="$photo($homepage['journey_background'] ?? null)" />
        @foreach(['promotions' => 'Offers & Promotions card', 'services' => 'Our Complete Services', 'benefits' => 'How it works (steps)', 'service_panels' => 'Visa & Travel Services', 'destinations' => 'Explore Bangladesh', 'newsletter' => 'Newsletter'] as $key => $label)
        <x-admin.form.check :name="'show_'.$key" :label="$label" :checked="$isShown('show_'.$key)" />
        @endforeach
    </div>
    <x-admin.form.actions save="Save this section" />
</fieldset></x-admin.form></div></details>

<details class="egh-card admin-group" id="homepage-newsletter"><summary><strong>{{ __('Newsletter subscribers') }}</strong><i>{{ number_format($newsletterCount) }}</i></summary><div class="admin-group-body">
<ul>@forelse($recentSubscribers as $subscriber)<li>{{ $subscriber->email }}</li>@empty<li>{{ __('No subscribers yet.') }}</li>@endforelse</ul></div></details>
@endsection
