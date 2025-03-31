<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use Eloquent;

class GiftManager extends Eloquent
{
    use HasFactory;
    protected $table = 'gift_managers';
}
