<?php

namespace App\Services\Content;

use App\Models\MediaAsset;
use App\Models\User;
use App\Services\ActivityRecorder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * The photo field of an admin form: a new upload, or a photo from the media library.
 */
class FormPhoto
{
    public function __construct(private ActivityRecorder $activity) {}

    /** @return array<string, list<mixed>> */
    public static function rules(string $field, int $maxKilobytes = 4096): array
    {
        return [
            $field => ['nullable', File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max($maxKilobytes)],
            $field.'_library' => ['nullable', 'integer', Rule::exists('media_assets', 'id')],
        ];
    }

    /**
     * For records that keep their own file. A library photo is copied, so deleting it
     * from the library later never breaks the page. Null when nothing was chosen.
     */
    public function path(Request $request, string $field, string $folder): ?string
    {
        if ($request->hasFile($field)) {
            return $request->file($field)->store($folder, 'public') ?: throw new RuntimeException('The photo could not be saved.');
        }
        $asset = MediaAsset::query()->find($request->integer($field.'_library'));
        if ($asset === null) {
            return null;
        }
        $target = $folder.'/'.Str::random(40).'.'.pathinfo($asset->path, PATHINFO_EXTENSION);
        if (! Storage::disk('public')->exists($asset->path) || ! Storage::disk('public')->copy($asset->path, $target)) {
            throw ValidationException::withMessages([$field.'_library' => __('This photo is no longer in the library. Choose another one.')]);
        }

        return $target;
    }

    /**
     * Like path(), for photos shown large on public pages: they are kept as WebP, at most
     * {@see WebPhoto::WIDTH} wide, with a smaller copy for phones.
     */
    public function webPath(Request $request, string $field, string $folder): ?string
    {
        $path = $this->path($request, $field, $folder);

        return $path === null ? null : app(WebPhoto::class)->prepare($path);
    }

    /**
     * For records that point at a library photo: the id to save. An upload becomes a new
     * library photo; "remove" clears it; otherwise the id chosen in the form is kept.
     */
    public function assetId(Request $request, string $field, ?int $chosenId, string $altText, string $collection = 'general'): ?int
    {
        if ($request->hasFile($field)) {
            return $this->add($request->file($field), $altText, $collection, null, $request->user())->getKey();
        }

        return $request->boolean('remove_'.$field) ? null : $chosenId;
    }

    public function add(UploadedFile $file, string $altText, string $collection, ?string $caption, User $actor): MediaAsset
    {
        $size = @getimagesize($file->getRealPath()) ?: [null, null];
        $asset = MediaAsset::query()->create([
            'collection' => $collection,
            'path' => $file->store('media', 'public'),
            'original_name' => mb_substr(basename($file->getClientOriginalName()), 0, 200),
            'mime_type' => (string) $file->getMimeType(),
            'size_bytes' => (int) $file->getSize(),
            'width' => $size[0],
            'height' => $size[1],
            'alt_text' => Str::limit($altText, 197),
            'caption' => $caption,
            'is_published' => false,
            'sort_order' => (int) MediaAsset::query()->where('collection', $collection)->max('sort_order') + 1,
            'uploaded_by_user_id' => $actor->getKey(),
        ]);
        $this->activity->record($actor, 'media.uploaded', $asset, ['collection' => $asset->collection]);

        return $asset;
    }
}
