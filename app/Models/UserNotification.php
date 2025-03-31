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

    // public function receive_user()
    // {
    //     return  $this->belongsTo('App\Models\User', 'receiver_id')->select('id', 'full_name');
    // }

    // public function gift()
    // {
    //     return  $this->belongsTo('App\Models\GiftManager', 'gift_id')->select('gift_image');
    // }

}
