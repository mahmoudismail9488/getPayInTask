<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Hold extends Model
{
    protected $fillable = ['id', 'product_id', 'qty', 'expires_at', 'token'];

    protected $keyType = 'string';
    public $incrementing = false;
}
