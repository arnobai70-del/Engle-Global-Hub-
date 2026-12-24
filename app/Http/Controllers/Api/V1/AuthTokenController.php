<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\User;
use App\Services\ActivityRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

class AuthTokenController extends Controller
{
    public function store(Request $request, ActivityRecorder $activity): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
            'two_factor_code' => ['nullable', 'string', 'max:20'],
        ]);

        $user = User::query()->where('email', strtolower($data['email']))->first();
        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }
        if (! $user->hasVerifiedEmail()) {
            throw ValidationException::withMessages(['email' => 'Verify your email address on the website before using the app.']);
        }
        $this->checkTwoFactor($user, $data['two_factor_code'] ?? null);

        [$token, $plain] = ApiToken::issue($user, strip_tags($data['device_name']));
        $activity->record($user, 'api.token_issued', $token, ['device' => $token->name]);

        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $plain,
            'expires_at' => $token->expires_at->toAtomString(),
        ], 201);
    }

    /**
     * A password alone never opens the API for an account protected by 2FA, nor
     * for staff who still have to set it up.
     *
     * @throws ValidationException
     */
    private function checkTwoFactor(User $user, ?string $code): void
    {
        if ($user->mustSetUpTwoFactor()) {
            throw ValidationException::withMessages(['email' => __('Set up two-factor authentication on the website before using the app.')]);
        }
        if (! $user->hasEnabledTwoFactorAuthentication()) {
            return;
        }
        if (blank($code)) {
            throw ValidationException::withMessages(['two_factor_code' => __('Enter the code from your authenticator app.')]);
        }

        $secret = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);
        if (! app(TwoFactorAuthenticationProvider::class)->verify($secret, (string) $code)) {
            throw ValidationException::withMessages(['two_factor_code' => __('The provided two factor authentication code was invalid.')]);
        }
    }

    public function destroy(Request $request): JsonResponse
    {
        $plain = $request->bearerToken();
        if (is_string($plain) && $plain !== '') {
            ApiToken::query()->where('token_hash', hash('sha256', $plain))->where('user_id', $request->user()->getKey())->delete();
        }

        return response()->json(null, 204);
    }
}
