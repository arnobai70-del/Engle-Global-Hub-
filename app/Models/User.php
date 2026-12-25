<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'account_type'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /**
     * Roles that work in the admin panel, as a role-middleware string.
     */
    public const BACK_OFFICE_ROLES = 'super-admin|admin|admission-consultant|visa-officer|crm-staff|content-editor|seo-manager|finance';

    /**
     * Anyone whose role holds one of these permissions handles money or accounts
     * and must use two-factor authentication, as must every admin.
     *
     * @var list<string>
     */
    public const TWO_FACTOR_PERMISSIONS = [
        'users.manage', 'roles.manage', 'payments.record', 'payments.verify',
        'refunds.request', 'refunds.approve', 'refunds.pay',
    ];

    /**
     * What a visitor said they are when signing up. It only chooses the welcome
     * path; access still comes from roles (agents must be approved by admin).
     *
     * @var array<string, string>
     */
    public const ACCOUNT_TYPES = [
        'student' => 'Student',
        'traveller' => 'Traveller',
        'agent' => 'Agent / B2B partner',
    ];

    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * The student profile explicitly linked to this login, if any.
     */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Whether this login works in the admin panel (any staff role).
     */
    public function isBackOffice(): bool
    {
        return $this->hasAnyRole(explode('|', self::BACK_OFFICE_ROLES));
    }

    /**
     * Staff roles of this login, the widest one first.
     *
     * @return list<string>
     */
    public function backOfficeRoles(): array
    {
        return array_values(array_intersect(explode('|', self::BACK_OFFICE_ROLES), $this->getRoleNames()->all()));
    }

    /** The role as people read it, for example "CRM Staff". A translation key. */
    public static function roleLabel(string $role): string
    {
        return str_replace(['Crm', 'Seo'], ['CRM', 'SEO'], ucwords(str_replace('-', ' ', $role)));
    }

    public function mainRole(): ?string
    {
        return $this->backOfficeRoles()[0] ?? $this->getRoleNames()->first();
    }

    public function requiresTwoFactor(): bool
    {
        return $this->hasAnyRole(['super-admin', 'admin']) || $this->hasAnyPermission(self::TWO_FACTOR_PERMISSIONS);
    }

    /**
     * True while two-factor authentication is required but not set up yet.
     */
    public function mustSetUpTwoFactor(): bool
    {
        return ! $this->hasEnabledTwoFactorAuthentication() && $this->requiresTwoFactor();
    }
}
