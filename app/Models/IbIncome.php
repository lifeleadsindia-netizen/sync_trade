<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IbIncome extends Model
{
    protected $table = 'ib_incomes';

    protected $fillable = [
        'staking_id',
        'memberid',
        'level',
        'level_id',
        'name',
        'package',
        'ib_pool',
        'rate',
        'amount',
        'status',
    ];

    protected $attributes = [
        'status' => 'Paid',
    ];

    protected $casts = [
        'staking_id' => 'integer',
        'level' => 'integer',
        'package' => 'float',
        'ib_pool' => 'float',
        'rate' => 'float',
        'amount' => 'float',
    ];
}
