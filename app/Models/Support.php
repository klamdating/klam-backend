<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class Support
 *
 * Represents a support ticket or entry in the system.
 */
final class Support extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'supports';

    /**
     * Get the comments associated with the support ticket.
     *
     * @return HasMany
     */
    public function comments(): HasMany
    {
        return $this->hasMany(SupportComment::class);
    }

    /**
     * Get the user who created the support ticket.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
