<?php

namespace App\Http\Requests\Admin;

use App\Services\Billing\RefundLimit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingRequest extends FormRequest
{
    /** Money rules in Settings › Finance belong to the super admin alone. */
    public function authorize(): bool
    {
        return $this->route('group') !== RefundLimit::GROUP || $this->user()->hasRole('super-admin');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $group = (string) $this->route('group');
        $key = (string) $this->route('key');
        $isMetaPixelId = $group === 'analytics' && $key === 'meta_pixel_id';
        $isMetaPixelEnabled = $group === 'analytics' && $key === 'meta_pixel_enabled';

        $isRefundLimit = $group === RefundLimit::GROUP && $key === RefundLimit::KEY;

        $valueRules = $isRefundLimit ? ['required', 'integer', 'min:0', 'max:9999999999'] : ['nullable'];

        if ($isMetaPixelId) {
            $valueRules[] = 'string';
            $valueRules[] = 'regex:/^\d{5,30}$/';
        }

        $allowedTypes = match (true) {
            $isMetaPixelId => ['string'],
            $isMetaPixelEnabled => ['boolean'],
            $isRefundLimit => ['integer'],
            default => [
                'string',
                'integer',
                'float',
                'boolean',
                'json',
            ],
        };

        return [
            'value' => $valueRules,

            'type' => [
                'required',
                'string',
                Rule::in($allowedTypes),
            ],

            'is_public' => [
                'required',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'value.regex' => 'The Meta Pixel ID must contain digits only.',
        ];
    }
}
