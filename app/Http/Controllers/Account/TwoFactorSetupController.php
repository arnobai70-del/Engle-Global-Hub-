<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Laravel\Fortify\Fortify;

/**
 * The page where a signed-in person turns on two-factor authentication. The
 * actions behind the buttons are Fortify's own routes.
 */
class TwoFactorSetupController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $enabled = $user->hasEnabledTwoFactorAuthentication();
        $pending = ! $enabled && $user->two_factor_secret !== null;

        return view('account.two-factor', [
            'enabled' => $enabled,
            'pending' => $pending,
            'required' => $user->requiresTwoFactor(),
            'qrCode' => $pending ? $user->twoFactorQrCodeSvg() : null,
            'secretKey' => $pending ? Fortify::currentEncrypter()->decrypt($user->two_factor_secret) : null,
            'recoveryCodes' => $enabled && in_array(session('status'), [Fortify::TWO_FACTOR_AUTHENTICATION_CONFIRMED, Fortify::RECOVERY_CODES_GENERATED], true)
                ? $user->recoveryCodes()
                : [],
        ]);
    }
}
