<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Facades\DB;

trait ScopesOrders
{
    /**
     * Base order query restricted to what the signed-in user may see.
     */
    protected function orderQuery()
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

    /**
     * Find one visible order or fail with a 404.
     */
    protected function order(int $id)
    {
        return $this->orderQuery()->where('orders.id', $id)->first() ?? abort(404);
    }
}
