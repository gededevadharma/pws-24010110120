<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // POST dan PUT wajib lengkap, PATCH boleh sebagian
        $wajib = $this->isMethod('patch') ? 'sometimes' : 'required';

        return [
            'province_id' => [
                $wajib, 'integer',
                Rule::exists('provinces', 'id')->whereNull('deleted_at'),
            ],
            'code' => [
                $wajib, 'string', 'max:10',
                Rule::unique('cities')->ignore($this->route('city')),
            ],
            'name' => [$wajib, 'string', 'max:100'],
        ];
    }
}
