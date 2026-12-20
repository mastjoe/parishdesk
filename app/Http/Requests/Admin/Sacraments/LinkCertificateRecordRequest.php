<?php

namespace App\Http\Requests\Admin\Sacraments;

use App\Models\CertificateRequest;
use App\Models\SacramentRecord;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LinkCertificateRecordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $request = $this->route('certificateRequest');

        return $request instanceof CertificateRequest && $this->user()->can('handle', $request);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'sacrament_record_id' => ['required', 'integer', Rule::exists('sacrament_records', 'id')->withoutTrashed()],
        ];
    }

    /**
     * Get the register entry to issue the certificate from.
     */
    public function record(): SacramentRecord
    {
        return SacramentRecord::query()->findOrFail($this->integer('sacrament_record_id'));
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['sacrament_record_id' => 'register entry'];
    }
}
