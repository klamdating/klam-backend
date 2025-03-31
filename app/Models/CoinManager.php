<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use Eloquent;

class CoinManager extends Eloquent
{
    use HasFactory;
    protected $table = 'coins';
}
