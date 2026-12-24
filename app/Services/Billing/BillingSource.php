<?php

namespace App\Services\Billing;

use App\Enums\BusinessService;
use App\Models\FlightEnquiry;
use App\Models\PaymentRecord;
use App\Models\ServiceEnquiry;
use App\Models\StudentApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * The enquiry or application a quotation or invoice is made for: who may use it
 * and which customer details are copied from it.
 */
class BillingSource
{
    /** @var array<string, class-string<Model>> */
    public const TYPES = [
        'student_application' => StudentApplication::class,
        'service_enquiry' => ServiceEnquiry::class,
        'flight_enquiry' => FlightEnquiry::class,
    ];

    public function find(string $type, int $id, User $actor): Model
    {
        $class = self::TYPES[$type] ?? null;
        abort_if($class === null, 404);
        $source = $class::query()->findOrFail($id);
        $this->authorize($source, $actor);

        return $source;
    }

    public function authorize(Model $source, User $actor): void
    {
        match (true) {
            $source instanceof StudentApplication => Gate::forUser($actor)->authorize('view', $source),
            $source instanceof ServiceEnquiry => abort_unless($actor->can('service-enquiries.view'), 403),
            default => abort_unless($actor->hasAnyRole(['admin', 'super-admin']), 403),
        };
    }

    public static function key(Model $source): string
    {
        return (string) array_search($source::class, self::TYPES, true);
    }

    public static function label(?Model $source): string
    {
        return $source === null ? __('Walk-in customer') : (new PaymentRecord)->setRelation('payable', $source)->payableLabel();
    }

    /**
     * @return array{customer_name: string, customer_email: ?string, customer_phone: ?string, service: string, lines: list<array{description: string, quantity: string, unit_price: string}>}
     */
    public function prefill(Model $source): array
    {
        return match (true) {
            $source instanceof StudentApplication => $this->fromApplication($source),
            $source instanceof ServiceEnquiry => $this->fromServiceEnquiry($source),
            $source instanceof FlightEnquiry => $this->fromFlightEnquiry($source),
        };
    }

    public function customerUserId(?Model $source): ?int
    {
        $id = match (true) {
            $source instanceof StudentApplication => $source->student?->portalUser()?->getKey(),
            $source instanceof ServiceEnquiry, $source instanceof FlightEnquiry => $source->user_id,
            default => null,
        };

        return $id === null ? null : (int) $id;
    }

    /** @return array{customer_name: string, customer_email: ?string, customer_phone: ?string, service: string, lines: list<array{description: string, quantity: string, unit_price: string}>} */
    private function fromApplication(StudentApplication $application): array
    {
        $student = $application->student;

        return $this->result(trim($student->first_name.' '.$student->last_name), $student->email, $student->phone, BusinessService::StudentVisa, implode(' – ', array_filter([
            'Student consultancy', $application->destinationCountry?->name, $application->course_name, $application->reference,
        ])));
    }

    /** @return array{customer_name: string, customer_email: ?string, customer_phone: ?string, service: string, lines: list<array{description: string, quantity: string, unit_price: string}>} */
    private function fromServiceEnquiry(ServiceEnquiry $enquiry): array
    {
        return $this->result($enquiry->full_name, $enquiry->email, $enquiry->phone, $enquiry->service, implode(' – ', array_filter([
            $enquiry->service->label(), $enquiry->categoryLabel(), $enquiry->destinationCountry?->name ?? $enquiry->route_or_destination, $enquiry->reference,
        ])));
    }

    /** @return array{customer_name: string, customer_email: ?string, customer_phone: ?string, service: string, lines: list<array{description: string, quantity: string, unit_price: string}>} */
    private function fromFlightEnquiry(FlightEnquiry $enquiry): array
    {
        return $this->result($enquiry->contact_name, $enquiry->contact_email, $enquiry->contact_phone, BusinessService::AirTicket,
            'Air ticket – '.$enquiry->origin.' to '.$enquiry->destination.' – '.$enquiry->departure_date->toDateString().' – '.$enquiry->reference,
            $enquiry->quoted_total_bdt === null ? '' : (string) $enquiry->quoted_total_bdt);
    }

    /** @return array{customer_name: string, customer_email: ?string, customer_phone: ?string, service: string, lines: list<array{description: string, quantity: string, unit_price: string}>} */
    private function result(string $name, ?string $email, ?string $phone, BusinessService $service, string $description, string $price = ''): array
    {
        return [
            'customer_name' => Str::substr($name, 0, 150),
            'customer_email' => $email,
            'customer_phone' => $phone === null ? null : Str::substr($phone, 0, 40),
            'service' => $service->value,
            'lines' => [['description' => Str::substr($description, 0, 300), 'quantity' => '1', 'unit_price' => $price]],
        ];
    }
}
