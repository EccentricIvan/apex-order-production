<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Material extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'unit', 'stock'];

    protected function casts(): array
    {
        return ['stock' => 'integer'];
    }

    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'order_material')
            ->withPivot('quantity');
    }
}
