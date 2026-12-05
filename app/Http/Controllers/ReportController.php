<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesInvoices;
use App\Http\Controllers\Concerns\ScopesOrders;
use App\Services\Exports;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    use HandlesInvoices, ScopesOrders;

    public function index(Request $request, ?string $report = null, ?string $format = null)
    {
        $report ??= 'sales';
        $dates = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from']);
        $from = $dates['from'] ?? ($report === 'sales' ? today()->toDateString() : now()->startOfYear()->toDateString());
        $to = $dates['to'] ?? ($report === 'pipeline' ? now()->endOfYear()->toDateString() : today()->toDateString());
        $money = fn ($value) => number_format($value / 100, 2, '.', '');
        [$heading,$columns,$query,$transform] = match ($report) {
            'pipeline' => ['Production pipeline', ['Order number', 'Title', 'Craftsman', 'Production date', 'Hours', 'Due date', 'Stage', 'Deadline check'],
                $this->orderQuery()->join('production_assignments as schedule', 'schedule.order_id', '=', 'orders.id')
                    ->join('users as craftspeople', 'craftspeople.id', '=', 'schedule.craftsman_id')
                    ->addSelect('schedule.production_date as work_date', 'schedule.hours as planned_hours', 'craftspeople.name as craftsman')
                    ->where('orders.stage', '<>', 'Delivered')->whereBetween('schedule.production_date', [$from, $to])
                    ->orderBy('schedule.production_date')->orderBy('orders.id')->orderBy('schedule.craftsman_id'),
                fn ($r) => [$r->number, $r->title, $r->craftsman, $r->work_date, $r->planned_hours, $r->due_date, $r->stage, $r->work_date > $r->due_date ? 'After delivery deadline' : 'Within deadline']],
            'unpaid' => ['Unpaid invoices', ['Invoice ID', 'Order number', 'Client', 'Invoice due', 'Total', 'Paid', 'Balance'],
                $this->invoiceQuery()->whereRaw('invoices.total > '.$this->paidExpression())->whereDate('invoices.created_at', '>=', $from)->whereDate('invoices.created_at', '<=', $to)->orderBy('invoices.id'),
                fn ($r) => [$r->id, $r->number, $r->client, $r->due_date, $money($r->total), $money($r->paid), $money($r->total - $r->paid)]],
            'revenue' => ['Cash receipts', ['Payment date', 'Reference', 'Method', 'Amount'],
                DB::table('payments')->whereBetween('paid_on', [$from, $to])->orderBy('paid_on')->orderBy('id'),
                fn ($r) => [$r->paid_on, $r->reference, $r->method, $money($r->amount)]],
            default => ['Daily sales', ['Order number', 'Title', 'Client', 'Order date', 'Value'],
                $this->orderQuery()->whereDate('orders.created_at', '>=', $from)->whereDate('orders.created_at', '<=', $to)->orderBy('orders.id'),
                fn ($r) => [$r->number, $r->title, $r->client, substr($r->created_at, 0, 10), $money($r->price)]],
        };
        if (! $format) {
            $page = $query->paginate(15)->withQueryString();
            $rows = $page->getCollection()->map($transform);

            return view('reports', compact('report', 'heading', 'columns', 'rows', 'from', 'to', 'page'));
        }
        $rows = $query->lazy()->map($transform);

        return Exports::report($format, $report, $heading, $columns, $rows, $from, $to);
    }
}
