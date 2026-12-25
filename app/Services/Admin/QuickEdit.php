<?php

namespace App\Services\Admin;

use App\Models\ContentEntry;
use App\Models\Course;
use App\Models\Destination;
use App\Models\EligibilityRule;
use App\Models\Offer;
use App\Models\TeamMember;
use App\Models\TourPackage;
use App\Models\User;
use App\Services\ActivityRecorder;
use App\Services\Content\ContentPublisher;
use App\Services\Content\FreeSlug;
use App\Services\Travel\TourPackageEditor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Small changes made straight from an admin list: price, order, on/off and "duplicate".
 * Publishing from a list follows the same rules as publishing from the form.
 */
class QuickEdit
{
    /**
     * type => model, permissions (one is enough), columns that may change, and the
     * column that names a copy (null when the list has no "duplicate").
     *
     * @var array<string, array{model: class-string<Model>, can: list<string>, on: ?string, order: ?string, price: ?string, copy: ?string}>
     */
    public const TYPES = [
        'offer' => ['model' => Offer::class, 'can' => ['content.manage'], 'on' => 'is_published', 'order' => 'sort_order', 'price' => null, 'copy' => 'title'],
        'destination' => ['model' => Destination::class, 'can' => ['content.manage', 'master-data.manage'], 'on' => 'is_published', 'order' => 'sort_order', 'price' => null, 'copy' => 'name'],
        'tour-package' => ['model' => TourPackage::class, 'can' => ['tour-packages.manage'], 'on' => 'is_published', 'order' => 'sort_order', 'price' => 'price_adult', 'copy' => 'title'],
        'team-member' => ['model' => TeamMember::class, 'can' => ['content.manage'], 'on' => 'is_published', 'order' => 'sort_order', 'price' => null, 'copy' => null],
        'content' => ['model' => ContentEntry::class, 'can' => ['content.manage'], 'on' => 'status', 'order' => 'sort_order', 'price' => null, 'copy' => 'title'],
        'course' => ['model' => Course::class, 'can' => ['courses.manage'], 'on' => 'is_active', 'order' => null, 'price' => 'tuition_fee_myr', 'copy' => 'name'],
        'eligibility-rule' => ['model' => EligibilityRule::class, 'can' => ['courses.manage'], 'on' => 'is_active', 'order' => 'sort_order', 'price' => null, 'copy' => 'study_level'],
    ];

    public function __construct(private ActivityRecorder $activity, private ContentPublisher $publisher, private TourPackageEditor $packages) {}

    public static function allowed(?User $user, string $type): bool
    {
        return $user !== null && isset(self::TYPES[$type]) && $user->canAny(self::TYPES[$type]['can']);
    }

    public static function isOn(string $type, Model $record): bool
    {
        $value = $record->getAttribute((string) self::TYPES[$type]['on']);

        return $record instanceof ContentEntry ? $value === ContentEntry::STATUS_PUBLISHED : (bool) $value;
    }

    /**
     * @param  array{price?: string|null, order?: int|string|null, on?: bool|null}  $changes  only the keys sent are changed
     *
     * @throws ValidationException when the record is not ready to be published
     */
    public function update(string $type, Model $record, array $changes, User $actor): void
    {
        $columns = self::TYPES[$type];
        DB::transaction(function () use ($type, $record, $changes, $columns, $actor): void {
            foreach (['price', 'order'] as $field) {
                if ($columns[$field] !== null && array_key_exists($field, $changes)) {
                    $record->setAttribute($columns[$field], $field === 'order' ? (int) $changes[$field] : $changes[$field]);
                }
            }
            $turn = isset($changes['on']) && $changes['on'] !== self::isOn($type, $record) ? $changes['on'] : null;
            if (! $record instanceof ContentEntry) {
                if ($turn !== null) {
                    $record->setAttribute((string) $columns['on'], $turn);
                }
                $blockers = self::isOn($type, $record) ? self::blockers($record) : [];
                if ($blockers !== []) {
                    throw ValidationException::withMessages(['quick' => $blockers]);
                }
            }
            $changed = array_keys($record->getDirty());
            $record->save();
            if ($record instanceof ContentEntry && $turn !== null) {
                $turn ? $this->publisher->publish($record, $actor) : $this->publisher->setStatus($record, ContentEntry::STATUS_DRAFT, $actor);
            }
            if ($changed !== []) {
                $this->activity->record($actor, $type.'.quick-edited', $record, ['fields' => $changed]);
            }
        });
    }

    /** A copy is always a draft (or switched off), with its own web address and photo file. */
    public function duplicate(string $type, Model $record, User $actor): Model
    {
        if ($record instanceof TourPackage) {
            return $this->packages->duplicate($record, $actor);
        }

        return DB::transaction(function () use ($type, $record, $actor): Model {
            $name = (string) self::TYPES[$type]['copy'];
            $copy = $record->replicate(['is_published', 'is_featured', 'cover_image_path', 'consent_reference', 'consent_recorded_at']);
            if ($type !== 'eligibility-rule') {
                $copy->setAttribute($name, $this->freeName($record, $name));
            }
            if (array_key_exists('slug', $record->getAttributes())) {
                $among = $record->newQuery()->when($record instanceof ContentEntry, fn ($query) => $query->where('type', $record->type->value));
                $copy->setAttribute('slug', FreeSlug::make($copy->getAttribute($name), $among, $type));
            }
            if ($record instanceof ContentEntry) {
                $attributes = $copy->only(array_intersect($copy->getFillable(), array_keys($copy->getAttributes())));
                $entry = new ContentEntry;
                $entry->type = $record->type;

                return $this->publisher->save($entry, $attributes, $record->gallery()->pluck('media_assets.id')->map(fn ($id): int => (int) $id)->all(), $actor);
            }
            $copy->setAttribute((string) self::TYPES[$type]['on'], false);
            if ($record instanceof Destination && $record->cover_image_path !== null) {
                $target = 'destinations/'.Str::random(40).'.'.pathinfo($record->cover_image_path, PATHINFO_EXTENSION);
                $copy->setAttribute('cover_image_path', Storage::disk('public')->exists($record->cover_image_path) && Storage::disk('public')->copy($record->cover_image_path, $target) ? $target : null);
            }
            $copy->save();
            $this->activity->record($actor, $type.'.duplicated', $copy, ['from' => $record->getKey()]);

            return $copy;
        });
    }

    /** @return list<string> */
    private static function blockers(Model $record): array
    {
        return array_values(array_filter([
            ($record instanceof Offer || $record instanceof Destination || $record instanceof TourPackage) && blank($record->summary)
                ? __('Write a short summary before publishing.') : null,
            $record instanceof TourPackage && blank($record->price_adult) ? __('Enter the price per adult before publishing.') : null,
        ]));
    }

    private function freeName(Model $record, string $column): string
    {
        $base = Str::limit((string) $record->getAttribute($column), 120, '');
        $name = $base.' ('.__('copy').')';
        for ($number = 2; $record->newQuery()->where($column, $name)->exists(); $number++) {
            $name = $base.' ('.__('copy').' '.$number.')';
        }

        return $name;
    }
}
