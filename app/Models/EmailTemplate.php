<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class EmailTemplate
 * 
 * Represents an email template record in the email_templates table.
 */
class EmailTemplate extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'email_templates';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        // e.g. 'subject', 'body', 'slug', 'created_by', etc.
    ];

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    // public $timestamps = false; // Uncomment if no created_at, updated_at columns
}
