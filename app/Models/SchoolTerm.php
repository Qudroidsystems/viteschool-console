<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One term at one school: how many students it had, and anything agreed about its bill. */
class SchoolTerm extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'term_no' => 'integer', 'enrolled' => 'integer', 'active' => 'integer', 'students_set' => 'integer',
        'adjustment' => 'integer', 'statuses' => 'array', 'counted_at' => 'datetime',
        'paid_at' => 'datetime', 'paid_charge' => 'integer',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function confirmer()
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function label(): string
    {
        return $this->session.', '.$this->name;
    }
}
