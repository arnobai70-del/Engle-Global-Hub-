<?php

namespace App\Http\Controllers;

use App\Enums\BusinessService;
use App\Http\Requests\StoreTourPackageEnquiryRequest;
use App\Models\ServiceEnquiry;
use App\Models\TourPackage;
use App\Notifications\NewLeadReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Tour packages made by our own staff (the live tour search is /tours). Asking for a
 * package only creates an enquiry; staff confirm the booking.
 */
class TourPackageController extends Controller
{
    public const PER_PAGE = 24;

    public function index(Request $request): View
    {
        $places = TourPackage::query()->published()->orderBy('destination')->get(['destination', 'destination_bn'])->unique('destination')->values();
        $destination = $request->query('destination');
        $destination = is_string($destination) && $places->contains('destination', $destination) ? $destination : null;
        $length = $request->query('length');
        $length = is_string($length) && isset(TourPackage::LENGTHS[$length]) ? $length : null;
        $maxPrice = $request->query('max_price');
        $maxPrice = is_string($maxPrice) && preg_match('/^[1-9][0-9]{0,8}$/', $maxPrice) === 1 ? (int) $maxPrice : null;

        return view('tour-packages.index', [
            'packages' => TourPackage::query()->published()
                ->when($destination !== null, fn ($query) => $query->where('destination', $destination))
                ->when($length !== null, fn ($query) => $query->whereBetween('days', [TourPackage::LENGTHS[$length][1], TourPackage::LENGTHS[$length][2]]))
                ->when($maxPrice !== null, fn ($query) => $query->where('price_adult', '<=', $maxPrice))
                ->orderBy('sort_order')->latest('id')->paginate(self::PER_PAGE)->withQueryString(),
            'places' => $places,
            'filters' => ['destination' => $destination, 'length' => $length, 'max_price' => $maxPrice],
            'isFiltered' => $destination !== null || $length !== null || $maxPrice !== null,
        ]);
    }

    public function show(string $slug): View
    {
        return view('tour-packages.show', [
            'package' => TourPackage::query()->published()->where('slug', $slug)->with(['planDays', 'images'])->firstOrFail(),
            'preview' => false,
        ]);
    }

    public function enquire(StoreTourPackageEnquiryRequest $request): RedirectResponse
    {
        $package = $request->package();
        $data = $request->validated();

        $enquiry = (new ServiceEnquiry)->fill([
            'reference' => $this->newReference(),
            'service' => BusinessService::TourPackage,
            'category' => 'holiday_package',
            'user_id' => $request->user()?->getKey(),
            'route_or_destination' => $package->destination,
            'travel_date' => $data['travel_date'] ?? null,
            'travellers' => (int) $data['adults'] + (int) $data['children'],
            'full_name' => $data['full_name'],
            'email' => filled($data['email'] ?? null) ? strtolower(trim((string) $data['email'])) : null,
            'phone' => $data['phone'],
            'message' => $data['message'] ?? null,
            'consented_at' => now(),
        ]);
        // From the server, never from the form: the package and its prices at this moment.
        $enquiry->forceFill([
            'tour_package_id' => $package->getKey(),
            'package_title' => $package->title,
            'package_price_adult' => $package->price_adult,
            'package_price_child' => $package->price_child,
            'package_adults' => (int) $data['adults'],
            'package_children' => (int) $data['children'],
        ])->save();
        NewLeadReceived::notifyTeam($enquiry, 'Tour package: '.$package->title);

        return redirect()->to(route('tour-packages.show', $package->slug).'#book')->with('lead_reference', $enquiry->reference);
    }

    private function newReference(): string
    {
        do {
            $reference = 'EGH-SQ-'.Str::upper(Str::random(10));
        } while (ServiceEnquiry::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
