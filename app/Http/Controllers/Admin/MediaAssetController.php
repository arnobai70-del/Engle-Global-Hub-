<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaAsset;
use App\Services\ActivityRecorder;
use App\Services\Content\FormPhoto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\View\View;

class MediaAssetController extends Controller
{
    public function __construct(private ActivityRecorder $activity) {}

    public function index(Request $request): View
    {
        $collection = array_key_exists((string) $request->query('collection'), MediaAsset::COLLECTIONS) ? (string) $request->query('collection') : '';

        return view('admin.media.index', [
            'assets' => MediaAsset::query()->when($collection !== '', fn ($query) => $query->where('collection', $collection))
                ->orderBy('collection')->orderBy('sort_order')->latest('id')->paginate(36)->withQueryString(),
            'collection' => $collection,
        ]);
    }

    /** Photos for the "choose from the library" window inside the admin forms. */
    public function picker(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $assets = MediaAsset::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('alt_text', 'like', '%'.$search.'%')->orWhere('original_name', 'like', '%'.$search.'%')->orWhere('caption', 'like', '%'.$search.'%')))
            ->latest('id')->simplePaginate(24);

        return response()->json([
            'photos' => $assets->getCollection()->map(fn (MediaAsset $asset): array => ['id' => $asset->getKey(), 'url' => $asset->url(), 'alt' => $asset->alt_text])->values(),
            'more' => $assets->hasMorePages(),
        ]);
    }

    public function store(Request $request, FormPhoto $photos): RedirectResponse
    {
        $data = $request->validate([
            'image' => ['required', File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(4096)],
            'alt_text' => ['required', 'string', 'max:200'],
            'caption' => ['nullable', 'string', 'max:300'],
            'collection' => ['required', Rule::in(array_keys(MediaAsset::COLLECTIONS))],
        ]);

        $photos->add($request->file('image'), $data['alt_text'], $data['collection'], $data['caption'] ?? null, $request->user());

        return back()->with('status', 'Image uploaded as a draft.');
    }

    public function update(Request $request, MediaAsset $asset): RedirectResponse
    {
        $data = $request->validate([
            'alt_text' => ['required', 'string', 'max:200'],
            'caption' => ['nullable', 'string', 'max:300'],
            'collection' => ['required', Rule::in(array_keys(MediaAsset::COLLECTIONS))],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
        ]);

        $asset->fill($data);
        $asset->is_published = $request->boolean('is_published');
        $asset->save();
        $this->activity->record($request->user(), 'media.updated', $asset, ['published' => $asset->is_published]);

        return back()->with('status', 'Image updated.');
    }

    public function destroy(Request $request, MediaAsset $asset): RedirectResponse
    {
        $this->activity->record($request->user(), 'media.deleted', $asset, ['collection' => $asset->collection]);
        $asset->delete();
        Storage::disk('public')->delete($asset->path);

        return back()->with('status', 'Image deleted.');
    }
}
