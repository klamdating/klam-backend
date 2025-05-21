<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use Eloquent;

class UserNotification extends Eloquent
{
    use HasFactory;
    protected $table = 'user_notifications';

    public function user()
    {
        return  $this->belongsTo('App\Models\User', 'user_id')->select('id', 'full_name');
    }

}
