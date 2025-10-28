<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CoachSubscription extends Model
{
    protected $table = 'coach_subscriptions';

    protected $fillable = [
        'coach_id',
        'user_id',
        'amount',
        'admin_fee',
        'payment_status',
        'stripe_charge_id',
        'plan_expire_date',
    ];

    public function coach() {
        return $this->belongsTo(\App\Models\User::class, 'coach_id');
    }
    public function user() {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }
}
