<?php

namespace App\Http\Requests\Admin;

use App\Enums\BusinessService;
use App\Services\Payments\PaymentRecorder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveBillingDocumentRequest extends FormRequest
{
    public const MAX_LINES = 40;

    public function authorize(): bool
    {
        return $this->user()?->can('billing.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $rows = $this->input('items.lines');
        $lines = collect(is_array($rows) ? $rows : [])->filter(fn (mixed $row): bool => is_array($row))
            ->reject(fn (array $row): bool => blank($row['description'] ?? null) && blank($row['unit_price'] ?? null))
            ->map(fn (array $row): array => [
                'description' => is_string($row['description'] ?? null) ? trim($row['description']) : null,
                'quantity' => blank($row['quantity'] ?? null) ? '1' : $row['quantity'],
                'unit_price' => $row['unit_price'] ?? null,
            ])->values()->all();

        $this->merge([
            'lines' => $lines,
            'customer_email' => is_string($this->input('customer_email')) && trim($this->input('customer_email')) !== '' ? strtolower(trim($this->input('customer_email'))) : null,
            'locale' => $this->input('locale') ?: 'en',
            'currency' => $this->input('currency') ?: 'BDT',
        ]);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $money = ['nullable', 'decimal:0,2', 'min:0', 'max:9999999999.99'];

        return [
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_phone' => ['nullable', 'required_without:customer_email', 'string', 'max:40'],
            'customer_email' => ['nullable', 'email', 'max:254'],
            'customer_address' => ['nullable', 'string', 'max:300'],
            'service' => ['nullable', Rule::enum(BusinessService::class)],
            'locale' => ['required', Rule::in(['en', 'bn'])],
            'currency' => ['required', Rule::in(PaymentRecorder::currencies())],
            'valid_until' => ['nullable', 'date_format:Y-m-d'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'discount' => $money,
            'service_charge' => $money,
            'vat_rate' => ['nullable', 'decimal:0,2', 'min:0', 'max:100'],
            'terms' => ['nullable', 'string', 'max:3000'],
            'lines' => ['required', 'array', 'min:1', 'max:'.self::MAX_LINES],
            'lines.*.description' => ['required', 'string', 'max:300'],
            'lines.*.quantity' => ['required', 'decimal:0,2', 'min:0.01', 'max:99999'],
            'lines.*.unit_price' => ['required', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['lines.required' => __('Add at least one item with a description and a price.')];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['lines.*.description' => __('description'), 'lines.*.quantity' => __('quantity'), 'lines.*.unit_price' => __('unit price')];
    }

    /** @return array<string, mixed> */
    public function document(): array
    {
        $data = $this->validated();
        foreach ($data['lines'] as $key => $line) {
            $data['lines'][$key] = array_map('strval', $line);
        }
        foreach (['discount', 'service_charge', 'vat_rate'] as $amount) {
            $data[$amount] = isset($data[$amount]) ? (string) $data[$amount] : null;
        }

        return $data;
    }
}
