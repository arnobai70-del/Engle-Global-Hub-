<?php

namespace App\Http\Requests;

use App\Models\TourPackage;
use App\Services\Billing\OfficeDate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTourPackageEnquiryRequest extends FormRequest
{
    public const MAX_TRAVELLERS = 60;

    private ?TourPackage $package = null;

    public function authorize(): bool
    {
        return true;
    }

    /** The published package in the address; a draft is not found. */
    public function package(): TourPackage
    {
        return $this->package ??= TourPackage::query()->published()->where('slug', (string) $this->route('slug'))->firstOrFail();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['children' => blank($this->input('children')) ? 0 : $this->input('children')]);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $departures = $this->package()->upcomingDepartures();

        return [
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9\s().-]{7,32}$/'],
            'email' => ['nullable', 'email', 'max:254'],
            'adults' => ['required', 'integer', 'min:1', 'max:'.self::MAX_TRAVELLERS],
            'children' => ['required', 'integer', 'min:0', 'max:'.self::MAX_TRAVELLERS],
            'travel_date' => $departures === []
                ? ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.OfficeDate::today()]
                : ['nullable', Rule::in($departures)],
            'message' => ['nullable', 'string', 'max:2000'],
            'consent' => ['accepted'],
            'website' => ['prohibited'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $seats = $this->package()->seats;
            if ($validator->errors()->isEmpty() && $seats !== null && (int) $this->input('adults') + (int) $this->input('children') > $seats) {
                $validator->errors()->add('adults', __('This package is for at most :count people. Please contact us for a larger group.', ['count' => $seats]));
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'phone.regex' => __('Enter a valid phone number, for example +8801712345678.'),
            'consent.accepted' => __('Please agree to be contacted about your enquiry.'),
            'travel_date.in' => __('Choose one of the departure dates.'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('tour-packages.show', $this->package()->slug).'#book';
    }
}
