<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Models\SchoolFeature;
use App\Services\SchoolSync;
use Illuminate\Http\Request;

/** Every feature against every school, and the switching itself. */
class FeatureController extends Controller
{
    public function index()
    {
        $schools = School::orderBy('name')->get();
        $all = SchoolFeature::orderBy('position')->get();

        return view('features', [
            'schools' => $schools,
            'cells' => $all->groupBy('key')->map->keyBy('school_id'),
            'groups' => $all->unique('key')->groupBy('group'),
        ]);
    }

    /** { key, on, schools: [ids], note } from the switches on both pages. */
    public function switch(Request $request, SchoolSync $sync)
    {
        $data = $request->validate([
            'key' => 'required|string|max:60', 'on' => 'required|boolean', 'note' => 'nullable|string|max:200',
            'schools' => 'required|array|min:1|max:200', 'schools.*' => 'integer',
        ]);

        $out = [];
        foreach (School::whereIn('id', $data['schools'])->orderBy('name')->get() as $school) {
            $done = $school->managed
                ? $sync->switch($school, [$data['key'] => $data['on']], $data['note'] ?? null)
                : ['sent' => false, 'problem' => 'The portal took back control of its switches.'];
            $feature = $school->features()->where('key', $data['key'])->first();
            $out[] = ['id' => $school->id, 'name' => $school->name, 'on' => (bool) $feature?->wanted, 'waiting' => (bool) $feature?->waiting(), 'problem' => $done['problem']];
        }
        abort_unless($out, 404);

        return response()->json(['schools' => $out]);
    }
}
