<?php

namespace App\Models;

use App\Services\Billing\Money;
use App\Services\Billing\OfficeDate;
use Database\Factories\TourPackageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A tour package made by staff, with a price in BDT and a day-by-day plan.
 * Shown publicly only once published.
 */
class TourPackage extends Model
{
    /** @use HasFactory<TourPackageFactory> */
    use HasFactory;

    public const CURRENCY = 'BDT';

    /** Folder on the public disk. */
    public const IMAGE_FOLDER = 'tour-packages';

    public const MAX_IMAGES = 12;

    /** Length filter on the public list: key => [label, from days, to days]. */
    public const LENGTHS = [
        'short' => ['Up to 3 days', 1, 3],
        'week' => ['4 to 7 days', 4, 7],
        'long' => ['8 days or more', 8, 65535],
    ];

    private const TRANSLATED = ['title', 'destination', 'summary', 'included', 'not_included', 'terms'];

    /** @var list<string> */
    protected $fillable = [
        'title', 'title_bn', 'slug', 'destination', 'destination_bn', 'days', 'nights', 'price_adult', 'price_child',
        'cover_image_alt', 'summary', 'summary_bn', 'included', 'included_bn', 'not_included', 'not_included_bn',
        'departure_dates', 'seats', 'terms', 'terms_bn', 'meta_title', 'meta_description', 'sort_order',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'days' => 'integer', 'nights' => 'integer', 'seats' => 'integer', 'sort_order' => 'integer',
            'price_adult' => 'decimal:2', 'price_child' => 'decimal:2',
            'departure_dates' => 'array', 'is_published' => 'boolean',
        ];
    }

    /** @return HasMany<TourPackageDay, $this> */
    public function planDays(): HasMany
    {
        return $this->hasMany(TourPackageDay::class)->orderBy('position');
    }

    /** @return HasMany<TourPackageImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(TourPackageImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<ServiceEnquiry, $this> */
    public function enquiries(): HasMany
    {
        return $this->hasMany(ServiceEnquiry::class);
    }

    /** @param Builder<TourPackage> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** A text in the visitor's language; Bengali falls back to English. */
    public function localized(string $field): ?string
    {
        $bengali = app()->getLocale() === 'bn' && in_array($field, self::TRANSLATED, true) ? $this->getAttribute($field.'_bn') : null;
        $value = filled($bengali) ? $bengali : $this->getAttribute($field);

        return filled($value) ? (string) $value : null;
    }

    /** @return list<string> one entry per line of a list field */
    public function points(string $field): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->localized($field)) ?: []), fn (string $line): bool => $line !== ''));
    }

    /** @return list<string> departure dates (Y-m-d) from today on */
    public function upcomingDepartures(): array
    {
        return array_values(array_filter($this->departure_dates ?? [], fn (string $date): bool => $date >= OfficeDate::today()));
    }

    public function lengthLabel(): string
    {
        return implode(' / ', array_filter([
            trans_choice('{1} :count day|[2,*] :count days', $this->days),
            $this->nights > 0 ? trans_choice('{1} :count night|[2,*] :count nights', $this->nights) : null,
        ]));
    }

    /** "BDT 12,500" for whole amounts, "BDT 12,500.50" otherwise. */
    public static function priceLabel(?string $price): ?string
    {
        return $price === null ? null : Str::replaceEnd('.00', '', Money::format($price, self::CURRENCY));
    }

    public function coverUrl(): ?string
    {
        return $this->cover_image_path === null ? null : Storage::disk('public')->url($this->cover_image_path);
    }

    /** A free address made from the wanted text, with -2, -3 … when it is taken. */
    public static function freeSlug(string $text, ?int $exceptId = null): string
    {
        $base = Str::limit(Str::slug($text), 150, '') ?: 'tour-package';
        $slug = $base;
        for ($number = 2; self::query()->where('slug', $slug)->when($exceptId !== null, fn (Builder $query) => $query->whereKeyNot($exceptId))->exists(); $number++) {
            $slug = $base.'-'.$number;
        }

        return $slug;
    }
}
