<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/** The history: who switched what, and when schools dropped off or came back. */
class Event extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['created_at' => 'datetime'];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Viewers do not see money or the website, so not their history either. */
    public function scopeSeen($query)
    {
        return Auth::user()?->canSeeMoney() ? $query : $query->whereNotIn('kind', ['billing', 'website']);
    }

    public static function note(string $kind, string $text, ?School $school = null, ?string $note = null): void
    {
        self::create(['kind' => $kind, 'text' => mb_strimwidth($text, 0, 250, '…'), 'note' => $note ? mb_strimwidth($note, 0, 250, '…') : null, 'school_id' => $school?->id, 'user_id' => Auth::id()]);
    }
}
