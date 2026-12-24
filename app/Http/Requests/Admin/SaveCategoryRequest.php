<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use App\Services\Content\FreeSlug;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /** A new category may leave the slug and the order to the system. */
    protected function prepareForValidation(): void
    {
        if ($this->route('category') !== null) {
            return;
        }
        if (blank($this->input('slug')) && is_string($this->input('name'))) {
            $this->merge(['slug' => FreeSlug::make($this->input('name'), Category::query(), 'category')]);
        }
        $this->mergeIfMissing(['sort_order' => 0, 'is_active' => true]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $category = $this->route('category');

        return [
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('categories', 'name')->ignore($category),
            ],
            'slug' => [
                'required',
                'string',
                'max:180',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('categories', 'slug')->ignore($category),
            ],
            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],
            'sort_order' => [
                'required',
                'integer',
                'min:0',
                'max:4294967295',
            ],
            'is_active' => [
                'required',
                'boolean',
            ],
        ];
    }
}
