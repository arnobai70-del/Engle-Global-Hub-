<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Services\Feature\FeatureManager;
use Illuminate\Support\Facades\Route;

/**
 * Whether a person may open a named route, read from the route's own middleware.
 * Menus, search and dashboards ask here, so they always follow the server rules.
 */
class AdminAccess
{
    /** @var array<string, bool> */
    private array $known = [];

    public function __construct(private FeatureManager $features) {}

    public function allows(User $user, string $routeName): bool
    {
        return $this->known[$user->getKey().'|'.$routeName] ??= $this->check($user, $routeName);
    }

    private function check(User $user, string $routeName): bool
    {
        $route = Route::getRoutes()->getByName($routeName);
        if ($route === null) {
            return false;
        }

        foreach ($route->gatherMiddleware() as $middleware) {
            if (! is_string($middleware) || ! str_contains($middleware, ':')) {
                continue;
            }
            [$name, $value] = explode(':', $middleware, 2);
            $passes = match ($name) {
                'role' => $user->hasAnyRole(explode('|', explode(',', $value)[0])),
                'permission' => $user->canAny(explode('|', explode(',', $value)[0])),
                'can' => $user->can(explode(',', $value)[0]),
                'feature' => collect(explode(',', $value))->every(fn (string $key): bool => $this->features->isVisibleTo($key, $user)),
                default => true,
            };
            if (! $passes) {
                return false;
            }
        }

        return true;
    }
}
