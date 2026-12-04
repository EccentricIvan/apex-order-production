<?php

namespace App\Http\Controllers;

use App\Services\Exports;
use App\Services\Workshop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

trait ApexBilling
{
    private function paidExpression(): string
    {
        return '(SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payments.invoice_id = invoices.id)';
    }

    private function invoiceQuery()
    {
        $query = DB::table('invoices')->join('orders', 'orders.id', '=', 'invoices.order_id')
            ->join('users as clients', 'clients.id', '=', 'orders.client_id')
            ->select('invoices.*', 'orders.number', 'orders.title', 'clients.name as client', 'clients.company', 'clients.email')
            ->selectRaw($this->paidExpression().' as paid');

        return auth()->user()->role === 'client' ? $query->where('orders.client_id', auth()->id()) : $query;
    }

    public function billing(Request $request)
    {
        $this->role('admin', 'accountant', 'client');
        $data = $request->validate(['q' => 'nullable|string|max:100', 'status' => 'nullable|in:paid,unpaid', 'method' => 'nullable|in:Bank transfer,Card,Cash,Mobile money']);
        $term = $data['q'] ?? '';
        $base = $this->invoiceQuery();
        $invoices = (clone $base)->when($term, fn ($q) => $q->where(fn ($q) => $q->where('orders.number', 'like', "%{$term}%")->orWhere('clients.name', 'like', "%{$term}%")))
            ->when($data['status'] ?? null, fn ($q, $status) => $q->whereRaw('invoices.total '.($status === 'paid' ? '<=' : '>').' '.$this->paidExpression()));
        $payments = $base->join('payments', 'payments.invoice_id', '=', 'invoices.id')
            ->select('payments.*', 'orders.number', 'clients.name as client')
            ->when($term, fn ($q) => $q->where(fn ($q) => $q->where('payments.reference', 'like', "%{$term}%")->orWhere('orders.number', 'like', "%{$term}%")->orWhere('clients.name', 'like', "%{$term}%")))
            ->when($data['method'] ?? null, fn ($q, $method) => $q->where('payments.method', $method));

        return view('billing', ['invoices' => $invoices->latest('invoices.id')->paginate(12)->withQueryString(),
            'payments' => $payments->latest('payments.paid_on')->latest('payments.id')->paginate(12, ['*'], 'payments_page')->withQueryString()]);
    }

    public function invoice(Request $request, int $id)
    {
        $this->role('accountant');
        $data = $request->validate(['due_date' => 'required|date_format:Y-m-d|after_or_equal:today']);
        $this->workshop->write(function () use ($id, $data) {
            $order = $this->order($id);
            Workshop::require(! DB::table('invoices')->where('order_id', $id)->exists(), 'invoice', 'This order already has an invoice.');
            DB::table('invoices')->insert($data + ['order_id' => $id, 'total' => $order->price, 'created_at' => now(), 'updated_at' => now()]);
        });

        return back()->with('success', 'Invoice generated.');
    }

    public function payment(Request $request, int $id)
    {
        $this->role('accountant');
        $data = $request->validate(['amount' => self::MONEY, 'reference' => 'required|string|max:100|unique:payments,reference',
            'method' => ['required', Rule::in(['Bank transfer', 'Card', 'Cash', 'Mobile money'])], 'paid_on' => 'required|date_format:Y-m-d|before_or_equal:today']);
        $this->workshop->write(function () use ($id, $data) {
            $invoice = $this->invoiceQuery()->where('invoices.id', $id)->first() ?? abort(404);
            $data['amount'] = (int) round($data['amount'] * 100);
            Workshop::require($data['amount'] <= $invoice->total - $invoice->paid, 'amount', 'Payment exceeds the outstanding balance.');
            Workshop::require(! DB::table('payments')->where('reference', $data['reference'])->exists(), 'reference', 'Payment reference already recorded.');
            DB::table('payments')->insert($data + ['invoice_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
        });

        return back()->with('success', 'Payment recorded.');
    }

    public function document(string $type, int $id)
    {
        $this->role('admin', 'accountant', 'client');
        $invoice = $this->invoiceQuery();
        $payment = null;
        if ($type === 'receipt') {
            $payment = DB::table('payments')->where('id', $id)->first() ?? abort(404);
        }
        $invoice = $invoice->where('invoices.id', $payment->invoice_id ?? $id)->first() ?? abort(404);

        return Exports::pdf('document', compact('type', 'invoice', 'payment'), $type.'-'.$id);
    }

    public function reports(Request $request, ?string $report = null, ?string $format = null)
    {
        $this->role('admin', 'accountant');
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
