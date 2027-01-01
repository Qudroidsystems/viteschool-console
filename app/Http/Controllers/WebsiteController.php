<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Website;
use App\Services\SiteClient;
use App\Services\SiteException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

/**
 * Edits the public website. Nothing of it is kept here: the website says which
 * kinds of content and fields it has, and the forms are drawn from that.
 */
class WebsiteController extends Controller
{
    /** Kinds of field the console can draw. A new kind is edited on the website until it is added here. */
    public const KINDS = ['text', 'textarea', 'markdown', 'number', 'date', 'url', 'checkbox', 'select', 'checks', 'image'];

    public function index()
    {
        $site = Website::current();

        return $site ? view('website.index', ['site' => $site, 'is' => $this->describe(true)]) : view('website.connect', ['site' => null]);
    }

    public function connection()
    {
        return view('website.connect', ['site' => Website::current()]);
    }

    public function connect(Request $request)
    {
        $request->validate(['code' => 'required|string|max:2000']);
        $code = SiteClient::readCode($request->string('code'));
        if (! $code) {
            throw ValidationException::withMessages(['code' => str_starts_with(trim($request->string('code')), 'VSC1.')
                ? 'That code is from a school portal. Use it under Add school.' : 'That is not a website code. Copy the whole line that starts with VSW1.']);
        }
        try {
            $is = (new SiteClient($code['url'], $code['key']))->ask('describe');
        } catch (SiteException $e) {
            throw ValidationException::withMessages(['code' => $e->getMessage()]);
        }
        $site = Website::current() ?? new Website;
        $site->fill(['url' => $code['url'], 'secret' => $code['key'], 'name' => mb_substr((string) ($is['site']['name'] ?? '') ?: parse_url($code['url'], PHP_URL_HOST), 0, 150)])->save();
        $this->forget();
        Event::note('website', 'Website connected, '.$site->url.'.');

        return redirect()->route('website')->with('ok', 'The website is connected.');
    }

    public function disconnect()
    {
        if ($site = Website::current()) {
            $site->delete();
            $this->forget();
            Event::note('website', 'Website disconnected, '.$site->url.'.');
        }

        return redirect()->route('website')->with('ok', 'The website is disconnected. It stays as it is.');
    }

    // ── Content ──

    public function type(Request $request, string $type)
    {
        $t = $this->typeOf($type);
        $show = in_array($request->query('show'), ['live', 'hidden'], true) ? $request->query('show') : null;
        $list = $this->ask('list', array_filter(['type' => $type, 'q' => trim((string) $request->query('q')), 'show' => $show, 'page' => max(1, (int) $request->query('page', 1))]));

        return view('website.type', ['type' => $t, 'list' => $list]);
    }

    public function create(string $type)
    {
        $t = $this->typeOf($type, true);
        abort_unless($t['can_add'] ?? false, 404);
        $values = collect($t['fields'])->mapWithKeys(fn ($f) => [$f['name'] => $f['default'] ?? null])->all();

        return view('website.form', ['type' => $t, 'record' => ['id' => null, 'title' => '', 'values' => $values, 'images' => []]]);
    }

    public function edit(string $type, string $id)
    {
        return view('website.form', ['type' => $this->typeOf($type, true), 'record' => $this->ask('get', ['type' => $type, 'id' => $id])['record']]);
    }

    public function save(Request $request, string $type, ?string $id = null)
    {
        $t = $this->typeOf($type);
        abort_unless($id !== null || ($t['can_add'] ?? false), 404);
        $fields = collect($t['fields'])->keyBy('name');
        $images = $fields->where('kind', 'image');
        $request->validate(
            ['v' => 'nullable|array', 'seen' => 'nullable|string|max:60'] + $images->mapWithKeys(fn ($f) => ["img.$f[name]" => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.max(1, intdiv((int) ($f['max_bytes'] ?? 5242880), 1024))]])->all(),
            [], $images->mapWithKeys(fn ($f) => ["img.$f[name]" => mb_strtolower($f['label'])])->all()
        );
        $values = $this->values($fields->all(), $request);
        $sent = [];
        foreach ($images as $name => $f) {
            if ($file = $request->file("img.$name")) {
                $sent[$name] = ['data' => base64_encode($file->getContent())];
            }
        }
        $done = $this->ask('save', ['type' => $type, 'id' => $id, 'values' => (object) $values, 'images' => (object) $sent]
            + ['remove' => array_values(array_diff(array_intersect(array_keys((array) $request->input('remove')), $images->keys()->all()), array_keys($sent)))]
            + ($id !== null && $request->filled('seen') ? ['seen' => (string) $request->input('seen')] : []));
        $this->forget();
        $title = $fields->whereIn('kind', ['text', 'textarea'])->keys()->map(fn ($n) => $values[$n] ?? null)->first(fn ($v) => filled($v));
        $this->note($t, $title ?? $request->input('title'), $id === null ? 'added' : 'changed');

        return redirect()->route('website.edit', [$type, $done['id'] ?? $id])->with('ok', 'Saved.');
    }

    public function switch(Request $request, string $type, string $id)
    {
        $on = (bool) $request->validate(['on' => 'required|boolean'])['on'];
        $t = $this->typeOf($type);
        $title = $this->ask('get', ['type' => $type, 'id' => $id])['record']['title'] ?? '';
        $this->ask('switch', ['type' => $type, 'id' => $id, 'on' => $on]);
        $this->note($t, $title, $on ? 'shown on the website' : 'hidden from the website');

        return back()->with('ok', $on ? 'It is on the website now.' : 'It is hidden from the website now.');
    }

    public function destroy(string $type, string $id)
    {
        $t = $this->typeOf($type);
        abort_unless($t['can_delete'] ?? false, 404);
        $title = $this->ask('get', ['type' => $type, 'id' => $id])['record']['title'] ?? '';
        $this->ask('delete', ['type' => $type, 'id' => $id]);
        $this->forget();
        $this->note($t, $title, 'deleted');

        return redirect()->route('website.type', $type)->with('ok', 'Deleted.');
    }

    // ── Settings ──

    public function settings()
    {
        return view('website.settings', ['sections' => $this->describe(true)['settings'] ?? [], 'values' => $this->ask('settings')['values'] ?? []]);
    }

    public function saveSettings(Request $request)
    {
        $request->validate(['v' => 'required|array']);
        $fields = collect($this->describe()['settings'] ?? [])->flatMap(fn ($s) => $s['fields'])->where('kind', '!=', 'image')->keyBy('name');
        $this->ask('save_settings', ['values' => (object) $this->values($fields->all(), $request)]);
        $this->forget();
        Event::note('website', 'Website settings changed.');

        return back()->with('ok', 'Saved.');
    }

    // ── Enquiries. They hold people's phone numbers, so they are only passed through: never stored, logged or put in the history. ──

    public function enquiries(Request $request)
    {
        return view('website.enquiries', ['names' => $this->describe()['enquiry_statuses'] ?? [], 'list' => $this->ask('enquiries', array_filter([
            'q' => trim((string) $request->query('q')), 'status' => (string) $request->query('status'), 'page' => max(1, (int) $request->query('page', 1)),
        ]))]);
    }

    public function enquiry(string $id)
    {
        $answer = $this->ask('enquiry', ['id' => $id]);

        return view('website.enquiry', ['names' => $this->describe()['enquiry_statuses'] ?? [], 'e' => $answer['enquiry'] ?? $answer['record'] ?? [], 'id' => $id]);
    }

    public function saveEnquiry(Request $request, string $id)
    {
        $data = $request->validate(['status' => 'required|string|max:40', 'notes' => 'nullable|string|max:5000']);
        $this->ask('save_enquiry', ['id' => $id, 'status' => $data['status'], 'notes' => $data['notes'] ?? null]);
        Event::note('website', 'An enquiry was updated.');

        return back()->with('ok', 'Saved.');
    }

    public function deleteEnquiry(string $id)
    {
        $this->ask('delete_enquiry', ['id' => $id]);
        Event::note('website', 'An enquiry was deleted.');

        return redirect()->route('website.enquiries')->with('ok', 'Deleted.');
    }

    // ── Helpers ──

    private function ask(string $do, array $with = []): array
    {
        $site = Website::current() ?? throw new SiteException('No website is connected.', 'not_connected');

        return SiteClient::for($site)->ask($do, $with);
    }

    /** What the website can hold. Kept for a few minutes, and asked again for anything with choices that may be new. */
    private function describe(bool $fresh = false): array
    {
        if ($fresh) {
            $this->forget();
        }

        return Cache::remember('website.describe', 300, fn () => Arr::only($this->ask('describe'), ['site', 'types', 'settings', 'waiting', 'enquiry_statuses']));
    }

    private function forget(): void
    {
        Cache::forget('website.describe');
    }

    private function typeOf(string $key, bool $fresh = false): array
    {
        return collect($this->describe($fresh)['types'] ?? [])->firstWhere('key', $key) ?? abort(404);
    }

    /** Only fields that were on the form, each in the shape the website expects. */
    private function values(array $fields, Request $request): array
    {
        $out = [];
        foreach ($fields as $name => $f) {
            $kind = $f['kind'] ?? 'text';
            if ($kind === 'image' || ! in_array($kind, self::KINDS, true) || ! $request->exists("v.$name")) {
                continue;
            }
            $v = $request->input("v.$name");
            $out[$name] = match ($kind) {
                'checkbox' => (bool) $v,
                'checks' => array_values(array_filter((array) $v, fn ($x) => is_string($x) && $x !== '')),
                default => is_scalar($v) && (string) $v !== '' ? (string) $v : null,
            };
        }

        return $out;
    }

    private function note(array $type, ?string $title, string $what): void
    {
        $title = trim(preg_replace('/\s+/', ' ', (string) $title));
        Event::note('website', ucfirst($type['one'] ?? 'item').($title !== '' ? ' “'.mb_strimwidth($title, 0, 90, '…').'”' : '').' '.$what.'.');
    }
}
