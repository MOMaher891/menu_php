<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Table extends Model
{
    use HasFactory;

    protected $fillable = [
        'floor_id',
        'table_number',
        'capacity',
        'status',
        'calling_staff',
    ];

    public function floor()
    {
        return $this->belongsTo(Floor::class);
    }
}
