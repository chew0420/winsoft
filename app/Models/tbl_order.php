<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class tbl_order extends Model
{
    protected $table = 'tbl_order';

    protected $primaryKey = 'order_id';

    protected $casts = [
        'total_price' => 'decimal:2',
        'order_date' => 'datetime',
        'stock_reserved_at' => 'datetime',
        'stock_released_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(
            tbl_user::class,
            'user_id',
            'user_id'
        );
    }

    public function payments()
    {
        return $this->hasMany(
            tbl_payment::class,
            'order_id',
            'order_id'
        );
    }

    public function latestPayment()
    {
        return $this->hasOne(
            tbl_payment::class,
            'order_id',
            'order_id'
        )->latestOfMany('payment_id');
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function refunds()
    {
        return $this->hasManyThrough(
            tbl_refund::class,
            tbl_payment::class,
            'order_id',
            'payment_id',
            'order_id',
            'payment_id'
        );
    }
}