<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class tbl_user extends Model
{
    //
    protected $table = 'tbl_user';
    protected $primaryKey = 'user_id';

    protected $hidden = [
        'password',
    ];
}