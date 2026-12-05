<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ApexDemoSeeder
{
    public function run(string $password): void
    {
        DB::transaction(function () use ($password) {
            $hash = Hash::make($password);
            $users = [];
            foreach (['admin' => 'Ivan Ssenabulya', 'sales' => 'Jordan West', 'designer' => 'Avery Park', 'craftsman' => 'Riley Bennett', 'accountant' => 'Cameron Patel', 'client' => 'Taylor Brooks'] as $role => $name) {
                $users[$role] = DB::table('users')->insertGetId(['name' => $name, 'email' => $role.'@example.test', 'role' => $role,
                    'company' => $role === 'client' ? 'Northline Partners' : 'Apex', 'password' => $hash, 'created_at' => now(), 'updated_at' => now()]);
            }
            $category = DB::table('categories')->insertGetId(['name' => 'Workplace furniture']);
            DB::table('categories')->insert([['name' => 'Reception & hospitality'], ['name' => 'Commercial joinery']]);
            $material = DB::table('materials')->insertGetId(['name' => 'Oak veneer panel', 'unit' => 'sheets', 'stock' => 32]);
            DB::table('materials')->insert([['name' => 'Black steel legs', 'unit' => 'pieces', 'stock' => 45], ['name' => 'Edge banding', 'unit' => 'metres', 'stock' => 120]]);
            foreach (['Boardroom table', 'Reception millwork', 'Breakout shelving'] as $index => $title) {
                $date = today()->addDays($index)->toDateString();
                $order = DB::table('orders')->insertGetId([
                    'number' => 'APX-DEMO-00'.($index + 1), 'title' => $title, 'client_id' => $users['client'], 'category_id' => $category,
                    'sales_id' => $users['sales'], 'designer_id' => $users['designer'], 'craftsman_id' => $users['craftsman'],
                    'production_date' => $date, 'due_date' => today()->addDays(12 + $index)->toDateString(), 'hours' => 3 + $index,
                    'specifications' => 'Natural oak finish. Confirm final dimensions against the site survey before cutting.',
                    'price' => 250000 + 100000 * $index, 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('production_assignments')->insert([
                    'order_id' => $order, 'craftsman_id' => $users['craftsman'], 'production_date' => $date, 'hours' => 3 + $index,
                ]);
                DB::table('order_material')->insert(['order_id' => $order, 'material_id' => $material, 'quantity' => 2]);
                // Stock tracks unallocated units, so demo reservations must be deducted.
                DB::table('materials')->where('id', $material)->decrement('stock', 2);
                if ($index === 0) {
                    $invoice = DB::table('invoices')->insertGetId(['order_id' => $order, 'total' => 250000, 'due_date' => today()->addDays(12)->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
                    DB::table('payments')->insert(['invoice_id' => $invoice, 'amount' => 75000, 'method' => 'Bank transfer', 'reference' => 'DEMO-DEP-001', 'paid_on' => today()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        });
    }
}
