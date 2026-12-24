<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One day in the plan of a tour package. */
class TourPackageDay extends Model
{
    /** @var list<string> */
    protected $fillable = ['position', 'title', 'title_bn', 'description', 'description_bn'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    /** @return BelongsTo<TourPackage, $this> */
    public function tourPackage(): BelongsTo
    {
        return $this->belongsTo(TourPackage::class);
    }

    public function localized(string $field): ?string
    {
        $bengali = app()->getLocale() === 'bn' ? $this->getAttribute($field.'_bn') : null;

        return filled($bengali) ? $bengali : $this->getAttribute($field);
    }
}
