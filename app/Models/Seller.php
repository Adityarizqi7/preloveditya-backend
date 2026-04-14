<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Seller extends Model
{
    protected $table = 'seller';
    protected $guarded = [];

    use SoftDeletes;
}
