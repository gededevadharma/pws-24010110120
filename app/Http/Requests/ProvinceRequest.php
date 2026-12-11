<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProvinceRequest extends FormRequest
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
            'code' => [
                $wajib, 'string', 'max:10',
                Rule::unique('provinces')->ignore($this->route('province')),
            ],
            'name' => [$wajib, 'string', 'max:50'],
        ];
    }
}
