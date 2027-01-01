<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    public const METHODS = ['transfer' => 'Bank transfer', 'card' => 'Card or online', 'cash' => 'Cash', 'cheque' => 'Cheque', 'other' => 'Other'];

    protected $guarded = ['id'];

    protected $casts = ['amount' => 'integer', 'paid_on' => 'date:Y-m-d', 'cancelled_at' => 'datetime'];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function term()
    {
        return $this->belongsTo(SchoolTerm::class, 'school_term_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function canceller()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function scopeGood($query)
    {
        return $query->whereNull('cancelled_at');
    }

    public function receipt(): string
    {
        return 'VSR-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }
}
