<?php

namespace App\Models;

use App\Services\PhoneNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * SMS and WhatsApp consent for one phone number, found by a keyed hash so the
 * number is not stored a second time. An opt-out always wins over consent.
 */
class MessageContact extends Model
{
    /** @var list<string> */
    protected $fillable = ['phone_hash', 'token', 'locale', 'consented_at', 'consent_source', 'consent_recorded_by', 'opted_out_at'];

    /** @var list<string> */
    protected $hidden = ['phone_hash', 'token'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['consented_at' => 'datetime', 'opted_out_at' => 'datetime'];
    }

    public static function findByPhone(?string $phone): ?self
    {
        $e164 = PhoneNumber::e164($phone);

        return $e164 === null ? null : self::query()->where('phone_hash', self::hash($e164))->first();
    }

    public static function forPhone(string $e164): self
    {
        return self::query()->firstOrCreate(['phone_hash' => self::hash($e164)], ['token' => Str::random(10)]);
    }

    public function allowsMessages(): bool
    {
        return $this->consented_at !== null && $this->opted_out_at === null;
    }

    public function recordConsent(string $source, ?string $locale = null, ?User $staff = null): void
    {
        $this->fill(array_filter(['locale' => in_array($locale, ['bn', 'en'], true) ? $locale : null]));
        if ($this->consented_at === null) {
            $this->fill(['consented_at' => now(), 'consent_source' => $source, 'consent_recorded_by' => $staff?->getKey()]);
        }
        $this->save();
    }

    /** The customer's own choice, from the link in a message or their account. */
    public function choose(bool $wantsMessages): void
    {
        $wantsMessages
            ? $this->forceFill(['opted_out_at' => null, 'consented_at' => $this->consented_at ?? now(), 'consent_source' => $this->consent_source ?? 'customer'])->save()
            : $this->forceFill(['opted_out_at' => $this->opted_out_at ?? now()])->save();
    }

    private static function hash(string $e164): string
    {
        return hash_hmac('sha256', $e164, (string) config('app.key'));
    }
}
