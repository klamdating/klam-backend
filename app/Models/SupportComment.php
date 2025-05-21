<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class SupportComment
 *
 * Represents a comment on a support ticket.
 */
final class SupportComment extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'support_comments';

    /**
     * Get the user who posted the comment.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
