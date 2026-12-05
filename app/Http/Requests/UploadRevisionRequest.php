<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadRevisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()->role, ['admin', 'designer'], true);
    }

    public function rules(): array
    {
        return [
            'design' => 'required|file|mimes:pdf,png,jpg,jpeg|max:10240',
            'notes' => 'required|string|max:5000',
        ];
    }
}
