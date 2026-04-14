<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Buyer extends Model
{
    protected $table = 'buyers';
    protected $guarded = [];

    use SoftDeletes;
}
