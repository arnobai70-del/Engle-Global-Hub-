<?php

namespace App\Services\Content;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Makes a web address from a title, with -2, -3 … when it is already taken.
 */
class FreeSlug
{
    /**
     * @param  Builder<covariant Model>  $among  the records that must not share the address
     */
    public static function make(string $text, Builder $among, string $fallback, int $limit = 150): string
    {
        $base = trim(Str::limit(Str::slug($text), $limit, ''), '-') ?: $fallback;
        $slug = $base;
        for ($number = 2; $among->clone()->where('slug', $slug)->exists(); $number++) {
            $slug = $base.'-'.$number;
        }

        return $slug;
    }
}
