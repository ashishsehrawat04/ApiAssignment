<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Auditlog extends Model
{
    protected $table = 'auditlogs';

    protected $fillable = [
        'order_id',
        'action',
        'description',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
