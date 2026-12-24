<?php

namespace App\Http\Controllers;

use App\Models\BillingDocument;
use App\Models\FlightEnquiry;
use App\Models\MessageContact;
use App\Models\MessageDelivery;
use App\Models\ServiceEnquiry;
use App\Models\Student;
use App\Models\User;
use App\Services\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Stop or restart SMS and WhatsApp updates: by the link in each message, or in the account. */
class MessagePreferenceController extends Controller
{
    /** Opening the link changes nothing, because phones open links for a preview. */
    public function show(string $token): View
    {
        return view('messages.preferences', ['contact' => MessageContact::query()->where('token', $token)->firstOrFail()]);
    }

    public function update(Request $request, string $token): RedirectResponse
    {
        $data = $request->validate(['receive' => ['required', 'boolean']]);
        MessageContact::query()->where('token', $token)->firstOrFail()->choose((bool) $data['receive']);

        return redirect()->route('messages.preferences', $token)->with('status', __('Saved.'));
    }

    public function account(Request $request): View
    {
        return view('messages.account', ['phones' => $this->phones($request->user())->map(fn (string $phone): array => [
            'masked' => MessageDelivery::mask($phone), 'on' => MessageContact::findByPhone($phone)?->allowsMessages() ?? false,
        ])]);
    }

    public function updateAccount(Request $request): RedirectResponse
    {
        $data = $request->validate(['phone' => ['required', 'integer', 'min:0'], 'receive' => ['required', 'boolean']]);
        $phone = $this->phones($request->user())->get((int) $data['phone']) ?? abort(404);
        MessageContact::forPhone($phone)->choose((bool) $data['receive']);

        return redirect()->route('messages.account')->with('status', __('Saved.'));
    }

    /** @return Collection<int, string> Numbers on this customer's own records. */
    private function phones(User $user): Collection
    {
        return ServiceEnquiry::query()->where('user_id', $user->getKey())->pluck('phone')
            ->concat(FlightEnquiry::query()->where('user_id', $user->getKey())->pluck('contact_phone'))
            ->concat(BillingDocument::query()->visibleToCustomer($user)->pluck('customer_phone'))
            ->concat(Student::query()->where('user_id', $user->getKey())->pluck('phone'))
            ->map(fn (?string $phone): ?string => PhoneNumber::e164($phone))->filter()->unique()->sort()->values();
    }
}
