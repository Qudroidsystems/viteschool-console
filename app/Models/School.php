<?php

namespace App\Models;

use App\Services\PortalClient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

class School extends Model
{
    public const TYPES = ['topclass' => 'Topclass type', 'csskabba' => 'CSS Kabba type'];

    public const STATES = ['new' => 'Not checked yet', 'online' => 'Online', 'problem' => 'Problem', 'offline' => 'Offline'];

    /** Checked again when someone opens a page and the numbers are older than this (minutes). */
    public const FRESH = 10;

    /** Details an owner can type over what the portal sends. */
    public const SITE = ['motto', 'town', 'address', 'phone', 'email', 'website'];

    protected $guarded = ['id'];

    protected $hidden = ['secret', 'key_id'];

    protected $casts = [
        'secret' => 'encrypted', 'data' => 'array', 'managed' => 'boolean',
        'checked_at' => 'datetime', 'online_at' => 'datetime',
        'closed_wanted' => 'boolean', 'closed_actual' => 'boolean', 'closed_at' => 'datetime',
        'listed' => 'boolean', 'site' => 'array', 'details_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $school) {
            // Not there before php artisan migrate has run
            if ($school->exists && array_key_exists('details_at', $school->getAttributes())
                && (new self)->setRawAttributes($school->getRawOriginal())->details() !== $school->details()) {
                $school->details_at = now();
            }
        });
    }

    /** What the portal says about the school itself, cleaned for the public website. */
    public function portalDetails(): array
    {
        $text = fn ($v, int $max = 255) => is_scalar($v) && trim(strip_tags((string) $v)) !== '' ? mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string) $v))), 0, $max) : null;
        $link = function ($v) use ($text) {
            $v = $text($v);
            if ($v && ! preg_match('#^[a-z][a-z0-9+.-]*:#i', $v)) {
                $v = 'https://'.$v;
            }

            return $v && preg_match('#^https?://#i', $v) && filter_var($v, FILTER_VALIDATE_URL) ? $v : null;
        };
        $phones = array_filter(array_map(fn ($p) => $text($p, 40), array_filter((array) $this->stat('school.phones', []), 'is_scalar')));
        $email = $text($this->stat('school.email'));

        return [
            'motto' => $text($this->stat('school.motto')), 'town' => null, 'address' => $text($this->stat('school.address')),
            'phone' => $text(implode(', ', $phones), 80), 'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ?: null,
            'website' => $link($this->stat('school.website')), 'logo' => $this->publicLogo($link($this->stat('school.logo'))),
        ];
    }

    /** Only over https, and from the portal or from here. The website refuses any other. A portal added with http names its logo that way too. */
    private function publicLogo(?string $url): ?string
    {
        $url = PortalClient::secure($url) ?? $url;
        $host = fn ($u) => strtolower((string) parse_url((string) $u, PHP_URL_HOST));

        return $url && str_starts_with(strtolower($url), 'https://') && in_array($host($url), [$host($this->url), $host(config('app.url'))], true) ? $url : null;
    }

    /** Everything the public website is given. Nothing else about a school may go in here. */
    public function details(): array
    {
        $typed = array_filter(Arr::only($this->site ?? [], self::SITE), 'filled');

        return ['name' => $this->name, 'type' => $this->portal_type] + array_replace($this->portalDetails(), $typed) + ['portal' => $this->url];
    }

    public function features()
    {
        return $this->hasMany(SchoolFeature::class)->orderBy('position');
    }

    public function snapshots()
    {
        return $this->hasMany(Snapshot::class)->orderBy('day');
    }

    public function prices()
    {
        return $this->hasMany(Price::class);
    }

    public function terms()
    {
        return $this->hasMany(SchoolTerm::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)->orderBy('paid_on')->orderBy('id');
    }

    public function events()
    {
        return $this->hasMany(Event::class)->latest('id');
    }

    /** A value from the portal's last answer, e.g. stat('students.active'). */
    public function stat(string $path, $default = null)
    {
        return Arr::get($this->data ?? [], 'statistics.'.$path) ?? $default;
    }

    public function health(string $path)
    {
        return Arr::get($this->data ?? [], 'health.'.$path);
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name));

        return mb_strtoupper(mb_substr($words[0], 0, 1).mb_substr($words[1] ?? '', 0, 1));
    }

    public function host(): string
    {
        return preg_replace('#^https?://#', '', $this->url);
    }

    /** Closed or opened here, but the portal has not taken it yet. */
    public function closingWaits(): bool
    {
        return $this->managed && $this->closed_actual !== null && $this->closed_wanted !== $this->closed_actual;
    }

    public function stale(): bool
    {
        return ! $this->checked_at || $this->checked_at->lt(now()->subMinutes(self::FRESH));
    }

    /** Students now against the same term a year before, in percent. Null when there is nothing to compare. */
    public function yearChange(): ?array
    {
        $growth = $this->stat('growth', []);
        $last = end($growth);
        if (! $last || ! preg_match('/^(\d{4})/', $last['session'], $m)) {
            return null;
        }
        foreach ($growth as $g) {
            if (str_starts_with($g['session'], (string) ($m[1] - 1)) && $g['term'] === $last['term'] && $g['total'] > 0) {
                return ['percent' => round(($last['total'] - $g['total']) / $g['total'] * 100), 'from' => $g['total'], 'to' => $last['total'], 'session' => $g['session'], 'term' => $g['term']];
            }
        }

        return null;
    }

    /**
     * Things someone should look at: [level, sentence]. "bad" needs action now,
     * "warn" soon.
     */
    public function concerns(): array
    {
        $out = [];
        if ($this->closed_wanted) {
            $out[] = ['warn', $this->closingWaits() ? 'You closed this portal, but it has not taken that yet. It is still open.' : 'This portal is closed from the console. Nobody at the school can use it until an owner opens it again.'];
        } elseif ($this->closingWaits()) {
            $out[] = ['bad', 'You opened this portal again, but it has not taken that yet. It is still closed.'];
        }
        if (in_array($this->state, ['offline', 'problem'], true)) {
            $since = $this->online_at ? ' Last good answer '.$this->online_at->diffForHumans().'.' : '';

            return [...$out, ['bad', $this->problem.$since]];
        }
        if ($this->state === 'new') {
            return $out;
        }
        if (! $this->managed) {
            $out[] = ['bad', 'The portal took back control of its switches. Changes made here do not reach it.'];
        }
        if ($n = $this->features->filter->waiting()->count()) {
            $out[] = ['warn', $n === 1 ? '1 switch has not reached the portal yet.' : "$n switches have not reached the portal yet."];
        }
        $local = in_array(parse_url($this->url, PHP_URL_HOST), ['localhost', '127.0.0.1'], true);
        if (! $local && str_starts_with($this->url, 'http://')) {
            $out[] = ['bad', 'The portal is not using https, so sign-ins can be read on the way.'];
        }
        if (! $local && $this->health('debug')) {
            $out[] = ['bad', 'Debug mode is on. Error pages can show passwords and keys. Set APP_DEBUG=false on the portal.'];
        }
        if ($this->health('maintenance')) {
            $out[] = ['warn', 'Maintenance mode is on, so staff, parents and students cannot use the portal.'];
        }
        if ($this->health('storage_link') === false) {
            $out[] = ['bad', 'Uploaded pictures and files cannot open. The public/storage link on the portal is missing or broken.'];
        }
        if ($this->health('pending_updates')) {
            $out[] = ['bad', $this->health('pending_updates').' database update(s) are waiting. Run php artisan migrate on the portal.'];
        }
        if (! $local) {
            $cron = $this->health('cron_at');
            if (! $cron || Carbon::parse($cron)->lt($this->checked_at->copy()->subMinutes(20))) {
                $out[] = ['warn', 'No sign of the scheduled task (cron). Reminders, messages and automatic backups will not run.'];
            }
            $backup = $this->health('backup_at');
            if (! $backup || Carbon::parse($backup)->lt(now()->subDays(8))) {
                $out[] = ['warn', $backup ? 'The last backup was '.Carbon::parse($backup)->diffForHumans().'.' : 'There is no database backup yet.'];
            }
        }
        if (($free = $this->health('disk_free')) !== null && $free < 1024 ** 3) {
            $out[] = ['warn', 'Less than 1 GB of disk space is left on the server.'];
        }
        if ($broken = $this->stat('errors')) {
            $out[] = ['warn', 'Some numbers could not be counted: '.implode(', ', $broken).'.'];
        }

        return $out;
    }
}
