<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VibeAnswer extends Model
{
    use HasFactory;

     protected $fillable = [
        'vibe_question_id',
        'answer_text',
    ];

    public function question()
    {
        return $this->belongsTo(VibeQuestion::class, 'vibe_question_id');
    }
}
