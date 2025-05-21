<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class UserViewed
 *
 * Represents records of users who have viewed something.
 */
final class UserViewed extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_viewed';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id';

}
