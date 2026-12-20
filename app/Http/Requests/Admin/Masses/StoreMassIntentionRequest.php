<?php

namespace App\Http\Requests\Admin\Masses;

use App\Concerns\MassIntentionValidationRules;
use App\Enums\MassIntentionType;
use App\Models\MassIntention;
use App\Models\Member;
use App\Support\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMassIntentionRequest extends FormRequest
{
    use MassIntentionValidationRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', MassIntention::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->intentionRules(),
            'member_id' => ['nullable', 'integer', Rule::exists('members', 'id')->withoutTrashed()],
            'requester_name' => ['required_without:member_id', 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Get the member who asked for the Mass, when they are in the register.
     */
    public function member(): ?Member
    {
        return $this->filled('member_id') ? Member::query()->find($this->integer('member_id')) : null;
    }

    /**
     * Get the intention, in the member's name or the name given at the office.
     *
     * @return array{type: MassIntentionType, intention: string, mass_date: CarbonImmutable, mass_schedule_id: int|null, stipend: Money|null, requester_name: string}
     */
    public function intention(): array
    {
        return $this->intentionData($this->validated('requester_name') ?: (string) $this->member()?->full_name);
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->intentionMessages(),
            'requester_name.required_without' => __('Pick a member or type the name of the person asking.'),
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['mass_date' => 'date', 'mass_schedule_id' => 'Mass', 'member_id' => 'member', 'requester_name' => 'name'];
    }
}
