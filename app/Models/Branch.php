<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'address',
        'phone',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function cashMovements(): HasMany
    {
        return $this->hasMany(CashMovement::class);
    }

    public function activeCashBalance(): float
    {
        return CashMovement::drawerBalance($this->id);
    }

    public function activeNonCashBalance(): float
    {
        return CashMovement::nonCashBalance($this->id);
    }

    public function getCleanNameAttribute(): string
    {
        return preg_replace('/^Gemini\s+Art\s*[-–•:]\s*/i', '', $this->name ?? '') ?: ($this->name ?? 'Pusat');
    }
}
