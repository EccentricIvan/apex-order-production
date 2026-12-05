<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /** Every role the application recognises. */
    public const ROLES = ['admin', 'sales', 'designer', 'craftsman', 'accountant', 'client'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'company',
        'daily_capacity',
        'disabled_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'daily_capacity' => 'integer',
            'disabled_at' => 'datetime',
        ];
    }

    public function clientOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'client_id');
    }

    public function salesOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'sales_id');
    }

    public function designedOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'designer_id');
    }

    public function assignedOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'craftsman_id');
    }

    public function productionAssignments(): HasMany
    {
        return $this->hasMany(ProductionAssignment::class, 'craftsman_id');
    }

    public function authoredRevisions(): HasMany
    {
        return $this->hasMany(Revision::class, 'author_id');
    }
}
