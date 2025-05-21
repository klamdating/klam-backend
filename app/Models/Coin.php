<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Coin
 * 
 * Represents a coin entity stored in the 'coins' table.
 */
class Coin extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'coins';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        // add your fillable columns here, e.g. 'name', 'symbol', 'value'
    ];

    // Optionally specify primary key if different than 'id'
    // protected $primaryKey = 'coin_id';

    // Optionally disable timestamps if you don't have created_at and updated_at columns
    // public $timestamps = false;
}
