<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Workshop
{
    public const STAGES = ['Design Review', 'Design Approved', 'In Production', 'Quality Check', 'Ready for Delivery', 'Delivered'];

    public function write(callable $operation): mixed
    {
        return DB::transaction(function () use ($operation) {
            // Acquire a shared write lock before checking stock, workload, or balances.
            DB::table('operations_lock')->where('id', 1)->increment('version');

            return $operation();
        }, 5);
    }

    public function availableHours(int $craftsman, string $date, ?int $order): int
    {
        $capacity = DB::table('users')->where('id', $craftsman)->where('role', 'craftsman')->whereNull('disabled_at')->value('daily_capacity');
        $booked = DB::table('production_assignments')->where('craftsman_id', $craftsman)->where('production_date', $date)
            ->when($order, fn ($q) => $q->where('order_id', '<>', $order))->sum('hours');

        return max(0, (int) $capacity - (int) $booked);
    }

    public function schedule(int $order)
    {
        return DB::table('production_assignments')->join('users', 'users.id', '=', 'production_assignments.craftsman_id')
            ->where('order_id', $order)->orderBy('production_date')->orderBy('craftsman_id')
            ->get(['craftsman_id', 'production_date', 'hours', 'users.name as craftsman']);
    }

    public function validateSchedule(array $rows, string $due, ?int $order, $existing): void
    {
        $seen = [];
        $previous = $existing->keyBy(fn ($row) => $row->craftsman_id.':'.$row->production_date);
        foreach ($rows as $index => $row) {
            $craft = (int) $row['craftsman_id'];
            $date = $row['production_date'];
            $key = $craft.':'.$date;
            $field = 'assignments.'.$index;
            self::require(! isset($seen[$key]), $field.'.production_date', 'Combine hours into one assignment per craftsman and date.');
            $seen[$key] = true;
            self::require($date <= $due, $field.'.production_date', "Work on {$date} falls after the delivery deadline.");
            if ($date < today()->toDateString()) {
                $old = $previous->get($key);
                self::require($old && (int) $old->hours === (int) $row['hours'], $field.'.production_date', 'Past assignments can only be carried over unchanged.');

                continue;
            }
            $person = DB::table('users')->where('id', $craft)->where('role', 'craftsman')->whereNull('disabled_at')->first();
            self::require($person !== null, $field.'.craftsman_id', 'Select an active craftsman.');
            $available = $this->availableHours($craft, $date, $order);
            self::require((int) $row['hours'] <= $available, $field.'.hours', "{$person->name} has {$available} hour(s) available on {$date}.");
        }
        foreach ($previous as $key => $row) {
            self::require($row->production_date >= today()->toDateString() || isset($seen[$key]), 'assignments', 'Past assignments cannot be removed.');
        }
    }

    public function stock(int $material, ?int $order): int
    {
        $existing = $order ? DB::table('order_material')->where('order_id', $order)->where('material_id', $material)->value('quantity') : 0;

        return (int) DB::table('materials')->where('id', $material)->value('stock') + (int) $existing;
    }

    public static function require(bool $condition, string $field, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }
}
