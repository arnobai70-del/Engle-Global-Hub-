<?php

namespace App\Services\Content;

use App\Services\Localization\OverridableTranslationLoader;

/**
 * What staff once saved for a page and what the page's present design no longer shows.
 * Nothing is deleted: Admin › Website pages lists it, so staff can copy it to its new place.
 */
class RetiredPageContent
{
    /** Built-in texts that a page used before its present design. */
    private const TEXTS = [
        'home' => [
            'Registered company · Trade licence :number',
            'Written fee quote before you pay',
            'Bangla & English support',
            'Goals, budget and eligibility check.',
            'Day 1',
            'Course shortlist',
            'Malaysian universities, intakes and written cost estimate.',
            'Week 1',
            'Admission application and documents to your institution.',
            'Student Pass & eVAL',
            'EMGS application prepared and tracked.',
            '14 working days (EMGS charter)',
            'Fly & settle',
            'Ticket, housing and the medical screening after arrival.',
            'Screening within 7 working days',
            'Study in Malaysia, with a team that walks every step with you.',
            'University and college choice, admission documents, your EMGS Student Pass, air ticket and housing — one office in Gulshan, one consultant from start to arrival. Singapore too.',
            'Why you can trust us',
            'What we do',
            'Study abroad, visas and travel from one team',
            'From first call to landing in Malaysia',
            'Admission is decided by each institution. The Student Pass is approved by Malaysia\'s Immigration Department through EMGS. We prepare and guide — we never promise approval.',
            'Know the budget before you start',
            'A rough yearly estimate in Malaysian ringgit for a diploma student. Your consultant gives a written quote for your exact course.',
            'Costs depend on the course and institution. Your consultant gives you a written estimate for tuition, living costs and our fee before you pay anything.',
            'Get my exact estimate',
            'Tuition · Housing · Living costs · Student Pass · Our fee',
            'All five in one written estimate for your course, free and before you decide.',
            'Ask for my estimate',
            'Team and questions',
            'Meet your consultants',
            'Visit us or call today',
            'Explore options',
            'Universities and colleges in Malaysia: course shortlist, admission application and document check.',
            'Start here',
            'Your EMGS Student Pass and eVAL application, prepared and followed with you.',
            'Diplomas and degrees in Singapore, with Student\'s Pass (ICA) guidance.',
            'Explore Singapore',
            'Tourist, business and student visa guidance with a document checklist.',
            'Ask about a visa',
            'Student fares and group bookings. Send your dates, we reply with options.',
            'Get a fare quote',
            'Student hostels, shared rooms and airport arrival guidance.',
            'Ask about housing',
            'Holiday and group tour packages in Bangladesh and abroad.',
            'Get a package',
            'Singapore Student\'s Pass (ICA) guidance and a document checklist.',
            'Hotels, student hostels and shared rooms, confirmed with you before booking.',
            'Historical sites, beaches, hills and forests, with help planning your trip.',
        ],
    ];

    public function __construct(private PageCatalog $catalog) {}

    /**
     * @param  array<string, mixed>  $payload  the page as it is being edited
     * @return array{texts: list<array{source: string, locale: string, value: string}>, photos: list<array{label: string, url: string}>, links: array<string, string>}
     */
    public function of(string $page, array $payload): array
    {
        $texts = [];
        foreach (array_keys((array) config('localization.supported')) as $locale) {
            foreach (array_intersect_key(OverridableTranslationLoader::overrides($locale), array_flip(self::TEXTS[$page] ?? [])) as $source => $value) {
                $texts[] = ['source' => (string) $source, 'locale' => $locale, 'value' => (string) $value];
            }
        }

        $photos = [];
        foreach (array_filter(array_diff_key($payload['images'] ?? [], $this->catalog->images($page))) as $key => $path) {
            $photos[] = ['label' => PagePhotos::RETIRED[$page][$key] ?? $key, 'url' => PagePhotos::uploadedUrl($path, true)];
        }

        return ['texts' => $texts, 'photos' => $photos, 'links' => array_filter(array_diff_key($payload['links'] ?? [], $this->catalog->links($page)))];
    }
}
