<?php

namespace App\Http\Controllers;

use App\Services\Exports;
use App\Services\Workshop;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ApexController extends Controller
{
    use ApexAdministration, ApexBilling;

    public const ROLES = ['admin', 'sales', 'designer', 'craftsman', 'accountant', 'client'];

    public const MONEY = ['required', 'decimal:0,2', 'numeric', 'min:0.01', 'max:99999999'];

    public function __construct(private Workshop $workshop) {}

    private function role(string ...$roles): void
    {
        abort_unless(in_array(auth()->user()->role, $roles, true), 403);
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt([...$data, 'disabled_at' => null])) {
            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }
        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    private function orderQuery()
    {
        $user = auth()->user();
        $query = DB::table('orders')->join('users as clients', 'clients.id', '=', 'orders.client_id')
            ->join('categories', 'categories.id', '=', 'orders.category_id')
            ->join('users as designers', 'designers.id', '=', 'orders.designer_id')
            ->select('orders.*', 'clients.name as client', 'categories.name as category', 'designers.name as designer');
        if (in_array($user->role, ['client', 'designer'])) {
            $query->where('orders.'.$user->role.'_id', $user->id);
        }

        if ($user->role === 'craftsman') {
            $query->whereExists(fn ($q) => $q->selectRaw('1')->from('production_assignments')
                ->whereColumn('order_id', 'orders.id')->where('craftsman_id', $user->id));
        }

        return $query;
    }

    private function order(int $id)
    {
        return $this->orderQuery()->where('orders.id', $id)->first() ?? abort(404);
    }

    public function dashboard(Request $request)
    {
        $orders = $this->orderQuery();
        $counts = (clone $orders)->select('orders.stage', DB::raw('count(*) as total'))->groupBy('orders.stage')->pluck('total', 'stage');
        $management = in_array(auth()->user()->role, ['admin', 'accountant']);
        $unpaid = $management ? $this->invoiceQuery()->whereRaw('invoices.total > '.$this->paidExpression())->count() : null;
        $trend = $management ? collect(range(5, 0))->map(function ($offset) {
            $month = now()->startOfMonth()->subMonths($offset);

            return ['month' => $month->format('M Y'), 'total' => DB::table('payments')->whereBetween('paid_on', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()])->sum('amount')];
        }) : collect();
        $workDate = $request->validate(['work_date' => 'nullable|date_format:Y-m-d'])['work_date'] ?? today()->toDateString();
        $role = auth()->user()->role;
        $agenda = in_array($role, ['admin', 'craftsman']) ? $this->orderQuery()
            ->join('production_assignments as schedule', 'schedule.order_id', '=', 'orders.id')
            ->join('users as crew', 'crew.id', '=', 'schedule.craftsman_id')
            ->where('schedule.production_date', $workDate)
            ->when($role === 'craftsman', fn ($q) => $q->where('schedule.craftsman_id', auth()->id()))
            ->addSelect('schedule.hours as planned_hours', 'crew.name as craftsman')
            ->orderBy('crew.name')->orderBy('orders.id')->paginate(12, ['*'], 'work_page')->withQueryString() : null;
        $workloads = auth()->user()->role === 'admin' ? DB::table('users')->where('role', 'craftsman')->whereNull('disabled_at')->orderBy('name')->get()->map(function ($person) use ($workDate) {
            $person->remaining = $this->workshop->availableHours($person->id, $workDate, null);

            return $person;
        }) : collect();

        return view('dashboard', ['recent' => $orders->latest('orders.id')->limit(6)->get(), 'counts' => $counts,
            'today' => $this->orderQuery()->whereDate('orders.created_at', today())->count(), 'unpaid' => $unpaid, 'trend' => $trend, 'workloads' => $workloads, 'workDate' => $workDate, 'agenda' => $agenda]);
    }

    public function orders(Request $request)
    {
        $data = $request->validate(['q' => 'nullable|string|max:100', 'stage' => ['nullable', Rule::in(Workshop::STAGES)]]);
        $term = $data['q'] ?? '';
        $orders = $this->orderQuery()->when($term !== '', fn ($q) => $q->where(function ($q) use ($term) {
            $q->where('orders.number', 'like', "%{$term}%")->orWhere('orders.title', 'like', "%{$term}%")->orWhere('clients.name', 'like', "%{$term}%");
        }))->when($data['stage'] ?? null, fn ($q, $stage) => $q->where('orders.stage', $stage));

        return view('orders', ['orders' => $orders->latest('orders.id')->paginate(12)->withQueryString()]);
    }

    public function orderForm(?int $id = null)
    {
        $this->role('admin', 'sales');
        $order = $id ? $this->order($id) : null;
        $people = DB::table('users')->whereIn('role', ['client', 'designer', 'craftsman'])->whereNull('disabled_at')->orderBy('name')->get()->groupBy('role');

        return view('order-form', compact('order', 'people') + [
            'schedule' => $id ? $this->workshop->schedule($id) : collect(),
            'categories' => DB::table('categories')->orderBy('name')->get(), 'materials' => DB::table('materials')->orderBy('name')->get(),
            'quantities' => $id ? DB::table('order_material')->where('order_id', $id)->pluck('quantity', 'material_id')->all() : [],
        ]);
    }

    private function activeRole(string $role)
    {
        return Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', $role)->whereNull('disabled_at'));
    }

    public function saveOrder(Request $request, ?int $id = null)
    {
        $this->role('admin', 'sales');
        $canSchedule = ! $id || auth()->user()->role === 'admin';
        $legacy = $canSchedule && ! $request->has('assignments') && $request->hasAny(['craftsman_id', 'production_date', 'hours']);
        if ($legacy) {
            $request->merge(['assignments' => [$request->only(['craftsman_id', 'production_date', 'hours'])]]);
        }
        $data = $request->validate([
            'client_id' => ['required', $this->activeRole('client')], 'designer_id' => ['required', $this->activeRole('designer')],
            'category_id' => 'required|exists:categories,id',
            'title' => 'required|string|max:160', 'specifications' => 'required|string|max:10000',
            'due_date' => 'required|date_format:Y-m-d', 'price' => self::MONEY,
            'assignments' => $canSchedule ? 'required|array|list|min:1|max:50' : 'exclude',
            'assignments.*' => 'required|array:craftsman_id,production_date,hours',
            'assignments.*.craftsman_id' => 'required|integer|min:1',
            'assignments.*.production_date' => 'required|date_format:Y-m-d',
            'assignments.*.hours' => 'required|integer|min:1|max:24',
            'materials' => 'required|array', 'materials.*' => 'nullable|integer|min:0|max:1000000',
        ]);
        $orderId = $this->workshop->write(function () use ($id, $data, $canSchedule, $legacy) {
            $old = $id ? $this->order($id) : null;
            $values = Arr::except($data, ['materials', 'assignments']);
            $values['price'] = (int) round($data['price'] * 100);
            if ($old) {
                Workshop::require(in_array($old->stage, ['Design Review', 'Design Approved']), 'title', 'Production has started. The order details are locked.');
                if (DB::table('invoices')->where('order_id', $id)->exists()) {
                    Workshop::require((int) $old->price === $values['price'] && (int) $old->client_id === (int) $values['client_id'], 'price', 'An invoiced order cannot change its price or client.');
                }
                Workshop::require($old->stage !== 'Design Approved' || $old->specifications === $values['specifications'], 'specifications', 'Approved specifications are locked.');
            }
            foreach (['client', 'designer'] as $role) {
                Workshop::require(DB::table('users')->where('id', $values[$role.'_id'])->where('role', $role)->whereNull('disabled_at')->exists(), $role.'_id', 'Select an active account.');
            }
            $existing = $id ? $this->workshop->schedule($id) : collect();
            if ($canSchedule) {
                try {
                    $this->workshop->validateSchedule($data['assignments'], $values['due_date'], $id, $existing);
                } catch (ValidationException $error) {
                    if ($legacy) {
                        $messages = [];
                        foreach ($error->errors() as $field => $errors) {
                            $messages[Str::afterLast($field, '.')] = $errors;
                        }
                        throw ValidationException::withMessages($messages);
                    }
                    throw $error;
                }
                // Mirror the first assignment in the original required columns for compatibility.
                $values += $data['assignments'][0];
            } else {
                Workshop::require(! $existing->contains(fn ($row) => $row->production_date > $values['due_date']), 'due_date', 'The delivery deadline is before a scheduled assignment.');
            }
            $materials = array_filter($data['materials']);
            Workshop::require(count($materials) > 0, 'materials', 'Enter a quantity for at least one material.');
            foreach ($materials as $material => $qty) {
                Workshop::require(ctype_digit((string) $material) && $qty <= $this->workshop->stock((int) $material, $id), 'materials', 'A requested material is unavailable in that quantity.');
            }
            if ($old) {
                foreach (DB::table('order_material')->where('order_id', $id)->get() as $line) {
                    DB::table('materials')->where('id', $line->material_id)->increment('stock', $line->quantity);
                }
                DB::table('order_material')->where('order_id', $id)->delete();
                DB::table('orders')->where('id', $id)->update($values + ['updated_at' => now()]);
            } else {
                $id = DB::table('orders')->insertGetId($values + ['number' => 'APX-'.Str::upper(Str::random(10)), 'sales_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
            }
            if ($canSchedule) {
                DB::table('production_assignments')->where('order_id', $id)->delete();
                DB::table('production_assignments')->insert(array_map(fn ($row) => ['order_id' => $id] + $row, $data['assignments']));
            }
            foreach ($materials as $material => $qty) {
                DB::table('materials')->where('id', $material)->decrement('stock', $qty);
                DB::table('order_material')->insert(['order_id' => $id, 'material_id' => $material, 'quantity' => $qty]);
            }

            return $id;
        });

        return redirect('/orders/'.$orderId)->with('success', 'Order saved.');
    }

    public function deleteOrder(int $id)
    {
        $this->role('admin', 'sales');
        $revisionPaths = [];
        $this->workshop->write(function () use ($id, &$revisionPaths) {
            $order = $this->order($id);
            Workshop::require($order->stage === 'Design Review', 'order', 'Only orders still in Design Review can be cancelled.');
            Workshop::require(! DB::table('invoices')->where('order_id', $id)->exists(), 'order', 'An invoiced order cannot be deleted.');

            foreach (DB::table('order_material')->where('order_id', $id)->get() as $line) {
                DB::table('materials')->where('id', $line->material_id)->increment('stock', $line->quantity);
            }
            $revisionPaths = DB::table('revisions')->where('order_id', $id)->pluck('path')->all();
            DB::table('revisions')->where('order_id', $id)->delete();
            DB::table('production_assignments')->where('order_id', $id)->delete();
            DB::table('order_material')->where('order_id', $id)->delete();
            DB::table('orders')->where('id', $id)->delete();
        });

        foreach ($revisionPaths as $path) {
            Storage::disk('local')->delete($path);
        }

        return redirect('/orders')->with('success', 'Order cancelled and allocated stock returned to inventory.');
    }

    public function availability(Request $request)
    {
        $this->role('admin', 'sales');
        $d = $request->validate(['order' => 'nullable|integer', 'craftsman' => 'nullable|integer', 'date' => 'nullable|date_format:Y-m-d',
            'slots' => 'nullable|array|max:50', 'slots.*.craftsman' => 'required|integer|min:1', 'slots.*.date' => 'required|date_format:Y-m-d']);
        $id = isset($d['order']) ? $this->order((int) $d['order'])->id : null;
        $stock = DB::table('materials')->pluck('id')->mapWithKeys(fn ($material) => [$material => $this->workshop->stock($material, $id)]);

        $slots = collect($d['slots'] ?? [])->map(fn ($slot) => $this->workshop->availableHours((int) $slot['craftsman'], $slot['date'], $id));

        return response()->json(['stock' => $stock, 'slots' => $slots, 'hours' => isset($d['date'], $d['craftsman']) ? $this->workshop->availableHours((int) $d['craftsman'], $d['date'], $id) : null]);
    }

    public function showOrder(int $id)
    {
        $order = $this->order($id);
        $client = auth()->user()->role === 'client';
        $revisions = DB::table('revisions')->where('order_id', $id)->when($client, fn ($q) => $q->whereNotNull('approved_at'))->latest('id')->get();
        $materials = $client ? collect() : DB::table('order_material')->join('materials', 'materials.id', '=', 'material_id')->where('order_id', $id)->get();
        $canBill = in_array(auth()->user()->role, ['admin', 'accountant', 'client']);
        $invoice = $canBill ? $this->invoiceQuery()->where('orders.id', $id)->first() : null;
        $payments = $invoice ? DB::table('payments')->where('invoice_id', $invoice->id)->latest('paid_on')->paginate(10) : collect();

        $schedule = $client ? collect() : $this->workshop->schedule($id);

        return view('order-show', compact('order', 'revisions', 'materials', 'invoice', 'payments', 'schedule'));
    }

    public function stage(Request $request, int $id)
    {
        $this->role('admin', 'designer', 'craftsman');
        $expected = $request->validate(['current_stage' => ['required', Rule::in(Workshop::STAGES)]])['current_stage'];
        $this->workshop->write(function () use ($id, $expected) {
            $order = $this->order($id);
            $role = auth()->user()->role;
            Workshop::require($order->stage === $expected, 'stage', 'The stage has changed. Reload the order and try again.');
            $position = array_search($order->stage, Workshop::STAGES, true);
            $next = Workshop::STAGES[$position + 1] ?? null;
            abort_unless($next && ($role === 'admin' || ($position === 0 ? $role === 'designer' : $role === 'craftsman')), 403);
            if ($position === 0) {
                $latest = DB::table('revisions')->where('order_id', $id)->latest('id')->first();
                Workshop::require($latest !== null, 'design', 'Upload a design revision before approval.');
                DB::table('revisions')->where('id', $latest->id)->update(['approved_at' => now()]);
            }
            DB::table('orders')->where('id', $id)->update(['stage' => $next, 'updated_at' => now()]);
        });

        return back()->with('success', 'Production stage updated.');
    }

    public function revision(Request $request, int $id)
    {
        $this->role('admin', 'designer');
        $this->order($id);
        $data = $request->validate(['design' => 'required|file|mimes:pdf,png,jpg,jpeg|max:10240', 'notes' => 'required|string|max:5000']);
        $path = $data['design']->store('designs', 'local');
        abort_unless($path, 500);
        try {
            $this->workshop->write(function () use ($id, $data, $path) {
                $order = $this->order($id);
                Workshop::require($order->stage === 'Design Review', 'design', 'Design revisions are closed after approval.');
                DB::table('revisions')->insert(['order_id' => $id, 'author_id' => auth()->id(), 'path' => $path,
                    'filename' => Str::slug(pathinfo($data['design']->getClientOriginalName(), PATHINFO_FILENAME)).'.'.$data['design']->extension(),
                    'notes' => $data['notes'], 'created_at' => now(), 'updated_at' => now()]);
            });
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }

        return back()->with('success', 'Design revision uploaded.');
    }

    public function specifications(int $id)
    {
        $order = $this->order($id);
        abort_if($order->stage === 'Design Review', 404);

        return Exports::pdf('specifications', compact('order'), $order->number.'-specifications');
    }

    public function design(int $id)
    {
        $revision = DB::table('revisions')->where('id', $id)->first() ?? abort(404);
        $this->order($revision->order_id);
        abort_if(auth()->user()->role === 'client' && ! $revision->approved_at, 404);

        return Storage::disk('local')->download($revision->path, $revision->filename);
    }
}
