<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Group
 *
 * @property int $id
 * @property string $name
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 *
 * @package App\Models
 */
class Group extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'groups';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', // Add columns as per your groups table
    ];

    // By default, primary key is 'id', so no need to specify it

    // If your table does not use timestamps:
    // public $timestamps = false;

    // Example relation if groups belong to users or vice versa
    // public function users()
    // {
    //     return $this->hasMany(User::class);
    // }
}
