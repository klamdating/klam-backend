<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class ConnectCountry
 *
 * Represents the connect_countrys table.
 */
class ConnectCountry extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'connect_countrys';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        // Add your fillable fields here, e.g. 'name', 'code', etc.
    ];

    // If your primary key is not 'id', you can specify it here
    // protected $primaryKey = 'your_primary_key';

    // If you don't use timestamps in your table
    // public $timestamps = false;
}
