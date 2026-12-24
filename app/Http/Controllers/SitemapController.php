<?php

namespace App\Http\Controllers;

use App\Enums\ContentType;
use App\Models\ContentEntry;
use App\Models\Destination;
use App\Models\Institution;
use App\Models\LegalDocument;
use App\Models\Offer;
use App\Models\TourPackage;
use App\Services\Consultancy\StudyCountries;
use App\Services\Content\PublicPageAvailability;
use App\Services\Feature\FeatureManager;
use App\Services\Travel\ServiceCatalog;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

class SitemapController extends Controller
{
    public function __invoke(FeatureManager $features, ServiceCatalog $catalog, PublicPageAvailability $availability): Response
    {
        $urls = [
            ['loc' => route('home'), 'priority' => '1.0'],
            ['loc' => route('terms'), 'priority' => '0.5'],
            ['loc' => route('why-us'), 'priority' => '0.7'],
            ['loc' => route('privacy'), 'priority' => '0.3'],
            ['loc' => route('b2b.info'), 'priority' => '0.4'],
        ];

        foreach ([
            'about' => ['route' => 'about', 'priority' => '0.7'],
            'support' => ['route' => 'support', 'priority' => '0.6'],
            'visa' => ['route' => 'work-visa.index', 'priority' => '0.7'],
            'student-consultancy' => ['route' => 'consultancy.malaysia', 'priority' => '0.9'],
        ] as $feature => $page) {
            if ($features->isVisibleTo($feature, null)) {
                $urls[] = [
                    'loc' => route($page['route']),
                    'priority' => $page['priority'],
                ];
            }
        }

        // Do not index unpublished or unverified company documents.
        if (LegalDocument::query()->publiclyVisible()->exists()) {
            $urls[] = ['loc' => route('legal-documents.index'), 'priority' => '0.4'];
        }

        $urls[] = ['loc' => route('travel-services.index'), 'priority' => '0.7'];
        foreach (['visa' => 'visa.index', 'hotels' => 'hotels.index', 'tours' => 'tours.index'] as $feature => $route) {
            if ($features->isVisibleTo($feature, null)) {
                $urls[] = ['loc' => route($route), 'priority' => '0.7'];
            }
        }
        foreach (array_keys($catalog->all()) as $slug) {
            $urls[] = ['loc' => route('services.show', $slug), 'priority' => '0.7'];
        }
        // Listing pages appear only once they have something published.
        foreach (['reviews.index' => '0.4', 'forums.index' => '0.4', 'rewards.index' => '0.4', 'map' => '0.3', 'mobile-app' => '0.3'] as $route => $priority) {
            if ($availability->isAvailable($route)) {
                $urls[] = ['loc' => route($route), 'priority' => $priority];
            }
        }

        if ($features->isVisibleTo('student-consultancy', null)) {
            $urls[] = ['loc' => route('consultancy.singapore'), 'priority' => '0.8'];
            foreach ([
                'consultancy.malaysia.guides.index' => '0.8', 'consultancy.malaysia.institutions.index' => '0.7', 'consultancy.guides.index' => '0.7', 'consultancy.institutions.index' => '0.6',
                // Planning tools appear once admin has entered the data they need.
                'consultancy.malaysia.eligibility' => '0.7', 'consultancy.malaysia.courses' => '0.7', 'consultancy.malaysia.cost-calculator' => '0.6', 'appointments.book' => '0.6',
            ] as $route => $priority) {
                if (Route::has($route) && $availability->isAvailable($route)) {
                    $urls[] = ['loc' => route($route), 'priority' => $priority];
                }
            }
            // Study destinations: only published and complete pages, plus their guides and institutions when they have any.
            $studyCountries = app(StudyCountries::class);
            foreach ($studyCountries->publicDestinations() as $code => $destination) {
                $urls[] = ['loc' => route('study-destinations.show', $destination->slug), 'priority' => '0.8'];
                if ($studyCountries->scopeGuides(ContentEntry::query()->published(ContentType::Guide), $code)->exists()) {
                    $urls[] = ['loc' => route('study-destinations.guides.index', $destination->slug), 'priority' => '0.6'];
                }
                if ($studyCountries->scopeInstitutions(Institution::query()->publiclyListed(), $code)->exists()) {
                    $urls[] = ['loc' => route('study-destinations.institutions.index', $destination->slug), 'priority' => '0.6'];
                }
            }
        }

        $published = ContentEntry::query()->where('status', ContentEntry::STATUS_PUBLISHED)
            ->whereNotIn('type', [ContentType::Faq->value, ContentType::PageSection->value])->get(['type', 'slug', 'location', 'updated_at', 'status', 'canonical_url']);
        foreach (['business-services' => ContentType::BusinessService, 'restaurants' => ContentType::Restaurant, 'inspiration' => ContentType::Inspiration, 'success-stories' => ContentType::SuccessStory] as $listing => $type) {
            if ($published->contains(fn (ContentEntry $entry): bool => $entry->type === $type)) {
                $urls[] = ['loc' => route($listing.'.index'), 'priority' => '0.5'];
            }
        }
        foreach ($published as $entry) {
            // Entries that declare another canonical URL are left to that URL.
            if ($entry->canonical_url === null && ($url = $entry->publicUrl()) !== null) {
                $urls[] = ['loc' => $url, 'priority' => $entry->type === ContentType::Guide ? '0.8' : '0.5', 'lastmod' => $entry->updated_at?->toAtomString()];
            }
        }

        if (Offer::query()->current()->exists()) {
            $urls[] = ['loc' => route('offers.index'), 'priority' => '0.6'];
        }

        $publishedDestinations = Destination::query()->published()
            ->whereHas('country', fn ($query) => $query->where('iso2', 'BD'))
            ->get(['slug', 'updated_at']);

        if ($publishedDestinations->isNotEmpty()) {
            $urls[] = ['loc' => route('explore-bangladesh.index'), 'priority' => '0.6'];

            foreach ($publishedDestinations as $destination) {
                $urls[] = [
                    'loc' => route('explore-bangladesh.show', $destination->slug),
                    'priority' => '0.5',
                    'lastmod' => $destination->updated_at?->toAtomString(),
                ];
            }
        }

        $packages = TourPackage::query()->published()->orderBy('id')->get(['slug', 'updated_at']);
        if ($packages->isNotEmpty()) {
            $urls[] = ['loc' => route('tour-packages.index'), 'priority' => '0.8'];
            foreach ($packages as $package) {
                $urls[] = ['loc' => route('tour-packages.show', $package->slug), 'priority' => '0.7', 'lastmod' => $package->updated_at?->toAtomString()];
            }
        }

        return response(
            view('seo.sitemap', ['urls' => $urls])->render(),
            200,
            [
                'Content-Type' => 'application/xml; charset=UTF-8',
                'Cache-Control' => 'public, max-age=3600',
            ],
        );
    }
}
