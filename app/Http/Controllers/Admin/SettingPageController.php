<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\SettingService;
use Illuminate\Contracts\View\View;

class SettingPageController extends Controller
{
    /** Saved by older versions; nothing reads them any more. */
    private const UNUSED = [
        'localization.locale', 'localization.timezone', 'app.app_title', 'app.app_subtitle',
        'homepage.hero_eyebrow', 'homepage.hero_title', 'homepage.hero_accent', 'homepage.hero_subtitle', 'homepage.hero_side_text', 'homepage.hero_image',
        'homepage.services_title', 'homepage.services_subtitle', 'homepage.destinations_title', 'homepage.destinations_subtitle', 'homepage.destination_autoplay_interval',
        'homepage.benefits_title', 'homepage.benefits_subtitle', 'homepage.testimonials_title', 'homepage.testimonials_subtitle',
        'homepage.newsletter_title', 'homepage.newsletter_subtitle', 'homepage.journey_title', 'homepage.journey_copy', 'homepage.journey_background',
        'homepage.show_hero', 'homepage.show_flight_search', 'homepage.show_assurances', 'homepage.show_promotions', 'homepage.show_destinations',
        'homepage.show_service_panels', 'homepage.show_benefits', 'homepage.show_testimonials', 'homepage.show_app', 'homepage.show_newsletter',
    ];

    public function __construct(
        private readonly SettingService $settings
    ) {}

    public function __invoke(): View
    {
        $items = Setting::query()
            ->where('group', '!=', 'features')
            ->orderBy('group')
            ->orderBy('key')
            ->get()
            ->reject(fn (Setting $setting): bool => in_array($setting->group.'.'.$setting->key, self::UNUSED, true))
            ->map(function (Setting $setting): array {
                return [
                    'group' => $setting->group,
                    'key' => $setting->key,
                    'value' => $this->settings->get(
                        $setting->group,
                        $setting->key
                    ),
                    'type' => $setting->type,
                    'is_public' => $setting->is_public,
                    'updated_at' => $setting->updated_at,
                ];
            });

        $groups = $items->groupBy('group');

        $requestedGroup = (string) request()->query('group', '');

        $activeGroup = $requestedGroup !== '' && $groups->has($requestedGroup)
            ? $requestedGroup
            : ($groups->has('general')
                ? 'general'
                : ($groups->keys()->first() ?? 'general'));

        $activeSettings = $groups->get(
            $activeGroup,
            collect()
        );

        return view('admin.settings.index', [
            'settings' => $items,
            'groups' => $groups,
            'activeGroup' => $activeGroup,
            'activeSettings' => $activeSettings,

            'totalSettings' => $items->count(),
            'publicSettings' => $items
                ->where('is_public', true)
                ->count(),
            'privateSettings' => $items
                ->where('is_public', false)
                ->count(),
            'settingGroups' => $groups->count(),
        ]);
    }
}
