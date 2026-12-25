<?php

namespace App\Http\Controllers;

use App\Services\Admin\RoleDashboard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The page after login: a work page for each staff role, or the customer portal.
 */
class DashboardController extends Controller
{
    private const SESSION_KEY = 'dashboard_role';

    public function show(Request $request, RoleDashboard $dashboard): View
    {
        $user = $request->user();
        if (! $user->isBackOffice()) {
            return view('dashboard');
        }

        $role = RoleDashboard::activeRole($user, $request->session()->get(self::SESSION_KEY));

        return view('dashboard.staff', ['page' => $dashboard->build($user, $role), 'roles' => $user->backOfficeRoles()]);
    }

    /** Someone with several roles chooses which dashboard to work on. It gives no extra access. */
    public function switch(Request $request): RedirectResponse
    {
        $role = (string) $request->input('role');
        abort_unless(in_array($role, $request->user()->backOfficeRoles(), true), 403);
        $request->session()->put(self::SESSION_KEY, $role);

        return redirect()->route('dashboard');
    }
}
