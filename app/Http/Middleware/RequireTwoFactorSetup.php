<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Staff who handle money or accounts must use two-factor authentication. Until
 * it is set up they can sign in, but every page leads to the setup page.
 */
class RequireTwoFactorSetup
{
    /** Routes needed to finish the setup or to leave. */
    private const ALLOWED_ROUTES = [
        'two-factor.*', 'password.confirm', 'password.confirm.store', 'password.confirmation',
        'verification.*', 'logout', 'public-files.show',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->mustSetUpTwoFactor() || $request->routeIs(...self::ALLOWED_ROUTES)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => __('Set up two-factor authentication before continuing.')], Response::HTTP_FORBIDDEN);
        }

        return redirect()->route('two-factor.setup');
    }
}
