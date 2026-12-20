<?php

namespace App\Http\Requests\Admin\People;

use App\Enums\FamilyRole;
use App\Models\Family;
use App\Models\Member;
use App\Rules\OneParentPerFamily;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFamilyMemberRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request. A member of
     * another family is not found here, before their role is validated.
     */
    public function authorize(): bool
    {
        $family = $this->route('family');
        $member = $this->route('member');

        if (! $family instanceof Family || ! $this->user()->can('update', $family)) {
            return false;
        }

        abort_unless($member instanceof Member && $member->family_id === $family->id, 404);

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'family_role' => ['required', Rule::enum(FamilyRole::class), $this->oneParent()],
        ];
    }

    /**
     * Keep the family to one father and one mother.
     */
    private function oneParent(): OneParentPerFamily
    {
        $family = $this->route('family');
        $member = $this->route('member');

        return new OneParentPerFamily(
            $family instanceof Family ? $family->id : null,
            $member instanceof Member ? $member->id : null,
        );
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['family_role' => 'role'];
    }
}
