<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class tbl_contact_message extends Model
{
    protected $table = 'tbl_contact_message';
    protected $primaryKey = 'message_id';

    protected $casts = [
        'read_at' => 'datetime',
        'resolved_at' => 'datetime'
    ];

    public function customer(){
        return $this->belongsTo(tbl_user::class, 'customer_id', 'user_id');
    }

    public function handler(){
        return $this->belongsTo(tbl_user::class, 'handled_by', 'user_id');
    }

    public function getStatusLabelAttribute(){
        return ucfirst($this->status);
    }

    public function getPhoneLinkAttribute(){
        if(!$this->phone) return null;

        $phone = preg_replace('/[^0-9+]/', '', $this->phone);

        if(str_starts_with($phone, '0')) {
            $phone = '+60'.substr($phone, 1);
        }

        return 'tel:'.$phone;
    }
}