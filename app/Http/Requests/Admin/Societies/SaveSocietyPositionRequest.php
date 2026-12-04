<?php

namespace App\Http\Requests\Admin\Societies;

use App\Models\Society;
use App\Models\SocietyPosition;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveSocietyPositionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->society());
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['title' => Str::squish((string) $this->input('title'))]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $position = $this->route('position');

        return [
            'title' => [
                'required', 'string', 'max:100',
                Rule::unique('society_positions', 'title')
                    ->where('society_id', $this->society()->id)
                    ->ignore($position instanceof SocietyPosition ? $position->id : null),
            ],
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
}
