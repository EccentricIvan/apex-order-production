<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesInvoices;
use App\Http\Controllers\Concerns\ScopesOrders;
use App\Services\Workshop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    use HandlesInvoices, ScopesOrders;

    public function __construct(private Workshop $workshop) {}

    public function __invoke(Request $request)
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
}
