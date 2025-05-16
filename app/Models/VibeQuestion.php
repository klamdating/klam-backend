<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VibeQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'question_text',
    ];

    public function answers()
    {
        return $this->hasMany(VibeAnswer::class, 'vibe_question_id');
    }
}
