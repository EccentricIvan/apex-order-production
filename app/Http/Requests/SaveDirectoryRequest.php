<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveDirectoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === 'admin';
    }

    public function rules(): array
    {
        $section = $this->route('section');
        $id = $this->route('id');
        $person = in_array($section, ['clients', 'employees']);
        $name = ['required', 'string', 'max:120'];
        if (! $person) {
            $name[] = Rule::unique($section, 'name')->ignore($id);
        }
        $rules = ['name' => $name];
        if ($person) {
            $rules += [
                'email' => ['required', 'email', 'max:180', Rule::unique('users', 'email')->ignore($id)],
                'phone' => 'nullable|string|max:40',
                'company' => 'nullable|string|max:120',
                'password' => [($id ? 'nullable' : 'required'), 'string', 'min:12', 'max:72'],
                'disabled' => 'nullable|boolean',
            ];
        }
        if ($section === 'employees') {
            $rules += ['role' => ['required', Rule::in(['sales', 'designer', 'craftsman', 'accountant'])], 'daily_capacity' => 'required|integer|min:1|max:24'];
        }
        if ($section === 'materials') {
            $rules += ['unit' => 'required|string|max:30', 'stock' => 'required|integer|min:0|max:100000000'];
        }

        return $rules;
    }
}
