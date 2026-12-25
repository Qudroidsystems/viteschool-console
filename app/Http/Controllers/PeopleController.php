<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class PeopleController extends Controller
{
    public function index()
    {
        return view('people.index', ['people' => User::orderBy('name')->get()]);
    }

    public function create()
    {
        return view('people.form', ['person' => new User(['role' => 'viewer', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $person = User::create($this->read($request, new User));
        Event::note('people', $person->name.' was given access ('.$person->role.').');

        return redirect()->route('people')->with('ok', $person->name.' can now sign in. Give them the password you chose.');
    }

    public function edit(User $person)
    {
        return view('people.form', compact('person'));
    }

    public function update(Request $request, User $person)
    {
        $data = $this->read($request, $person);
        $lastOwner = $person->isOwner() && $person->is_active && User::where('role', 'owner')->where('is_active', true)->count() === 1;
        if ($lastOwner && ($data['role'] !== 'owner' || ! $data['is_active'])) {
            throw ValidationException::withMessages(['role' => 'This is the only owner. Make someone else an owner first.']);
        }
        $person->update($data);
        if ($person->wasChanged(['role', 'is_active', 'password'])) {
            // Ends "keep me signed in" on their devices.
            $person->forceFill(['remember_token' => null])->save();
        }
        Event::note('people', $person->name.' was changed ('.$person->role.($person->is_active ? '' : ', no access').').');

        return redirect()->route('people')->with('ok', 'Saved.');
    }

    private function read(Request $request, User $person): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($person->id)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => [$person->exists ? 'nullable' : 'required', Password::min(10)],
        ]);
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        $data['email'] = strtolower($data['email']);

        return $data + ['is_active' => $request->boolean('is_active')];
    }
}
