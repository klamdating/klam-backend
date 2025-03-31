<?php

/**
 * Created by Reliese Model.
 * Date: Wed, 04 Dec 2019 12:56:29 +0000.
 */

namespace App\Models;
use Illuminate\Database\Eloquent\Model;
/**
 * Class UsersMedia
 * 
 * @property int $id
 * @property int $user_id
 * @property int $media_type
 * @property string $file
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * 
 * @property \App\User $user
 *
 * @package App
 */
class Group extends Model
{

	protected $table = 'groups';
    protected $primaryKey = 'id';



}