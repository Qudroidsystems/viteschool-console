<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** The one website connected to this console. */
class Website extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['secret'];

    protected $casts = ['secret' => 'encrypted'];

    public static function current(): ?self
    {
        return self::query()->first();
    }
}
