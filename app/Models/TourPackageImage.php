<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** A gallery photo of a tour package. */
class TourPackageImage extends Model
{
    /** @var list<string> */
    protected $fillable = ['path', 'alt_text', 'sort_order'];

    /** @return BelongsTo<TourPackage, $this> */
    public function tourPackage(): BelongsTo
    {
        return $this->belongsTo(TourPackage::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
