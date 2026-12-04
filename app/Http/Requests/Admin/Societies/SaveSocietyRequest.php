<?php

namespace App\Http\Requests\Admin\Societies;

use App\Enums\SocietyCategory;
use App\Models\Society;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveSocietyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $society = $this->route('society');

        return $society instanceof Society
            ? $this->user()->can('update', $society)
            : $this->user()->can('create', Society::class);
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['name' => Str::squish((string) $this->input('name'))]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $society = $this->route('society');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('societies', 'name')->withoutTrashed()->ignore($society instanceof Society ? $society->id : null)],
            'category' => ['required', Rule::enum(SocietyCategory::class)],
            'description' => ['nullable', 'string', 'max:2000'],
            'patron' => ['nullable', 'string', 'max:255'],
            'meeting_schedule' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['patron' => 'patron saint', 'meeting_schedule' => 'meeting times'];
    }
}
