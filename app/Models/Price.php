<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** What a school pays per student, from one term until a later price takes over. */
class Price extends Model
{
    public const CHARGE_ON = ['active' => 'Active students', 'enrolled' => 'Everyone enrolled that term'];

    protected $guarded = ['id'];

    protected $casts = ['amount' => 'integer', 'term_no' => 'integer'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
