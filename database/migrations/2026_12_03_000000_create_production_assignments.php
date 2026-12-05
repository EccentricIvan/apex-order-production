<?php

return new class extends \Illuminate\Database\Migrations\Migration
{
    public function up(): void
    {
        \Illuminate\Support\Facades\Schema::create('production_assignments', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('craftsman_id')->constrained('users');
            $table->date('production_date');
            $table->unsignedSmallInteger('hours');
            $table->unique(['order_id', 'craftsman_id', 'production_date']);
            $table->index(['craftsman_id', 'production_date']);
        });
        \Illuminate\Support\Facades\DB::table('production_assignments')->insertUsing(
            ['order_id', 'craftsman_id', 'production_date', 'hours'],
            \Illuminate\Support\Facades\DB::table('orders')->select('id', 'craftsman_id', 'production_date', 'hours')
        );
    }

    public function down(): void
    {
        \Illuminate\Support\Facades\Schema::dropIfExists('production_assignments');
    }
};
