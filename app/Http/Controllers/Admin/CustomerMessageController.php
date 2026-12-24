<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\Messaging\SmsSender;
use App\Contracts\Messaging\WhatsAppSender;
use App\Http\Controllers\Controller;
use App\Models\BillingDocument;
use App\Models\FlightEnquiry;
use App\Models\MessageContact;
use App\Models\MessageDelivery;
use App\Models\ServiceEnquiry;
use App\Models\StudentApplication;
use App\Services\ActivityRecorder;
use App\Services\Messaging\MessageRecipient;
use App\Services\Messaging\MessageSettings;
use App\Services\PhoneNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerMessageController extends Controller
{
    /** Records on which staff may note the customer's consent, with the permission needed. */
    public const CONSENT_RECORDS = [
        'billing' => [BillingDocument::class, 'billing.manage'],
        'service-enquiry' => [ServiceEnquiry::class, 'service-enquiries.manage'],
        'flight-enquiry' => [FlightEnquiry::class, 'service-enquiries.manage'],
        'application' => [StudentApplication::class, 'student-applications.manage'],
    ];

    public function index(MessageSettings $settings, SmsSender $sms, WhatsAppSender $whatsApp): View
    {
        return view('admin.messages.index', ['events' => $settings->all(), 'smsReady' => $sms->isConfigured(), 'whatsAppReady' => $whatsApp->isConfigured()]);
    }

    public function update(Request $request, string $event, MessageSettings $settings, ActivityRecorder $activity): RedirectResponse
    {
        abort_unless(array_key_exists($event, (array) config('messaging.events')), 404);
        $data = $request->validate([
            'sms' => ['nullable', 'boolean'],
            'whatsapp' => ['nullable', 'boolean'],
            'en' => ['nullable', 'string', 'max:300'],
            'bn' => ['nullable', 'string', 'max:300'],
            'template' => ['nullable', 'string', 'max:200', 'regex:/^[a-z0-9_]+$/'],
        ]);
        $values = ['sms' => (bool) ($data['sms'] ?? false), 'whatsapp' => (bool) ($data['whatsapp'] ?? false), 'en' => $data['en'] ?? null, 'bn' => $data['bn'] ?? null, 'template' => $data['template'] ?? null];
        $settings->save($event, $values);
        $activity->record($request->user(), 'customer_messages.updated', null, ['event' => $event, 'sms' => $values['sms'], 'whatsapp' => $values['whatsapp']]);

        return redirect()->to(route('admin.messages.index').'#'.$event)->with('status', __('Saved.'));
    }

    public function log(Request $request): View
    {
        $status = array_key_exists((string) $request->query('status'), MessageDelivery::STATUSES) ? (string) $request->query('status') : '';

        return view('admin.messages.log', [
            'deliveries' => MessageDelivery::query()->when($status !== '', fn ($query) => $query->where('status', $status))->latest('id')->paginate(30)->withQueryString(),
            'status' => $status,
        ]);
    }

    /** Staff write down that the customer agreed. An opt-out can only be taken back by the customer. */
    public function consent(Request $request, string $type, int $id, ActivityRecorder $activity): RedirectResponse
    {
        [$model, $permission] = self::CONSENT_RECORDS[$type] ?? abort(404);
        abort_unless($request->user()->can($permission), 403);
        $record = $model::query()->findOrFail($id);
        $this->authorizeRecord($request, $record);
        $request->validate(['agreed' => ['accepted']]);

        $recipient = MessageRecipient::of($record);
        $phone = PhoneNumber::e164($recipient?->phone);
        if ($phone === null) {
            throw ValidationException::withMessages(['agreed' => __('This phone number cannot be used. Write it with the country code.')]);
        }
        MessageContact::forPhone($phone)->recordConsent('staff', $recipient->locale, $request->user());
        $activity->record($request->user(), 'customer_messages.consent_recorded', $record);

        return back()->with('status', __('Consent recorded.'));
    }

    private function authorizeRecord(Request $request, Model $record): void
    {
        match (true) {
            $record instanceof BillingDocument => abort_unless(BillingDocument::query()->visibleToStaff($request->user())->whereKey($record->getKey())->exists(), 403),
            $record instanceof StudentApplication => $this->authorizeForUser($request->user(), 'update', $record),
            default => null,
        };
    }
}
