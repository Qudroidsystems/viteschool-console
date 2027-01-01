<?php

namespace App\Http\Controllers;

use App\Models\School;
use Illuminate\Support\Str;

/** The schools on the console, for the public website. Anyone can read this. */
class PublicSchoolController extends Controller
{
    public function __invoke()
    {
        // A school gets its public id the first time it is asked for. The check on null keeps two askers from giving it two.
        foreach (School::where('listed', true)->whereNull('public_id')->pluck('id') as $id) {
            School::whereKey($id)->whereNull('public_id')->toBase()->update(['public_id' => strtolower(Str::random(16))]);
        }
        $schools = School::where('listed', true)->orderBy('name')->orderBy('id')->get()->map(fn (School $s) => ['id' => $s->public_id] + $s->details()
            + ['updated_at' => ($s->details_at ?? $s->created_at)?->toIso8601String()]);

        return response()->json(['ok' => true, 'updated_at' => now()->toIso8601String(), 'schools' => $schools], 200, ['Cache-Control' => 'public, max-age=300'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
