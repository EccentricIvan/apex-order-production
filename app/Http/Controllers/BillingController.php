<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesInvoices;
use App\Http\Controllers\Concerns\ScopesOrders;
use App\Http\Requests\StorePaymentRequest;
use App\Services\Exports;
use App\Services\Workshop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BillingController extends Controller
{
    use HandlesInvoices, ScopesOrders;

    public function __construct(private Workshop $workshop) {}

    public function index(Request $request)
    {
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
        $data = $request->validate(['due_date' => 'required|date_format:Y-m-d|after_or_equal:today']);
        $this->workshop->write(function () use ($id, $data) {
            $order = $this->order($id);
            Workshop::require(! DB::table('invoices')->where('order_id', $id)->exists(), 'invoice', 'This order already has an invoice.');
            DB::table('invoices')->insert($data + ['order_id' => $id, 'total' => $order->price, 'created_at' => now(), 'updated_at' => now()]);
        });

        return back()->with('success', 'Invoice generated.');
    }

    public function payment(StorePaymentRequest $request, int $id)
    {
        $data = $request->validated();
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
        $invoice = $this->invoiceQuery();
        $payment = null;
        if ($type === 'receipt') {
            $payment = DB::table('payments')->where('id', $id)->first() ?? abort(404);
        }
        $invoice = $invoice->where('invoices.id', $payment->invoice_id ?? $id)->first() ?? abort(404);

        return Exports::pdf('document', compact('type', 'invoice', 'payment'), $type.'-'.$id);
    }
}
