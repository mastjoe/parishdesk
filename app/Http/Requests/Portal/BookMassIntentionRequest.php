<?php

namespace App\Http\Requests\Portal;

use App\Concerns\MassIntentionValidationRules;
use App\Enums\MassIntentionType;
use App\Support\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BookMassIntentionRequest extends FormRequest
{
    use MassIntentionValidationRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->member !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->intentionRules();
    }

    /**
     * Get the intention, booked in the signed-in member's name.
     *
     * @return array{type: MassIntentionType, intention: string, mass_date: CarbonImmutable, mass_schedule_id: int|null, stipend: Money|null, requester_name: string}
     */
    public function intention(): array
    {
        return $this->intentionData($this->user()->member->full_name);
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->intentionMessages();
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
