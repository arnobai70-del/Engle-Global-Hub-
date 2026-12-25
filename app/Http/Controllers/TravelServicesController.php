<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Feature\FeatureManager;
use App\Services\Integrations\ProviderStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The hub for every travel, visa and transport service. Each card links to the
 * service's own page and shows the real provider state from {@see ProviderStatus}.
 */
class TravelServicesController extends Controller
{
    public function __invoke(Request $request, ProviderStatus $status, FeatureManager $features): View
    {
        $user = $request->user();
        $user = $user instanceof User ? $user : null;
        $visible = fn (string $feature): bool => $features->isVisibleTo($feature, $user);

        $card = fn (string $key, string $title, string $icon, string $summary, string $state, string $href, string $cta): array => compact('key', 'title', 'icon', 'summary', 'state', 'href', 'cta');
        $enquiry = ProviderStatus::ENQUIRY;

        $groups = [
            __('Flights, hotels & tours') => array_values(array_filter([
                $visible('flights') ? $card('flights', __('Air Ticket'), 'plane', __('Search fares when the flight provider is live, or ask our team for a quote.'), $status->of('flights', $user), route('services.show', 'air-ticket'), 'View air tickets') : null,
                $visible('flights') ? $card('business-class', __('Business Class'), 'seat', __('Business class fares quoted personally by our team.'), $enquiry, route('services.show', 'business-class'), 'View business class') : null,
                $visible('hotels') ? $card('hotels', __('Hotels & Homes'), 'bed', __('Hotel availability and booking from a live supplier once connected.'), $status->of('hotels', $user), route('hotels.index'), __('View hotels')) : null,
                $visible('tours') ? $card('tours', __('Tours'), 'mountain', __('City tours, culture, adventure and family activities.'), $status->of('tours', $user), route('tours.index'), __('View tours')) : null,
                $card('holiday-packages', __('Holiday Packages'), 'sun', __('Flights, hotels and tours planned together.'), $enquiry, route('services.show', 'holiday-packages'), 'View holiday packages'),
                $card('group-tours', __('Group Tours'), 'group', __('Tours for friends, families, students and companies.'), $enquiry, route('services.show', 'group-tours'), 'View group tours'),
                $card('private-tours', __('Private Tours'), 'mountain', __('Your own schedule, transport and guide.'), $enquiry, route('services.show', 'private-tours'), 'View private tours'),
            ])),
            __('Visas') => array_values(array_filter([
                $card('tourist-visa', __('Tourist Visa'), 'passport', __('Checklist and document preparation for 21 destinations.'), $enquiry, route('services.show', 'tourist-visa'), 'View tourist visa'),
                $card('business-visa', __('Business Visa'), 'briefcase', __('Preparation support for business visits and conferences.'), $enquiry, route('services.show', 'business-visa'), 'View business visa'),
                $visible('visa') ? $card('work-visa', __('Work Visa'), 'visa', __('Work permit and job visa information with a consultation.'), $enquiry, route('work-visa.index'), __('View work visa')) : null,
                $card('student-visa', __('Student Visa'), 'cap', __('Study abroad consultancy, with Malaysia as our main destination, then Singapore.'), $enquiry, route('services.show', 'student-visa'), 'View student visa'),
                $visible('visa') ? $card('visa-info', __('Visa information'), 'globe', __('Live, trip-specific visa requirements need a visa information provider.'), $status->of('visa', $user), route('visa.index'), __('View visa information')) : null,
            ])),
            __('Transport') => [
                $card('trains', __('Trains'), 'train', __('Train ticket support for your route and dates.'), $enquiry, route('services.show', 'trains'), 'View trains'),
                $card('bus', __('Bus'), 'bus', __('Bus tickets for local and cross-border routes.'), $enquiry, route('services.show', 'bus'), 'View bus'),
                $card('cars', __('Cars'), 'car', __('Car hire and airport transfers with a driver.'), $enquiry, route('services.show', 'cars'), 'View cars'),
                $card('bike', __('Bike'), 'bike', __('Bike rental support for local trips.'), $enquiry, route('services.show', 'bike'), 'View bike'),
            ],
        ];

        return view('travel.index', [
            'groups' => $groups,
            'visaInfoVisible' => $visible('visa'),
            'contactVisible' => $visible('support'),
        ]);
    }
}
