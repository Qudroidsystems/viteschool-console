<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Snapshot extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['day' => 'date:Y-m-d'];
}
