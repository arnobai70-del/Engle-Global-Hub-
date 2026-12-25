<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveTourPackageRequest;
use App\Models\TourPackage;
use App\Services\Admin\WorkQueues;
use App\Services\Travel\TourPackageEditor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TourPackageController extends Controller
{
    public function __construct(private TourPackageEditor $editor) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));
        $like = '%'.addcslashes($search, '%_\\').'%';

        return view('admin.tour-packages.index', [
            'packages' => TourPackage::query()->withCount(['enquiries', 'planDays'])
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query->where('title', 'like', $like)->orWhere('title_bn', 'like', $like)->orWhere('destination', 'like', $like)))
                ->tap(fn ($query) => app(WorkQueues::class)->narrow($query, $request))
                ->orderBy('sort_order')->latest('id')->paginate(25)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return $this->form(new TourPackage);
    }

    public function store(SaveTourPackageRequest $request): RedirectResponse
    {
        return $this->toEdit($this->editor->save(new TourPackage, $request));
    }

    public function edit(TourPackage $tourPackage): View
    {
        return $this->form($tourPackage);
    }

    public function update(SaveTourPackageRequest $request, TourPackage $tourPackage): RedirectResponse
    {
        return $this->toEdit($this->editor->save($tourPackage, $request));
    }

    /** The public page as visitors will see it, also for a draft. */
    public function preview(TourPackage $tourPackage): View
    {
        return view('tour-packages.show', ['package' => $tourPackage->load(['planDays', 'images']), 'preview' => true]);
    }

    public function duplicate(Request $request, TourPackage $tourPackage): RedirectResponse
    {
        return redirect()->route('admin.tour-packages.edit', $this->editor->duplicate($tourPackage, $request->user()))
            ->with('status', __('Package copied as a draft.'));
    }

    public function destroy(Request $request, TourPackage $tourPackage): RedirectResponse
    {
        $this->editor->delete($tourPackage, $request->user());

        return redirect()->route('admin.tour-packages.index')->with('status', __('Package deleted.'));
    }

    private function form(TourPackage $package): View
    {
        return view('admin.tour-packages.form', [
            'package' => $package,
            'images' => $package->exists ? $package->images : collect(),
            'planRows' => $package->exists ? $package->planDays->map->only(['title', 'title_bn', 'description', 'description_bn'])->all() : [],
            'destinations' => TourPackage::query()->distinct()->orderBy('destination')->pluck('destination'),
        ]);
    }

    private function toEdit(TourPackage $package): RedirectResponse
    {
        return redirect()->route('admin.tour-packages.edit', $package)
            ->with('status', $package->is_published ? __('Saved. The package is on the website.') : __('Saved as a draft. It is not on the website.'));
    }
}
