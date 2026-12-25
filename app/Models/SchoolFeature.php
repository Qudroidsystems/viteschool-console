<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolFeature extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['wanted' => 'boolean', 'actual' => 'boolean'];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    /** Switched here, but the portal has not taken it yet. */
    public function waiting(): bool
    {
        return $this->wanted !== $this->actual;
    }
}
