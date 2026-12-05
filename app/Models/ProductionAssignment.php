<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionAssignment extends Model
{
    public $timestamps = false;

    protected $fillable = ['order_id', 'craftsman_id', 'production_date', 'hours'];

    protected function casts(): array
    {
        return ['production_date' => 'date', 'hours' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function craftsman(): BelongsTo
    {
        return $this->belongsTo(User::class, 'craftsman_id');
    }
}
