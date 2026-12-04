<?php

namespace App\Http\Requests\Admin\Societies;

use App\Models\Society;
use App\Models\SocietyLeadershipTerm;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveLeadershipTermRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->society());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'society_position_id' => [Rule::requiredIf(! $this->isUpdate()), Rule::prohibitedIf($this->isUpdate()), 'integer', Rule::exists('society_positions', 'id')->where('society_id', $this->society()->id)],
            'member_id' => ['required', 'integer', Rule::exists('members', 'id')],
            'started_on' => ['required', 'date'],
            'ended_on' => ['nullable', 'date', 'after_or_equal:started_on'],
            'elected_on' => ['nullable', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'society_position_id' => 'office',
            'member_id' => 'member',
            'started_on' => 'start date',
            'ended_on' => 'end date',
            'elected_on' => 'election date',
        ];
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
     * Whether an existing term is being corrected. A term stays in its office.
     */
    private function isUpdate(): bool
    {
        return $this->route('term') instanceof SocietyLeadershipTerm;
    }

    /**
     * Get the term's validated details.
     *
     * @return array{member_id: int, started_on: CarbonImmutable, ended_on: CarbonImmutable|null, elected_on: CarbonImmutable|null, notes: string|null}
     */
    public function term(): array
    {
        return [
            'member_id' => $this->integer('member_id'),
            'started_on' => $this->date('started_on')->toImmutable()->startOfDay(),
            'ended_on' => $this->date('ended_on')?->toImmutable()->startOfDay(),
            'elected_on' => $this->date('elected_on')?->toImmutable()->startOfDay(),
            'notes' => $this->input('notes'),
        ];
    }
}
