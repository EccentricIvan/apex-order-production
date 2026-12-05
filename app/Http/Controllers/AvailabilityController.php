<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesOrders;
use App\Services\Workshop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AvailabilityController extends Controller
{
    use ScopesOrders;

    public function __construct(private Workshop $workshop) {}

    /**
     * Live JSON feed of material stock and craftsman hours for the order form.
     */
    public function __invoke(Request $request)
    {
        $d = $request->validate(['order' => 'nullable|integer', 'craftsman' => 'nullable|integer', 'date' => 'nullable|date_format:Y-m-d',
            'slots' => 'nullable|array|max:50', 'slots.*.craftsman' => 'required|integer|min:1', 'slots.*.date' => 'required|date_format:Y-m-d']);
        $id = isset($d['order']) ? $this->order((int) $d['order'])->id : null;
        $stock = DB::table('materials')->pluck('id')->mapWithKeys(fn ($material) => [$material => $this->workshop->stock($material, $id)]);

        $slots = collect($d['slots'] ?? [])->map(fn ($slot) => $this->workshop->availableHours((int) $slot['craftsman'], $slot['date'], $id));

        return response()->json(['stock' => $stock, 'slots' => $slots, 'hours' => isset($d['date'], $d['craftsman']) ? $this->workshop->availableHours((int) $d['craftsman'], $d['date'], $id) : null]);
    }
}
