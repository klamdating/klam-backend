<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserPhotos extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_photos';
	
	 /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    //protected $fillable = ['phone_number','otp'];
}
