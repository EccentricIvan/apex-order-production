<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role')->default('client');
            $t->string('phone')->nullable();
            $t->string('company')->nullable();
            $t->unsignedSmallInteger('daily_capacity')->default(8);
            $t->timestamp('disabled_at')->nullable();
        });
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
        });
        Schema::create('materials', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('unit', 30);
            $t->unsignedInteger('stock');
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('number')->unique();
            foreach (['client', 'sales', 'designer', 'craftsman'] as $role) {
                $t->foreignId($role.'_id')->constrained('users');
            }
            $t->foreignId('category_id')->constrained();
            $t->string('title');
            $t->text('specifications');
            $t->date('production_date');
            $t->date('due_date');
            $t->unsignedSmallInteger('hours');
            $t->string('stage')->default('Design Review')->index();
            $t->unsignedBigInteger('price');
            $t->timestamps();
            $t->index(['craftsman_id', 'production_date']);
        });
        Schema::create('order_material', function (Blueprint $t) {
            $t->foreignId('order_id')->constrained();
            $t->foreignId('material_id')->constrained();
            $t->unsignedInteger('quantity');
            $t->primary(['order_id', 'material_id']);
        });
        Schema::create('revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained();
            $t->foreignId('author_id')->constrained('users');
            $t->string('path');
            $t->string('filename');
            $t->text('notes');
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
        });
        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->unique()->constrained();
            $t->unsignedBigInteger('total');
            $t->date('due_date');
            $t->timestamps();
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained();
            $t->unsignedBigInteger('amount');
            $t->string('reference')->unique();
            $t->string('method');
            $t->date('paid_on')->index();
            $t->timestamps();
        });
        Schema::create('operations_lock', function (Blueprint $t) {
            $t->unsignedInteger('id')->primary();
            $t->unsignedInteger('version')->default(0);
        });
        DB::table('operations_lock')->insert(['id' => 1]);
    }

    public function down(): void
    {
        foreach (['operations_lock', 'payments', 'invoices', 'revisions', 'order_material', 'orders', 'materials', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'phone', 'company', 'daily_capacity', 'disabled_at']));
    }
};
