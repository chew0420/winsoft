<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class tbl_payment extends Model
{
    protected $table = 'tbl_payment';

    protected $primaryKey = 'payment_id';

    protected $fillable = [
        'order_id',
        'amount',
        'payment_date',
        'payment_method',
        'gateway',
        'transaction_id',
        'gateway_bill_id',
        'payment_url',
        'status',
        'paid_at',
        'expires_at',
        'verified_at',
        'gateway_status',
        'failure_reason',
        'gateway_environment',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'datetime',
        'paid_at' => 'datetime',
        'expires_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(
            tbl_order::class,
            'order_id',
            'order_id'
        );
    }

    public function refunds()
    {
        return $this->hasMany(
            tbl_refund::class,
            'payment_id',
            'payment_id'
        );
    }
}