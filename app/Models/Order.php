<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = ['id', 'hold_id', 'status', 'transaction_id'];

    protected $keyType = 'string';
    public $incrementing = false;
}
