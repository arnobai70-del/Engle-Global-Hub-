<?php

namespace App\Http\Controllers\Tour;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tour\SearchToursRequest;
use App\Services\Integrations\ProviderStatus;
use App\Services\Tour\TourSearchService;
use App\Services\Travel\TravelPageContent;
use App\Services\Travel\TravelServiceRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class TourSearchController extends Controller
{
    public function __invoke(
        SearchToursRequest $request,
        TravelServiceRegistry $registry,
        TourSearchService $searchService,
        TravelPageContent $content, ProviderStatus $providerStatus,
    ): View|RedirectResponse {
        $service = $registry->all()['tours'];
        $criteria = $request->validated();

        // Without a connected provider there are no real results: never render sample data as results.
        if ($providerStatus->of('tours') !== ProviderStatus::LIVE) {
            return redirect()->route('tours.index')->with('api_waiting', __('Online search is waiting for the provider API. Please send an enquiry and our team will help you.'));
        }

        return view('tours.results', [
            'criteria' => $criteria,
            'tours' => $searchService->search($criteria),
            'pageContent' => $content->for('tours'),
        ]);
    }
}
