<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveDirectoryRequest;
use App\Services\Workshop;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DirectoryController extends Controller
{
    public function __construct(private Workshop $workshop) {}

    public function show(Request $request, string $section)
    {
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

    public function client(int $id)
    {
        $client = DB::table('users')->where('id', $id)->where('role', 'client')->first() ?? abort(404);
        $orders = DB::table('orders')->join('categories', 'categories.id', '=', 'orders.category_id')
            ->join('users as designers', 'designers.id', '=', 'orders.designer_id')
            ->where('orders.client_id', $id)->orderByDesc('orders.id')
            ->select('orders.*', 'categories.name as category', 'designers.name as designer')->get();
        $invoices = DB::table('invoices')->join('orders', 'orders.id', '=', 'invoices.order_id')
            ->where('orders.client_id', $id)->orderByDesc('invoices.id')
            ->select('invoices.*', 'orders.number')
            ->selectRaw('(SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payments.invoice_id = invoices.id) as paid')->get();
        $payments = DB::table('payments')->join('invoices', 'invoices.id', '=', 'payments.invoice_id')
            ->join('orders', 'orders.id', '=', 'invoices.order_id')
            ->where('orders.client_id', $id)->orderByDesc('payments.paid_on')->select('payments.*')->get();

        return view('client-detail', compact('client', 'orders', 'invoices', 'payments'));
    }

    public function save(SaveDirectoryRequest $request, string $section, ?int $id = null)
    {
        $person = in_array($section, ['clients', 'employees']);
        $target = $this->directoryQuery($section);
        $existing = $id ? (clone $target)->where('id', $id)->first() ?? abort(404) : null;
        $data = $request->validated();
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

    public function destroy(string $section, int $id)
    {
        $target = $this->directoryQuery($section);
        $record = (clone $target)->where('id', $id)->first() ?? abort(404);
        $this->workshop->write(function () use ($section, $id, $record, $target) {
            $inUse = match ($section) {
                'clients' => DB::table('orders')->where('client_id', $id)->exists(),
                'employees' => DB::table('orders')->where('sales_id', $id)->orWhere('designer_id', $id)->orWhere('craftsman_id', $id)->exists()
                    || DB::table('production_assignments')->where('craftsman_id', $id)->exists()
                    || DB::table('revisions')->where('author_id', $id)->exists(),
                'categories' => DB::table('orders')->where('category_id', $id)->exists(),
                'materials' => DB::table('order_material')->where('material_id', $id)->exists(),
                default => false,
            };
            Workshop::require(! $inUse, 'record', 'This record is linked to orders or production history and cannot be removed. Disable the account instead.');
            $target->where('id', $id)->delete();
        });

        return redirect('/directory/'.$section)->with('success', $record->name.' removed.');
    }
}
