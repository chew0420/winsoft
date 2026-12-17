<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class tbl_refund extends Model
{
    protected $table = 'tbl_refund';

    protected $primaryKey = 'refund_id';

    protected $fillable = [
        'payment_id',
        'requested_by',
        'reviewed_by',
        'completed_by',
        'refund_number',
        'amount',
        'reason',
        'admin_note',
        'status',
        'refund_method',
        'refund_reference',
        'refund_receipt',
        'reviewed_at',
        'completed_at'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'reviewed_at' => 'datetime',
        'completed_at' => 'datetime'
    ];

    public function payment()
    {
        return $this->belongsTo(
            tbl_payment::class,
            'payment_id',
            'payment_id'
        );
    }

    public function requester()
    {
        return $this->belongsTo(
            tbl_user::class,
            'requested_by',
            'user_id'
        );
    }

    public function reviewer()
    {
        return $this->belongsTo(
            tbl_user::class,
            'reviewed_by',
            'user_id'
        );
    }

    public function completedBy()
    {
        return $this->belongsTo(
            tbl_user::class,
            'completed_by',
            'user_id'
        );
    }
}
