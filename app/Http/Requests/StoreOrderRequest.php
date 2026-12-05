<?php

namespace App\Http\Requests;

use App\Support\Rules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    private bool $legacyUsed = false;

    public function authorize(): bool
    {
        return in_array($this->user()->role, ['admin', 'sales'], true);
    }

    /**
     * Older forms post a single craftsman/date/hours triple instead of assignments.
     */
    protected function prepareForValidation(): void
    {
        if ($this->canSchedule() && ! $this->has('assignments') && $this->hasAny(['craftsman_id', 'production_date', 'hours'])) {
            $this->legacyUsed = true;
            $this->merge(['assignments' => [$this->only(['craftsman_id', 'production_date', 'hours'])]]);
        }
    }

    /**
     * Whether the request used the legacy single-assignment fields.
     */
    public function usedLegacyFields(): bool
    {
        return $this->legacyUsed;
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', $this->activeRole('client')],
            'designer_id' => ['required', $this->activeRole('designer')],
            'category_id' => 'required|exists:categories,id',
            'title' => 'required|string|max:160',
            'specifications' => 'required|string|max:10000',
            'due_date' => 'required|date_format:Y-m-d',
            'price' => Rules::MONEY,
            'assignments' => $this->canSchedule() ? 'required|array|list|min:1|max:50' : 'exclude',
            'assignments.*' => 'required|array:craftsman_id,production_date,hours',
            'assignments.*.craftsman_id' => 'required|integer|min:1',
            'assignments.*.production_date' => 'required|date_format:Y-m-d',
            'assignments.*.hours' => 'required|integer|min:1|max:24',
            'materials' => 'required|array',
            'materials.*' => 'nullable|integer|min:0|max:1000000',
        ];
    }

    /**
     * Only administrators may reschedule an existing order.
     */
    public function canSchedule(): bool
    {
        return ! ($this->route('order') ?? $this->route('id')) || $this->user()->role === 'admin';
    }

    private function activeRole(string $role)
    {
        return Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', $role)->whereNull('disabled_at'));
    }
}
