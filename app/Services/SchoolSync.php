<?php

namespace App\Services;

use App\Models\Event;
use App\Models\School;
use App\Models\SchoolFeature;
use App\Models\Snapshot;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/** Keeps the console and the portals in step. */
class SchoolSync
{
    /** Connects a new school, or an existing one with a new code. */
    public function connect(string $url, string $key, ?School $school = null): School
    {
        $hello = ['console' => config('app.name'), 'url' => rtrim(url('/'), '/')];
        $answer = null;
        if ($https = PortalClient::secure($url)) {
            try {
                $answer = (new PortalClient($https, $key, 10))->post('connect', $hello);
                $url = $https;
            } catch (PortalException) {
                // No working https there: use the address as it was given
            }
        }
        $answer ??= (new PortalClient($url, $key))->post('connect', $hello);
        $new = ! $school;
        $school ??= new School;
        $school->fill([
            'url' => $url, 'secret' => $key, 'key_id' => PortalClient::keyId($key),
            'name' => $school->name ?: mb_strimwidth($answer['statistics']['school']['name'] ?? parse_url($url, PHP_URL_HOST), 0, 150, '…'),
        ])->save();
        Event::note('connection', $new ? 'School added to the console.' : 'School connected again.', $school);
        $this->take($school, $answer);

        return $school;
    }

    /** Asks the portal for everything, then sends any switch it has not taken yet. */
    public function check(School $school): bool
    {
        try {
            $answer = $this->overHttps($school) ?? $this->client($school)->get('overview');
        } catch (PortalException $e) {
            $this->failed($school, $e);

            return false;
        }
        $this->take($school, $answer);

        return true;
    }

    /** A portal added with http moves to https as soon as it answers there with the same key. */
    private function overHttps(School $school): ?array
    {
        $https = PortalClient::secure($school->url);
        if (! $https || School::where('url', $https)->exists()) {
            return null;
        }
        try {
            $answer = (new PortalClient($https, $school->secret, 10))->get('overview');
        } catch (PortalException) {
            return null;
        }
        $school->update(['url' => $https]);
        Event::note('connection', 'The console now uses the secure https address of this portal.', $school);

        return $answer;
    }

    /**
     * Switches features of one school: [key => bool]. Saved here first, so a
     * portal that is down gets it at the next check.
     *
     * @return array{changed: list<string>, sent: bool, problem: ?string}
     */
    public function switch(School $school, array $set, ?string $note = null): array
    {
        $changed = [];
        foreach ($school->features()->whereIn('key', array_keys($set))->get() as $f) {
            if ($f->wanted !== (bool) $set[$f->key]) {
                $f->update(['wanted' => (bool) $set[$f->key]]);
                $changed[] = $f->key;
                Event::note('feature', $f->label.' switched '.($f->wanted ? 'on' : 'off').'.', $school, $note);
            }
        }
        if (! $changed) {
            return ['changed' => [], 'sent' => true, 'problem' => null];
        }
        $problem = $this->push($school);

        return ['changed' => $changed, 'sent' => $problem === null, 'problem' => $problem];
    }

    /** Sends every switch the portal has not taken. Returns what went wrong, or null. */
    public function push(School $school): ?string
    {
        if (! $school->managed) {
            return 'The portal took back control of its switches.';
        }
        $waiting = $school->features()->get()->filter->waiting();
        if ($waiting->isEmpty()) {
            return null;
        }
        try {
            $answer = $this->client($school)->post('features', [
                'features' => $waiting->mapWithKeys(fn ($f) => [$f->key => $f->wanted])->all(),
                'by' => Auth::user()?->name,
            ]);
        } catch (PortalException $e) {
            Log::warning('Switches not delivered', ['school' => $school->id, 'problem' => $e->getMessage()]);

            return $e->getMessage();
        }
        $this->takeFeatures($school, $answer['features'] ?? []);

        return $school->features()->get()->contains->waiting() ? 'The portal did not accept every switch.' : null;
    }

    /**
     * Closes the whole portal, or opens it again. Saved here first, so a portal
     * that is down gets it at the next check. Returns what went wrong, or null.
     */
    public function access(School $school, bool $open, ?string $message = null, ?string $reason = null): ?string
    {
        $school->update(['closed_wanted' => ! $open, 'closed_message' => $open ? null : $message, 'closed_at' => $open ? null : ($school->closed_at ?? now())]);
        Event::note('access', $open ? 'Portal opened again.' : 'Portal closed.', $school, $reason);

        return $this->pushAccess($school);
    }

    private function pushAccess(School $school): ?string
    {
        try {
            $answer = $this->client($school)->post('access', ['open' => ! $school->closed_wanted, 'message' => $school->closed_message, 'by' => Auth::user()?->name]);
        } catch (PortalException $e) {
            Log::warning('Access not delivered', ['school' => $school->id, 'problem' => $e->getMessage()]);

            return $e->getMessage();
        }
        $school->update(['closed_actual' => ! ($answer['access']['open'] ?? true)]);

        return $school->closingWaits() ? 'The portal did not accept it.' : null;
    }

    /** Lets go of a portal and forgets it. */
    public function remove(School $school): bool
    {
        try {
            $this->client($school)->post('disconnect');
            $told = true;
        } catch (PortalException) {
            $told = false;
        }
        $name = $school->name;
        $school->delete();
        Event::note('connection', $name.' removed from the console.');

        return $told;
    }

    private function client(School $school): PortalClient
    {
        return new PortalClient($school->url, $school->secret);
    }

    private function take(School $school, array $answer): void
    {
        $was = $school->state;
        $school->fill([
            'state' => 'online', 'problem' => null, 'checked_at' => now(), 'online_at' => now(),
            'managed' => (bool) ($answer['portal']['managed'] ?? false),
            'portal_type' => $answer['portal']['type'] ?? null,
            'data' => ['statistics' => $answer['statistics'] ?? [], 'health' => $answer['health'] ?? []],
        ])->save();
        if (in_array($was, ['offline', 'problem'], true)) {
            Event::note('connection', 'The portal is back.', $school);
        }

        $this->takeFeatures($school, $answer['features'] ?? []);
        // Someone may have restored an old portal database, or a change was made while it was down.
        if ($school->managed) {
            $this->push($school);
        }
        $access = $answer['portal']['access'] ?? null; // missing on portals without the access update
        $school->update(['closed_actual' => $access === null ? null : ! ($access['open'] ?? true)]
            + ($school->managed ? [] : ['closed_wanted' => false, 'closed_message' => null, 'closed_at' => null])); // a portal that took back control is open
        if ($school->closingWaits() || ($school->closed_actual && ($access['message'] ?? null) !== $school->closed_message)) {
            $this->pushAccess($school);
        }
        $school->unsetRelation('features');

        if ($school->stat('students')) {
            Snapshot::updateOrCreate(['school_id' => $school->id, 'day' => now()->toDateString()], [
                'active' => (int) $school->stat('students.active'),
                'male' => (int) $school->stat('students.gender.male'),
                'female' => (int) $school->stat('students.gender.female'),
                'staff' => (int) $school->stat('staff.active'),
                'users_7d' => (int) $school->stat('usage.users_7d'),
            ]);
        }
        try {
            Billing::count($school);
        } catch (\Throwable $e) {
            report($e); // billing must never stop the switches, for example before php artisan migrate has run
        }
    }

    private function takeFeatures(School $school, array $features): void
    {
        $have = $school->features()->get()->keyBy('key');
        $keys = [];
        foreach (array_values($features) as $i => $f) {
            if (! isset($f['key'], $f['on'])) {
                continue;
            }
            $keys[] = $f['key'];
            $row = $have[$f['key']] ?? new SchoolFeature(['school_id' => $school->id, 'key' => $f['key'], 'wanted' => (bool) $f['on']]);
            $row->fill([
                'actual' => (bool) $f['on'], 'position' => $i, 'label' => mb_substr($f['label'] ?? $f['key'], 0, 120),
                'group' => mb_substr($f['group'] ?? 'Other', 0, 60), 'about' => mb_substr($f['about'] ?? '', 0, 250),
            ]);
            // While the portal runs its own switches, the console only shows them.
            if (! $school->managed) {
                $row->wanted = $row->actual;
            }
            $row->save();
        }
        if ($keys) {
            $school->features()->whereNotIn('key', $keys)->delete();
        }
    }

    private function failed(School $school, PortalException $e): void
    {
        $state = $e->reached ? 'problem' : 'offline';
        if ($school->state !== $state) {
            Event::note('connection', $state === 'offline' ? 'The portal went offline.' : 'The portal has a problem.', $school, $e->getMessage());
        }
        $school->update(['state' => $state, 'problem' => mb_substr($e->getMessage(), 0, 250), 'checked_at' => now()]);
    }
}
