<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Security\TwoFactorAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TwoFactorResetController extends Controller
{
    public function __invoke(Request $request, User $user, TwoFactorAccess $twoFactor): RedirectResponse
    {
        abort_if($request->user()->is($user), 422, 'Use the two-factor page to manage your own account.');

        $twoFactor->reset($user, $request->user());

        return redirect()->route('admin.users.show', $user)->with('status', 'Two-factor authentication was reset. The person was signed out and sets it up again at the next sign-in.');
    }
}
