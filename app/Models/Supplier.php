<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'company_name',
        'phone',
        'email',
        'address',
        'balance',
        'notes',
    ];

    protected $casts = [
        'balance' => 'float',
    ];

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }
}
