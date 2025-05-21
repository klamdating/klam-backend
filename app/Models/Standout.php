<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Standout
 *
 * Represents a record in the standouts table.
 */
class Standout extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'standouts';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        // Add your fillable columns here, e.g. 'title', 'description'
    ];

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    // public $timestamps = false; // Uncomment if the table doesn't have created_at/updated_at
}
