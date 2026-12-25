<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One saved state of a public page: the waiting draft, or a version that was live.
 *
 * @property string $page
 * @property array<string, mixed> $payload
 */
class PageRevision extends Model
{
    public const DRAFT = 'draft';

    public const PUBLISHED = 'published';

    /** @var list<string> */
    protected $fillable = ['page', 'status', 'payload', 'user_id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['payload' => 'array'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
