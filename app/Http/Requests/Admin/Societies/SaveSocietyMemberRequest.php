<?php

namespace App\Http\Requests\Admin\Societies;

use App\Models\Society;
use App\Models\SocietyMembership;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Adds a member to a society or changes when they joined and left. Staff
 * use it from the admin and the society's leaders from the portal.
 */
class SaveSocietyMemberRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can($this->routeIs('portal.*') ? 'lead' : 'update', $this->society());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'member_id' => [Rule::requiredIf(! $this->isUpdate()), Rule::prohibitedIf($this->isUpdate()), 'integer', Rule::exists('members', 'id')->withoutTrashed()],
            'joined_on' => ['nullable', 'date', 'before_or_equal:today'],
            'left_on' => [Rule::prohibitedIf(! $this->isUpdate()), 'nullable', 'date'],
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['member_id' => 'member', 'joined_on' => 'date joined', 'left_on' => 'date left'];
    }

    /**
     * Get the society from the route.
     */
    public function society(): Society
    {
        $society = $this->route('society');

        return $society instanceof Society ? $society : abort(404);
    }

    /**
     * Get the day the member joined.
     */
    public function joinedOn(): ?CarbonImmutable
    {
        return $this->date('joined_on')?->toImmutable();
    }

    /**
     * Get the day the member left.
     */
    public function leftOn(): ?CarbonImmutable
    {
        return $this->date('left_on')?->toImmutable();
    }

    /**
     * Whether an existing membership is being changed.
     */
    private function isUpdate(): bool
    {
        return $this->route('membership') instanceof SocietyMembership;
    }
}
