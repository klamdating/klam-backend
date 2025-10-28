<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use Eloquent;

class Coach extends Model
{
    use HasFactory;
    protected $table = 'coaches';
protected $guarded = [];
    public function user()
    {
        return  $this->belongsTo('App\Models\User', 'user_id')->select('id', 'full_name');
    }

  
}
