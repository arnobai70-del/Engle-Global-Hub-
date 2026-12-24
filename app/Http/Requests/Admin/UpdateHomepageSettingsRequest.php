<?php

namespace App\Http\Requests\Admin;

use App\Services\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateHomepageSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.manage') ?? false;
    }

    /**
     * A local Bangladeshi number (01953626481, the seeded default) becomes
     * +8801953626481, so the form can be saved without retyping the phone.
     */
    protected function prepareForValidation(): void
    {
        $phone = trim((string) $this->input('phone'));

        if ($phone !== '') {
            $this->merge(['phone' => PhoneNumber::e164($phone) ?? $phone]);
        }
    }

    public function rules(): array
    {
        return [
            'site_name' => ['sometimes', 'required', 'string', 'max:120'],
            'site_tagline' => ['nullable', 'string', 'max:180'],
            // International format, for example +8801953626481 (spaces and dashes are allowed).
            'phone' => ['nullable', 'string', 'max:80', 'regex:/^\+[1-9][0-9\s-]{7,18}$/'],
            'email' => ['nullable', 'email:rfc', 'max:180'],
            'address' => ['nullable', 'string', 'max:255'],
            'hours' => ['nullable', 'string', 'max:120'],
            'facebook_url' => ['nullable', 'url:http,https', 'max:500'],
            'instagram_url' => ['nullable', 'url:http,https', 'max:500'],
            'linkedin_url' => ['nullable', 'url:http,https', 'max:500'],
            'youtube_url' => ['nullable', 'url:http,https', 'max:500'],
            'tiktok_url' => ['nullable', 'url:http,https', 'max:500'],
            'footer_description' => ['nullable', 'string', 'max:1000'],
            'destination_autoplay_interval' => ['nullable', 'integer', 'between:1000,15000'],
            'show_hero' => ['nullable', 'boolean'],
            'show_flight_search' => ['nullable', 'boolean'],
            'show_assurances' => ['nullable', 'boolean'],
            'show_promotions' => ['nullable', 'boolean'],
            'show_services' => ['nullable', 'boolean'],
            'show_destinations' => ['nullable', 'boolean'],
            'show_service_panels' => ['nullable', 'boolean'],
            'show_benefits' => ['nullable', 'boolean'],
            'show_testimonials' => ['nullable', 'boolean'],
            'show_app' => ['nullable', 'boolean'],
            'show_newsletter' => ['nullable', 'boolean'],
            'hero_eyebrow' => ['nullable', 'string', 'max:160'],
            'hero_title' => ['sometimes', 'required', 'string', 'max:180'],
            'hero_accent' => ['nullable', 'string', 'max:120'],
            'hero_subtitle' => ['nullable', 'string', 'max:500'],
            'hero_side_text' => ['nullable', 'string', 'max:255'],
            'services_title' => ['nullable', 'string', 'max:160'],
            'services_subtitle' => ['nullable', 'string', 'max:500'],
            'destinations_title' => ['nullable', 'string', 'max:160'],
            'destinations_subtitle' => ['nullable', 'string', 'max:500'],
            'benefits_title' => ['nullable', 'string', 'max:160'],
            'benefits_subtitle' => ['nullable', 'string', 'max:500'],
            'testimonials_title' => ['nullable', 'string', 'max:160'],
            'testimonials_subtitle' => ['nullable', 'string', 'max:500'],
            'app_title' => ['nullable', 'string', 'max:160'],
            'app_subtitle' => ['nullable', 'string', 'max:500'],
            'google_play_url' => ['nullable', 'url:http,https', 'max:500'],
            'app_store_url' => ['nullable', 'url:http,https', 'max:500'],
            'newsletter_title' => ['nullable', 'string', 'max:160'],
            'newsletter_subtitle' => ['nullable', 'string', 'max:500'],
            'journey_title' => ['nullable', 'string', 'max:180'],
            'journey_copy' => ['nullable', 'string', 'max:600'],
            'seo_title' => ['sometimes', 'required', 'string', 'max:70'],
            'seo_description' => ['sometimes', 'required', 'string', 'max:180'],
            'canonical_url' => ['nullable', 'url:http,https', 'max:500'],
            'og_title' => ['nullable', 'string', 'max:100'],
            'og_description' => ['nullable', 'string', 'max:250'],
            'robots' => ['nullable', 'string', 'max:120'],
            'twitter_card' => ['nullable', 'string', 'in:summary,summary_large_image'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,avif', 'max:4096'],
            'logo_library' => ['nullable', 'integer', Rule::exists('media_assets', 'id')],
            'hero_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,avif', 'max:8192'],
            'hero_image_library' => ['nullable', 'integer', Rule::exists('media_assets', 'id')],
            'og_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,avif', 'max:8192'],
            'og_image_library' => ['nullable', 'integer', Rule::exists('media_assets', 'id')],
            'journey_background' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,avif', 'max:8192'],
            'journey_background_library' => ['nullable', 'integer', Rule::exists('media_assets', 'id')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['phone.regex' => 'Enter the phone in international format, starting with the country code, for example +8801953626481.'];
    }
}
