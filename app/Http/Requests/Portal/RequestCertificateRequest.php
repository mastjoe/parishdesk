<?php

namespace App\Http\Requests\Portal;

use App\Actions\Sacraments\RequestCertificate;
use App\Enums\SacramentType;
use App\Models\Member;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RequestCertificateRequest extends FormRequest
{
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
        $describing = $this->input('sacrament_record_id') === null;

        return [
            'member_id' => ['required', 'integer', Rule::in($this->eligibleMemberIds())],
            'sacrament_record_id' => ['nullable', 'integer'],
            'sacrament_type' => [Rule::requiredIf($describing), 'nullable', Rule::in(array_map(fn (SacramentType $type): string => $type->value, SacramentType::withCertificates()))],
            'particulars' => ['nullable', 'array:name,received_around,father_name,mother_name'],
            'particulars.name' => ['nullable', 'string', 'max:255'],
            'particulars.received_around' => [Rule::requiredIf($describing), 'nullable', 'string', 'max:100'],
            'particulars.father_name' => ['nullable', 'string', 'max:255'],
            'particulars.mother_name' => ['nullable', 'string', 'max:255'],
            'purpose' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Get the member the certificate is for.
     */
    public function member(): Member
    {
        return Member::query()->findOrFail($this->integer('member_id'));
    }

    /**
     * Get the request as the RequestCertificate action takes it.
     *
     * @return array{sacrament_record_id: int|null, sacrament_type: string|null, particulars: array{name?: string, received_around?: string, father_name?: string, mother_name?: string}|null, purpose: string|null, note: string|null}
     */
    public function certificate(): array
    {
        return [
            'sacrament_record_id' => $this->validated('sacrament_record_id') !== null ? (int) $this->validated('sacrament_record_id') : null,
            'sacrament_type' => $this->validated('sacrament_type'),
            'particulars' => $this->validated('particulars'),
            'purpose' => $this->validated('purpose'),
            'note' => $this->validated('note'),
        ];
    }

    /**
     * Get the ids of the members the signed-in member may ask for.
     *
     * @return list<int>
     */
    private function eligibleMemberIds(): array
    {
        $member = $this->user()->member;

        if ($member === null) {
            return [];
        }

        return array_values(app(RequestCertificate::class)->eligibleMembers($member)->map(fn (Member $person): int => $person->id)->all());
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'member_id' => 'person',
            'sacrament_record_id' => 'register entry',
            'sacrament_type' => 'sacrament',
            'particulars.name' => 'name',
            'particulars.received_around' => 'when it was received',
            'particulars.father_name' => "father's name",
            'particulars.mother_name' => "mother's name",
        ];
    }
}
