<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailType extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'email_types';
	
	 /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id';
}
