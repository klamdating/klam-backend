<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UsersOtp extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'users_otp';

	 /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    protected $fillable = ['phone_number','otp','expired_at'];
}
