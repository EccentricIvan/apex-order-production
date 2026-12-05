<?php

namespace App\Http\Requests;

use App\Services\Workshop;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()->role, ['admin', 'designer', 'craftsman'], true);
    }

    public function rules(): array
    {
        return ['current_stage' => ['required', Rule::in(Workshop::STAGES)]];
    }
}
