<?php

namespace App\Http\Requests\Admin\Masses;

use App\Models\MassIntention;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ScheduleMassIntentionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $intention = $this->route('intention');

        return $intention instanceof MassIntention && $this->user()->can('handle', $intention);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'mass_date' => ['required', 'date'],
            'mass_schedule_id' => ['required', 'integer'],
        ];
    }

    /**
     * Get the date of the Mass.
     */
    public function massDate(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->validated('mass_date'));
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['mass_date' => 'date', 'mass_schedule_id' => 'Mass'];
    }
}
