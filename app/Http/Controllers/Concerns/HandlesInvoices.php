<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Facades\DB;

trait HandlesInvoices
{
    protected function paidExpression(): string
    {
        return '(SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payments.invoice_id = invoices.id)';
    }

    /**
     * Invoice query with the paid total, restricted to the signed-in client.
     */
    protected function invoiceQuery()
    {
        $query = DB::table('invoices')->join('orders', 'orders.id', '=', 'invoices.order_id')
            ->join('users as clients', 'clients.id', '=', 'orders.client_id')
            ->select('invoices.*', 'orders.number', 'orders.title', 'clients.name as client', 'clients.company', 'clients.email')
            ->selectRaw($this->paidExpression().' as paid');

        return auth()->user()->role === 'client' ? $query->where('orders.client_id', auth()->id()) : $query;
    }
}
