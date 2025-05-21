<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class UserPhotos
 *
 * Represents photos uploaded by users.
 */
final class UserPhotos extends Model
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
}
