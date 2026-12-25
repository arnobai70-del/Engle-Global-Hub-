<?php

namespace App\Http\Requests\Admin;

use App\Models\MediaAsset;
use App\Models\StudyDestination;
use App\Services\Content\FormPhoto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudyDestinationRequest extends FormRequest
{
    /** Rows per section that one save accepts (documents, steps, FAQ …). */
    public const MAX_ROWS = 30;

    public function authorize(): bool
    {
        return $this->user()?->can('content.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        // The sections of the form are saved one by one, so only what was sent may change.
        if ($this->has('slug')) {
            $this->merge(['slug' => strtolower(trim((string) $this->input('slug')))]);
        }
        if (filled($this->input('currency_code'))) {
            $this->merge(['currency_code' => strtoupper(trim((string) $this->input('currency_code')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $destination = $this->route('studyDestination');
        $text = fn (int $max): array => ['nullable', 'string', 'max:'.$max];
        $url = ['nullable', 'url:https', 'max:2048'];

        return [
            'slug' => ['sometimes', 'required', 'string', 'max:80', 'regex:/^'.StudyDestination::SLUG_PATTERN.'$/', Rule::unique('study_destinations', 'slug')->ignore($destination)],
            'name_bn' => $text(120),
            'name_in_sentence' => $text(120),
            'name_bn_locative' => $text(120),
            'hero_title' => $text(160), 'hero_title_bn' => $text(160),
            'intro' => $text(3000), 'intro_bn' => $text(3000),
            'hero_photo' => FormPhoto::rules('hero_photo')['hero_photo'],
            'hero_media_id' => ['nullable', 'integer', Rule::exists(MediaAsset::class, 'id')],
            'hero_alt' => $text(200), 'hero_alt_bn' => $text(200),
            'visa_name' => $text(120), 'visa_name_bn' => $text(120),
            'visa_authority' => $text(160), 'visa_authority_bn' => $text(160),
            'processing_time' => $text(200), 'processing_time_bn' => $text(200),
            'processing_source_url' => $url, 'processing_source_label' => $text(160),
            'currency_code' => ['nullable', 'string', 'regex:/^[A-Z]{3}$/'],
            'bdt_rate' => ['nullable', 'numeric', 'gt:0', 'max:100000', 'required_with:bdt_rate_checked_on'],
            'bdt_rate_checked_on' => ['nullable', 'date', 'before_or_equal:today'],
            'intakes' => $text(200), 'intakes_bn' => $text(200),
            'items' => ['nullable', 'array'],
            'items.*' => ['array', 'max:'.self::MAX_ROWS],
            'items.*.*.id' => ['nullable', 'integer'],
            'items.*.*.title' => $text(300), 'items.*.*.title_bn' => $text(300),
            'items.*.*.body' => $text(3000), 'items.*.*.body_bn' => $text(3000),
            'items.*.*.amount' => $text(80),
            'items.*.*.source_url' => $url,
            'items.*.*.source_label' => $text(160),
            'items.*.*.needs_verification' => ['nullable', 'boolean'],
            'items.*.*.remove' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Use lower-case words joined by dashes, for example "japan" or "united-kingdom".',
            'items.*.*.source_url.url' => 'Every source must be an https link.',
            'processing_source_url.url' => 'The processing time source must be an https link.',
            'bdt_rate.required_with' => 'Enter the rate together with the date you checked it.',
            'items.*.max' => 'Up to '.self::MAX_ROWS.' rows per section.',
        ];
    }
}
