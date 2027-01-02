<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\School;
use App\Services\Growth;
use App\Services\PortalClient;
use App\Services\PortalException;
use App\Services\SchoolSync;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SchoolController extends Controller
{
    public function __construct(private SchoolSync $sync) {}

    public function show(School $school)
    {
        return view('school.numbers', ['school' => $school, 'growth' => Growth::one($school), 'snapshots' => $school->snapshots()->where('day', '>=', now()->subDays(180))->get()]);
    }

    public function features(School $school)
    {
        return view('school.features', ['school' => $school, 'groups' => $school->features->groupBy('group')]);
    }

    public function health(School $school)
    {
        return view('school.health', ['school' => $school, 'concerns' => $school->concerns()]);
    }

    public function history(School $school)
    {
        return view('school.history', ['school' => $school, 'events' => $school->events()->seen()->with('user')->paginate(50)]);
    }

    public function create()
    {
        return view('school.create');
    }

    public function store(Request $request)
    {
        [$url, $key] = $this->code($request);
        if ($have = $this->at($url)->first()) {
            throw ValidationException::withMessages(['code' => $have->name.' is already on the console with this address. To give it a new code, open its settings.']);
        }
        $school = $this->try(fn () => $this->sync->connect($url, $key));

        return redirect()->route('school', $school)->with('ok', $school->name.' is connected.');
    }

    public function settings(School $school)
    {
        return view('school.settings', ['school' => $school]);
    }

    public function update(Request $request, School $school)
    {
        $school->update($request->validate(['name' => 'required|string|max:150']));

        return back()->with('ok', 'Saved.');
    }

    /** What the public website shows. A field left empty, or the same as the portal's, follows the portal. */
    public function website(Request $request, School $school)
    {
        $data = $request->validate([
            'listed' => 'required|boolean', 'motto' => 'nullable|string|max:255', 'town' => 'nullable|string|max:100', 'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:80', 'email' => 'nullable|email|max:255', 'website' => 'nullable|url:http,https|max:255',
        ]);
        $was = $school->listed;
        $portal = $school->portalDetails();
        $school->update(['listed' => (bool) $data['listed'], 'public_id' => $school->public_id ?? strtolower(Str::random(16)),
            'site' => array_filter(array_intersect_key($data, array_flip(School::SITE)), fn ($v, $k) => filled($v) && $v !== $portal[$k], ARRAY_FILTER_USE_BOTH) ?: null]);
        if ($was !== $school->listed) {
            Event::note('connection', $school->listed ? 'Shown on the public website.' : 'Taken off the public website.', $school);
        }

        return back()->with('ok', $school->listed ? 'Saved. The website shows it the next time it updates its list.' : 'Saved. The website drops this school the next time it updates its list.');
    }

    public function reconnect(Request $request, School $school)
    {
        if ($request->filled('code')) {
            [$url, $key] = $this->code($request);
            if ($have = $this->at($url)->whereKeyNot($school->id)->first()) {
                throw ValidationException::withMessages(['code' => 'That code belongs to '.$have->name.'.']);
            }
        } else {
            [$url, $key] = [$school->url, $school->secret];
        }
        $this->try(fn () => $this->sync->connect($url, $key, $school));

        return redirect()->route('school', $school)->with('ok', $school->name.' is connected.');
    }

    /** "Check now", and the quiet refresh a page asks for when its numbers are old. */
    public function check(Request $request, School $school)
    {
        if ($request->expectsJson() && ! $school->stale()) {
            return response()->json(['checked' => false]);
        }
        $request->session()->save(); // a slow portal must not hold up the person's other clicks
        $ok = $this->sync->check($school);

        return $request->expectsJson() ? response()->json(['checked' => true, 'ok' => $ok])
            : ($ok ? back()->with('ok', 'The numbers are up to date.') : back()); // the page itself says what is wrong
    }

    /** Closes the portal to everyone at the school, or opens it again. */
    public function access(Request $request, School $school)
    {
        $data = $request->validate(['open' => 'required|boolean', 'message' => 'nullable|string|max:300', 'reason' => 'nullable|string|max:200']);
        $open = (bool) $data['open'];
        if (! $open && (! $school->managed || $school->closed_actual === null)) {
            throw ValidationException::withMessages(['access' => $school->managed
                ? 'This portal cannot be closed yet. Upload the latest portal update to it, then press Check now.'
                : 'The portal took back control, so it cannot be closed from here. Connect it again first.']);
        }
        $problem = $this->sync->access($school, $open, $data['message'] ?? null, $data['reason'] ?? null);

        return back()->with($problem ? 'bad' : 'ok', $problem
            ? $problem.' The console will keep trying. Until then the portal stays '.($open ? 'closed' : 'open').'.'
            : ($open ? 'The portal is open again.' : 'The portal is closed. Nobody at the school can use it until you open it.'));
    }

    public function destroy(School $school)
    {
        if ($school->closed_wanted) {
            return back()->with('bad', 'This portal is closed. Open it again under Portal health before you remove the school, or it stays closed.');
        }
        $name = $school->name;
        $told = $this->sync->remove($school);

        return redirect()->route('home')->with('ok', $name.' is removed. Its payments stay in the payment history. '.($told
            ? 'Its switches stay as they are and can now be changed on the portal.'
            : 'The portal did not answer, so it still thinks the console is in charge. On the portal run: php artisan console:key --release'));
    }

    /** Schools at this address, whether it is written with http or https. */
    private function at(string $url)
    {
        $rest = preg_replace('#^https?://#i', '', $url);

        return School::whereIn('url', ['http://'.$rest, 'https://'.$rest]);
    }

    private function code(Request $request): array
    {
        $request->validate(['code' => 'required|string|max:2000'], ['code.required' => 'Paste the connection code from the portal.']);
        $read = PortalClient::readCode($request->input('code'));
        if (! $read) {
            throw ValidationException::withMessages(['code' => 'That is not a full connection code. It starts with VSC1. Copy it again from the portal, Module Access.']);
        }

        return [$read['url'], $read['key']];
    }

    private function try(callable $connect): School
    {
        try {
            return $connect();
        } catch (PortalException $e) {
            throw ValidationException::withMessages(['code' => $e->getMessage()]);
        }
    }
}
