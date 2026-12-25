<?php

namespace App\Services\Travel;

use App\Http\Requests\Admin\SaveTourPackageRequest;
use App\Models\TourPackage;
use App\Models\User;
use App\Services\ActivityRecorder;
use App\Services\Content\FormPhoto;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Saves, copies and deletes tour packages together with their plan and photos.
 */
class TourPackageEditor
{
    public function __construct(private ActivityRecorder $activity, private FormPhoto $photos) {}

    public function save(TourPackage $package, SaveTourPackageRequest $request): TourPackage
    {
        $data = $request->validated();
        $isNew = ! $package->exists;
        $before = $package->price_adult;
        $stored = [];
        $obsolete = [];

        try {
            DB::transaction(function () use ($package, $data, $request, $isNew, &$stored, &$obsolete): void {
                $package->fill(collect($data)->except(['cover_image', 'cover_image_library', 'gallery_images', 'remove_images', 'plan', 'slug'])->all());
                // The address stays the same when the title changes, so shared links keep working.
                $package->slug = $data['slug'] ?? ($isNew ? TourPackage::freeSlug($data['title']) : $package->slug);
                $package->is_published = $request->willBePublished();
                if ($isNew) {
                    $package->created_by_user_id = $request->user()->getKey();
                }
                $cover = $this->photos->path($request, 'cover_image', TourPackage::IMAGE_FOLDER);
                if ($cover !== null) {
                    $obsolete[] = $package->cover_image_path;
                    $package->cover_image_path = $stored[] = $cover;
                }
                $package->save();
                $this->replacePlan($package, $data['plan']);

                foreach ($package->images()->whereKey($data['remove_images'] ?? [])->get() as $image) {
                    $obsolete[] = $image->path;
                    $image->delete();
                }
                $order = (int) $package->images()->max('sort_order');
                foreach ($request->file('gallery_images', []) as $file) {
                    $package->images()->create(['path' => $stored[] = $this->store($file), 'alt_text' => $package->title, 'sort_order' => ++$order]);
                }
            });
        } catch (Throwable $exception) {
            $this->disk()->delete($stored);

            throw $exception;
        }
        $this->disk()->delete(array_filter($obsolete));
        $this->activity->record($request->user(), $isNew ? 'tour-package.created' : 'tour-package.updated', $package, [
            'slug' => $package->slug, 'published' => $package->is_published, 'price_before' => $before, 'price_after' => $package->price_adult,
        ]);

        return $package;
    }

    /** Copies everything, photos included, as a new draft. */
    public function duplicate(TourPackage $package, User $actor): TourPackage
    {
        $stored = [];

        try {
            $copy = DB::transaction(function () use ($package, $actor, &$stored): TourPackage {
                $title = Str::limit($package->title, 140, '').' (copy)';
                $copy = $package->replicate(['is_published', 'created_by_user_id']);
                $copy->forceFill([
                    'title' => $title, 'slug' => TourPackage::freeSlug($title), 'is_published' => false, 'created_by_user_id' => $actor->getKey(),
                    'cover_image_path' => $package->cover_image_path === null ? null : $stored[] = $this->copyFile($package->cover_image_path),
                ])->save();
                $this->replacePlan($copy, $package->planDays->map->only(['title', 'title_bn', 'description', 'description_bn'])->all());
                foreach ($package->images as $image) {
                    $copy->images()->create(['path' => $stored[] = $this->copyFile($image->path), 'alt_text' => $image->alt_text, 'sort_order' => $image->sort_order]);
                }

                return $copy;
            });
        } catch (Throwable $exception) {
            $this->disk()->delete($stored);

            throw $exception;
        }
        $this->activity->record($actor, 'tour-package.duplicated', $copy, ['from' => $package->slug, 'slug' => $copy->slug]);

        return $copy;
    }

    /** Enquiries keep the package name and prices they were sent with. */
    public function delete(TourPackage $package, User $actor): void
    {
        $paths = $package->images()->pluck('path')->push($package->cover_image_path)->filter()->all();
        $this->activity->record($actor, 'tour-package.deleted', $package, ['slug' => $package->slug, 'title' => $package->title]);
        $package->delete();
        $this->disk()->delete($paths);
    }

    /** @param iterable<int, array<string, string|null>> $days */
    private function replacePlan(TourPackage $package, iterable $days): void
    {
        $package->planDays()->delete();
        foreach ($days as $index => $day) {
            $package->planDays()->create([...$day, 'position' => $index + 1]);
        }
    }

    private function store(UploadedFile $file): string
    {
        return $file->store(TourPackage::IMAGE_FOLDER, 'public') ?: throw new RuntimeException('The photo could not be saved.');
    }

    private function copyFile(string $path): string
    {
        $target = TourPackage::IMAGE_FOLDER.'/'.Str::random(40).'.'.pathinfo($path, PATHINFO_EXTENSION);
        if (! $this->disk()->copy($path, $target)) {
            throw new RuntimeException('A photo could not be copied.');
        }

        return $target;
    }

    private function disk(): Filesystem
    {
        return Storage::disk('public');
    }
}
