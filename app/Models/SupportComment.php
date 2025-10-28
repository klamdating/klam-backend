<?php 
namespace App\Models; 
use Eloquent;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


/**
 * Cms Model
 */
class SupportComment extends Eloquent   {
	
	/**
	 * The database table used by the model.
	 *
	 * @var string
	 */
	 
	protected $table = 'support_comments';
	
	public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

	public function support()
{
    return $this->belongsTo(Support::class, 'support_id');
}

	
}
