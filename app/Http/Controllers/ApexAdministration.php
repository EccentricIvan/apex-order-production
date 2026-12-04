<?php

namespace App\Http\Controllers;

use App\Services\Workshop;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

trait ApexAdministration
{
    public function directory(Request $request, string $section)
    {
        $this->role('admin');
        $table = in_array($section, ['clients', 'employees']) ? 'users' : $section;
        $term = $request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '';
        $query = $this->directoryQuery($section)->when($term, fn ($q) => $q->where('name', 'like', "%{$term}%"));
        if ($table === 'users') {
            $query->select('id', 'name', 'email', 'phone', 'company', 'role', 'daily_capacity', 'disabled_at');
        }

        return view('directory', ['section' => $section, 'rows' => $query->orderBy('name')->paginate(10)->withQueryString()]);
    }

    private function directoryQuery(string $section)
    {
        return match ($section) {
            'clients' => DB::table('users')->where('role', 'client'),
            'employees' => DB::table('users')->whereNotIn('role', ['admin', 'client']),
            default => DB::table($section),
        };
    }

    public function saveDirectory(Request $request, string $section, ?int $id = null)
    {
        $this->role('admin');
        $person = in_array($section, ['clients', 'employees']);
        $target = $this->directoryQuery($section);
        $existing = $id ? (clone $target)->where('id', $id)->first() ?? abort(404) : null;
        $name = ['required', 'string', 'max:120'];
        if (! $person) {
            $name[] = Rule::unique($section, 'name')->ignore($id);
        }
        $rules = ['name' => $name];
        if ($person) {
            $rules += ['email' => ['required', 'email', 'max:180', Rule::unique('users', 'email')->ignore($id)],
                'phone' => 'nullable|string|max:40', 'company' => 'nullable|string|max:120',
                'password' => [($id ? 'nullable' : 'required'), 'string', 'min:12', 'max:72'], 'disabled' => 'nullable|boolean'];
        }
        if ($section === 'employees') {
            $rules += ['role' => ['required', Rule::in(['sales', 'designer', 'craftsman', 'accountant'])], 'daily_capacity' => 'required|integer|min:1|max:24'];
        }
        if ($section === 'materials') {
            $rules += ['unit' => 'required|string|max:30', 'stock' => 'required|integer|min:0|max:100000000'];
        }
        $data = $request->validate($rules);
        $this->workshop->write(function () use ($section, $person, $existing, $id, $data, $target) {
            $values = Arr::except($data, ['password', 'disabled']);
            if ($person) {
                $values['role'] = $section === 'clients' ? 'client' : $data['role'];
                if (! empty($data['password'])) {
                    $values['password'] = Hash::make($data['password']);
                }
                $values['disabled_at'] = ! empty($data['disabled']) ? ($existing->disabled_at ?? now()) : null;
                $values['updated_at'] = now();
                if ($existing) {
                    $column = $existing->role.'_id';
                    if (in_array($existing->role, ['client', 'sales', 'designer', 'craftsman']) && $existing->role !== $values['role']) {
                        Workshop::require(! DB::table($existing->role === 'craftsman' ? 'production_assignments' : 'orders')->where($column, $id)->exists(), 'role', 'This role cannot change while the account has order history.');
                    }
                    if ($existing->role === 'craftsman') {
                        $peak = DB::table('production_assignments')->where('craftsman_id', $id)->where('production_date', '>=', today()->toDateString())
                            ->selectRaw('SUM(hours) AS booked')->groupBy('production_date')->orderByDesc('booked')->value('booked');
                        Workshop::require(($values['daily_capacity'] ?? 8) >= (int) $peak, 'daily_capacity', 'Capacity is below an existing booking.');
                    }
                }
            }
            if ($id) {
                $target->where('id', $id)->update($values);
            } else {
                DB::table($person ? 'users' : $section)->insert($values + ($person ? ['created_at' => now()] : []));
            }
        });

        return redirect('/directory/'.$section)->with('success', 'Record saved.');
    }
}
