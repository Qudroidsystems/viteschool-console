<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\School;
use App\Services\Growth;

class HomeController extends Controller
{
    public function index()
    {
        $schools = School::with('features')->orderBy('name')->get();
        $counted = $schools->filter(fn ($s) => $s->stat('students'));

        return view('home', [
            'schools' => $schools,
            'totals' => [
                'online' => $schools->where('state', 'online')->count(),
                'active' => $counted->sum(fn ($s) => $s->stat('students.active')),
                'male' => $counted->sum(fn ($s) => $s->stat('students.gender.male')),
                'female' => $counted->sum(fn ($s) => $s->stat('students.gender.female')),
                'unknown' => $counted->sum(fn ($s) => $s->stat('students.gender.unknown')),
                'staff' => $counted->sum(fn ($s) => $s->stat('staff.active')),
                'users' => $counted->sum(fn ($s) => $s->stat('usage.users_7d')),
            ],
            'concerns' => $schools->mapWithKeys(fn ($s) => [$s->id => $s->concerns()])->filter(),
            'growth' => Growth::compare($counted),
            'events' => Event::seen()->with('school', 'user')->latest('id')->limit(6)->get(),
        ]);
    }

    public function history()
    {
        return view('history', [
            'events' => Event::seen()->with('school', 'user')->latest('id')
                ->when(request('school'), fn ($q, $id) => $q->where('school_id', (int) $id))
                ->when(in_array(request('kind'), ['feature', 'connection', 'people', 'billing', 'access', 'website'], true), fn ($q) => $q->where('kind', request('kind')))
                ->paginate(50)->withQueryString(),
            'schools' => School::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
