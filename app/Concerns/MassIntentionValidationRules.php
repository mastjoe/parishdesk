<?php

namespace App\Concerns;

use App\Enums\MassIntentionType;
use App\Models\ParishSetting;
use App\Support\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * The rules and accessors shared by the portal and office forms that book
 * a Mass intention. Use it in a FormRequest.
 */
trait MassIntentionValidationRules
{
    /**
     * Get the rules for the intention, its Mass and the stipend.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function intentionRules(): array
    {
        return [
            'type' => ['required', Rule::enum(MassIntentionType::class)],
            'intention' => ['required', 'string', 'max:500'],
            'mass_date' => ['required', 'date', 'after_or_equal:'.ParishSetting::today()->toDateString()],
            'mass_schedule_id' => ['nullable', 'integer'],
            'stipend' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
        ];
    }

    /**
     * Get the intention as the BookMassIntention action takes it.
     *
     * @return array{type: MassIntentionType, intention: string, mass_date: CarbonImmutable, mass_schedule_id: int|null, stipend: Money|null, requester_name: string}
     */
    protected function intentionData(string $requesterName): array
    {
        $stipend = $this->validated('stipend');

        return [
            'type' => MassIntentionType::from($this->validated('type')),
            'intention' => $this->validated('intention'),
            'mass_date' => CarbonImmutable::parse($this->validated('mass_date')),
            'mass_schedule_id' => $this->validated('mass_schedule_id') !== null ? (int) $this->validated('mass_schedule_id') : null,
            'stipend' => $stipend !== null && $stipend !== '' ? Money::fromMajor($stipend, ParishSetting::current()->currency) : null,
            'requester_name' => $requesterName,
        ];
    }

    /**
     * Get the error messages for the shared rules.
     *
     * @return array<string, string>
     */
    protected function intentionMessages(): array
    {
        return [
            'mass_date.after_or_equal' => __('Choose today or a later date.'),
        ];
    }
}
