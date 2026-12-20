<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class ProvinceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $wajib = $this->isMethod('patch') ? "sometimes" : "required";
        return [
            "code" => [$wajib, 'string', 'max:10', Rule::unique('provinces')->ignore($this->route('province'))],
            "name" => [$wajib, 'string', 'max:50']
        ];
    }
}
