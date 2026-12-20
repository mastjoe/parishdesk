<?php

namespace App\Http\Requests\Admin\Masses;

use App\Models\MassSchedule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveMassScheduleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('manage', MassSchedule::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'day_of_week' => ['required', 'integer', 'between:0,6'],
            'time' => ['required', 'date_format:H:i'],
            'language' => ['nullable', 'string', 'max:50'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * Get the Mass as the SaveMassSchedule action takes it.
     *
     * @return array{day_of_week: int, time: string, language: string|null, location: string|null, notes: string|null, is_active: bool}
     */
    public function mass(): array
    {
        return [
            'day_of_week' => $this->integer('day_of_week'),
            'time' => (string) $this->validated('time'),
            'language' => $this->validated('language'),
            'location' => $this->validated('location'),
            'notes' => $this->validated('notes'),
            'is_active' => $this->boolean('is_active', true),
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['day_of_week' => 'day'];
    }
}
