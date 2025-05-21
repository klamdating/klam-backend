<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class EmailType
 *
 * Represents the email_types table.
 */
class EmailType extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'email_types';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        // Add fillable columns, e.g. 'name', 'description'
    ];

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    // public $timestamps = false; // Uncomment if timestamps not used
}
