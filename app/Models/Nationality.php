<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Nationality
 *
 * Represents a nationality record in the nationalities table.
 */
class Nationality extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'nationalities';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        // Add columns like 'name', 'code', etc. here
    ];

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    // public $timestamps = false; // Uncomment if your table does not have created_at/updated_at
}
