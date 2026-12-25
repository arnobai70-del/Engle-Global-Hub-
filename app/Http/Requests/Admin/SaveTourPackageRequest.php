<?php

namespace App\Http\Requests\Admin;

use App\Models\TourPackage;
use App\Services\Content\FormPhoto;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Validator;

class SaveTourPackageRequest extends FormRequest
{
    public const MAX_DAYS = 60;

    public const MAX_DEPARTURES = 30;

    public function authorize(): bool
    {
        return $this->user()?->can('tour-packages.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $days = $this->input('days');
        $this->merge([
            // The rows arrive in the order staff put them in; an empty row is a removed row.
            'plan' => $this->rows('days', ['title', 'description', 'title_bn', 'description_bn']),
            'departure_dates' => collect($this->rows('departures', ['date']))->pluck('date')->unique()->sort()->values()->all(),
            'nights' => blank($this->input('nights')) && is_numeric($days) ? max(0, (int) $days - 1) : $this->input('nights'),
            'slug' => blank($this->input('slug')) ? null : Str::lower(trim((string) $this->string('slug'))),
            'sort_order' => blank($this->input('sort_order')) ? 0 : $this->input('sort_order'),
        ]);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $image = File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(4096);
        $price = ['nullable', 'decimal:0,2', 'min:1', 'max:99999999.99'];
        $list = ['nullable', 'string', 'max:5000'];

        return [
            'title' => ['required', 'string', 'max:150'],
            'destination' => ['required', 'string', 'max:120'],
            'days' => ['required', 'integer', 'min:1', 'max:'.self::MAX_DAYS],
            'nights' => ['required', 'integer', 'min:0', 'max:'.self::MAX_DAYS],
            'price_adult' => [Rule::requiredIf($this->willBePublished()), ...$price],
            'summary' => [Rule::requiredIf($this->willBePublished()), 'nullable', 'string', 'max:500'],
            ...FormPhoto::rules('cover_image'),
            'cover_image_alt' => ['nullable', 'string', 'max:200'],
            'price_child' => ['nullable', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'seats' => ['nullable', 'integer', 'min:1', 'max:999'],
            'included' => $list, 'included_bn' => $list, 'not_included' => $list, 'not_included_bn' => $list,
            'terms' => $list, 'terms_bn' => $list,
            'title_bn' => ['nullable', 'string', 'max:150'],
            'destination_bn' => ['nullable', 'string', 'max:120'],
            'summary_bn' => ['nullable', 'string', 'max:500'],
            'slug' => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('tour_packages', 'slug')->ignore($this->route('tourPackage'))],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:170'],
            'sort_order' => ['integer', 'min:0', 'max:65535'],
            'departure_dates' => ['array', 'max:'.self::MAX_DEPARTURES],
            'departure_dates.*' => ['date_format:Y-m-d'],
            'gallery_images' => ['nullable', 'array', 'max:'.TourPackage::MAX_IMAGES],
            'gallery_images.*' => [$image],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
            'plan' => ['array', 'max:'.self::MAX_DAYS],
            'plan.*.title' => ['required', 'string', 'max:150'],
            'plan.*.title_bn' => ['nullable', 'string', 'max:150'],
            'plan.*.description' => ['nullable', 'string', 'max:2000'],
            'plan.*.description_bn' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            if (count($this->input('plan')) > (int) $this->input('days')) {
                $validator->errors()->add('plan', __('The plan has more days than the package. Remove a day or raise the number of days.'));
            }
            if ($this->galleryTotal() > TourPackage::MAX_IMAGES) {
                $validator->errors()->add('gallery_images', __('A package can have at most :count gallery photos.', ['count' => TourPackage::MAX_IMAGES]));
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'price_adult.required' => __('Enter the price per adult before publishing.'),
            'summary.required' => __('Write a short summary before publishing.'),
            'plan.*.title.required' => __('Give every day of the plan a title.'),
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['price_adult' => __('price per adult'), 'price_child' => __('child price'), 'gallery_images.*' => __('gallery photo'), 'departure_dates.*' => __('departure date')];
    }

    /** "Save" keeps the current state; the other button changes it. */
    public function willBePublished(): bool
    {
        return $this->has('publish') ? $this->boolean('publish') : (bool) $this->route('tourPackage')?->is_published;
    }

    private function galleryTotal(): int
    {
        $package = $this->route('tourPackage');
        $kept = $package instanceof TourPackage ? $package->images()->whereKeyNot($this->input('remove_images', []))->count() : 0;

        return $kept + count($this->file('gallery_images', []));
    }

    /**
     * @param  list<string>  $fields
     * @return list<array<string, string|null>>
     */
    private function rows(string $group, array $fields): array
    {
        $rows = $this->input('items.'.$group);

        return collect(is_array($rows) ? $rows : [])->filter(fn (mixed $row): bool => is_array($row))
            ->map(fn (array $row): array => collect($fields)->mapWithKeys(fn (string $field): array => [
                $field => is_string($row[$field] ?? null) && trim($row[$field]) !== '' ? trim($row[$field]) : null,
            ])->all())
            ->reject(fn (array $row): bool => array_filter($row) === [])->values()->all();
    }
}
