<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserViewed extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_viewed';
	
	 /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    //protected $fillable = ['phone_number','otp'];
}
