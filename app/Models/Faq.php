<?php

namespace App\Models; 
use Eloquent;

class Faq extends Eloquent
{


	protected $table = 'faqs';
    protected $fillable = [
        'question',
        'answer',
        'status',
        'category'
    ];

    protected $casts = [
        'status' => 'boolean',
    ];
}
