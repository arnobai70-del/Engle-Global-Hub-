<?php

namespace App\Services\Travel;

use App\Services\SettingService;

class TravelPageContent
{
    public function __construct(private readonly SettingService $settings) {}

    /** @return array<string, string> */
    public function for(string $page): array
    {
        $defaults = $this->defaults()[$page] ?? [];
        $stored = $this->settings->group('travel_pages');
        $prefix = $page.'_';

        foreach ($defaults as $key => $value) {
            $storedValue = $stored[$prefix.$key] ?? null;
            // Owner-edited text is shown exactly as entered; built-in defaults follow the site language.
            $defaults[$key] = is_string($storedValue) && trim($storedValue) !== '' ? $storedValue : __($value);
        }

        return $defaults;
    }

    /** @return array<string, array<string, string>> */
    public function defaults(): array
    {
        return [
            'hotels' => [
                'meta_title' => 'Hotels & Stays',
                'meta_description' => 'Search hotels by destination, dates and guests with Eagle Global Hub.',
                'hero_eyebrow' => 'HOTELS & STAYS',
                'hero_title' => 'Find the right stay for every journey',
                'hero_subtitle' => 'Search hotels by destination, dates and guests, or ask our team for options.',
                'featured_title' => 'Popular stays',
                'destinations_title' => 'Featured hotel destinations',
                'cta_label' => 'Explore hotels',
            ],
            'tours' => [
                'meta_title' => 'Tours & Activities',
                'meta_description' => 'Search tours and activities by destination and date with Eagle Global Hub.',
                'hero_eyebrow' => 'TOURS & ACTIVITIES',
                'hero_title' => 'Turn every destination into an experience',
                'hero_subtitle' => 'City tours, culture, adventure and family activities for your trip.',
                'featured_title' => 'Popular experiences',
                'destinations_title' => 'Explore by experience',
                'cta_label' => 'Explore activities',
            ],
            'visa' => [
                'meta_title' => 'Visa Assistance',
                'meta_description' => 'Visa information and document-preparation guidance. Approval is always decided by the relevant government authority.',
                'hero_eyebrow' => 'VISA ASSISTANCE',
                'hero_title' => 'Prepare for your visa journey with confidence',
                'hero_subtitle' => 'Check which travel documents you need, and let our team help you prepare them.',
                'featured_title' => 'Visa assistance services',
                'destinations_title' => 'How the process works',
                'cta_label' => 'Check visa requirements',
            ],
            'work_visa' => [
                'meta_title' => 'Work Visa Processing',
                'meta_description' => 'Work visa preparation support for skilled worker, employer-sponsored and work-permit routes. No visa outcome or sponsorship is guaranteed.',
                'hero_eyebrow' => 'WORK VISA PROCESSING',
                'hero_title' => 'Build your global career plan with a clear process',
                'hero_subtitle' => 'Professional preparation support for work permits and employment visa routes. Eligibility and final decisions remain with employers and destination authorities.',
                'featured_title' => 'Work visa service types',
                'destinations_title' => 'Popular destinations',
                'cta_label' => 'Start a consultation',
            ],
        ];
    }
}
