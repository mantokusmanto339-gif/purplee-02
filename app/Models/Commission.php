<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Commission extends Model
{
    protected $fillable = [
        'order_id',
        'recipient_role',
        'amount',
        'calculation_type',
    ];
}

