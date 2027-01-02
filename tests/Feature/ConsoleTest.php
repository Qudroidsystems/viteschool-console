<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\School;
use App\Models\User;
use App\Services\Signature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConsoleTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'vsk_0123456789012345678901234567890123456789012345';

    private const URL = 'https://portal.example.test';

    /** How the pretend portal has its switches. */
    private array $portal = ['cbt' => true, 'results' => true];

    private bool $up = true;

    private bool $managed = true;

    /** Whether the pretend portal answers over https. */
    private bool $https = true;

    /** Null: a portal without the access update. */
    private ?array $access = ['open' => true, 'message' => null];

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(function (Request $r) {
            if (! $this->up || (! $this->https && str_starts_with($r->url(), 'https:'))) {
                throw new \Illuminate\Http\Client\ConnectionException('refused');
            }
            $path = ltrim(parse_url($r->url(), PHP_URL_PATH), '/');
            $good = Signature::make(self::KEY, $r->method(), $path, $r->header('X-Console-Time')[0], $r->header('X-Console-Nonce')[0], $r->body());
            if (! hash_equals($good, $r->header('X-Console-Signature')[0])) {
                return Http::response(['ok' => false, 'code' => 'bad_key', 'message' => 'no'], 401);
            }
            if ($path === 'api/console/connect') {
                $this->managed = true;
            }
            if ($path === 'api/console/disconnect') {
                $this->managed = false;
            }
            if ($path === 'api/console/features') {
                foreach ($r['features'] as $k => $v) {
                    $this->portal[$k] = (bool) $v;
                }
            }

            if ($path === 'api/console/access') {
                return Http::response(['ok' => true, 'access' => $this->access = ['open' => $r['open'], 'message' => $r['message']]]);
            }

            return Http::response([
                'ok' => true, 'portal' => ['type' => 'topclass', 'managed' => $this->managed] + ($this->access ? ['access' => $this->access] : []),
                'statistics' => ['school' => ['name' => 'Example College'], 'students' => ['registered' => 40, 'active' => 30, 'by_status' => ['Active' => 30, 'Graduated' => 10], 'gender' => ['male' => 16, 'female' => 14, 'unknown' => 0], 'new' => 8, 'returning' => 22, 'no_class' => 0], 'staff' => ['active' => 5], 'usage' => ['users_7d' => 3], 'growth' => []],
                'health' => [],
                'features' => array_map(fn ($k) => ['key' => $k, 'label' => ucfirst($k), 'group' => 'G', 'about' => '', 'on' => $this->portal[$k]], array_keys($this->portal)),
            ]);
        });
    }

    private function person(string $role): User
    {
        return User::create(['name' => $role, 'email' => $role.'@example.test', 'password' => 'secret-pass-1', 'role' => $role, 'is_active' => true]);
    }

    private function code(string $key = self::KEY, string $url = self::URL): string
    {
        return 'VSC1.'.rtrim(strtr(base64_encode(json_encode(['u' => $url, 'k' => $key])), '+/', '-_'), '=');
    }

    private function school(): School
    {
        $this->actingAs($this->person('owner'))->post('/schools', ['code' => $this->code()])->assertRedirect();

        return School::firstOrFail();
    }

    private function flip(School $s, bool $on)
    {
        return $this->postJson('/features/switch', ['key' => 'cbt', 'on' => $on, 'schools' => [$s->id], 'note' => 'Fees not paid']);
    }

    public function test_a_school_is_added_with_its_code_and_its_key_is_stored_encrypted(): void
    {
        $s = $this->school();
        $this->assertSame('Example College', $s->name);
        $this->assertSame(30, $s->stat('students.active'));
        $this->assertStringNotContainsString(self::KEY, $s->getRawOriginal('secret'));
        foreach (['/', '/features', '/history', "/schools/$s->id", "/schools/$s->id/features", "/schools/$s->id/health", "/schools/$s->id/history", "/schools/$s->id/settings", '/people'] as $page) {
            $this->get($page)->assertOk()->assertDontSee(self::KEY);
        }
    }

    public function test_a_wrong_code_adds_nothing(): void
    {
        $this->actingAs($this->person('owner'));
        $this->post('/schools', ['code' => 'hello'])->assertSessionHasErrors('code');
        $this->post('/schools', ['code' => $this->code(str_repeat('x', 40))])->assertSessionHasErrors('code');
        $this->assertSame(0, School::count());
    }

    public function test_a_portal_given_with_http_is_used_over_https_when_it_can_be(): void
    {
        $http = 'http://portal.example.test';
        $this->https = false;
        $this->actingAs($this->person('owner'))->post('/schools', ['code' => $this->code(url: $http)])->assertSessionHasNoErrors();
        $s = School::firstOrFail();
        $this->assertSame($http, $s->url);
        $this->post("/schools/$s->id/check");
        $this->assertSame([$http, 'online'], [$s->refresh()->url, $s->state]);

        // Its logo is offered over https anyway, and only from its own address
        $d = $s->data;
        foreach (["$http/storage/l.png" => self::URL.'/storage/l.png', 'http://elsewhere.example.test/l.png' => null] as $from => $to) {
            $d['statistics']['school']['logo'] = $from;
            $s->update(['data' => $d]);
            $this->assertSame($to, $s->details()['logo']);
        }

        $this->https = true;
        $this->post("/schools/$s->id/check");
        $this->assertSame([self::URL, 'online', self::URL], [$s->refresh()->url, $s->state, $s->details()['portal']]);
        $this->assertSame(1, Event::where('text', 'like', '%secure https%')->count());
        $this->post('/schools', ['code' => $this->code(url: $http)])->assertSessionHasErrors('code');
        $this->assertSame(1, School::count());

        $s->delete();
        $this->post('/schools', ['code' => $this->code(url: $http)])->assertSessionHasNoErrors();
        $this->assertSame(self::URL, School::firstOrFail()->url);
        $this->assertNull(\App\Services\PortalClient::secure('http://localhost/portal'));
    }

    public function test_switching_reaches_the_portal_and_the_history(): void
    {
        $s = $this->school();
        $this->flip($s, false)->assertOk()->assertJsonPath('schools.0.on', false)->assertJsonPath('schools.0.problem', null);
        $this->assertFalse($this->portal['cbt']);
        $this->assertTrue($this->portal['results']);
        $this->assertSame('Fees not paid', Event::where('kind', 'feature')->first()->note);
    }

    public function test_a_switch_made_while_the_portal_is_down_is_delivered_later(): void
    {
        $s = $this->school();
        $this->up = false;
        $this->flip($s, false)->assertOk()->assertJsonPath('schools.0.waiting', true);
        $this->assertTrue($this->portal['cbt']);
        $this->up = true;
        $this->artisan('schools:check');
        $this->assertFalse($this->portal['cbt']);
        $this->assertFalse($s->features()->where('key', 'cbt')->first()->waiting());
    }

    public function test_a_portal_that_took_back_control_is_not_switched(): void
    {
        $s = $this->school();
        $this->managed = false;
        $this->artisan('schools:check');
        $this->flip($s->fresh(), false)->assertOk()->assertJsonPath('schools.0.on', true);
        $this->assertTrue($this->portal['cbt']);
    }

    public function test_the_portal_can_ask_for_its_switches_with_its_key_only(): void
    {
        $s = $this->school();
        $this->flip($s, false);
        $ask = function (string $key) {
            $t = (string) time();
            $n = str_repeat('n', 32);

            return $this->getJson('/api/portal/features', [
                'X-Console-Portal' => substr(hash('sha256', self::KEY), 0, 24), 'X-Console-Time' => $t, 'X-Console-Nonce' => $n,
                'X-Console-Signature' => Signature::make($key, 'GET', 'api/portal/features', $t, $n, ''),
            ]);
        };
        $ask('wrong')->assertUnauthorized();
        $res = $ask(self::KEY)->assertOk()->assertJsonPath('features.cbt', 0)->assertJsonPath('features.results', 1);
        $this->assertSame(hash_hmac('sha256', str_repeat('n', 32)."\n".$res->getContent(), self::KEY), $res->headers->get('X-Console-Signature'));
    }

    public function test_roles(): void
    {
        $s = $this->school();
        $this->actingAs($this->person('viewer'))->get("/schools/$s->id")->assertOk();
        $this->flip($s, false)->assertForbidden();
        $this->get('/people')->assertForbidden();
        $this->actingAs($this->person('manager'));
        $this->flip($s, false)->assertOk();
        $this->delete("/schools/$s->id")->assertForbidden();
    }

    public function test_someone_without_access_cannot_sign_in(): void
    {
        $this->person('viewer')->update(['is_active' => false]);
        $this->get('/')->assertRedirect('/sign-in');
        $this->post('/sign-in', ['email' => 'viewer@example.test', 'password' => 'secret-pass-1'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_the_last_owner_stays(): void
    {
        $o = $this->person('owner');
        $this->actingAs($o)->put("/people/$o->id", ['name' => 'o', 'email' => $o->email, 'role' => 'viewer', 'is_active' => 1])->assertSessionHasErrors('role');
    }

    public function test_removing_a_school_gives_the_portal_its_switches_back(): void
    {
        $s = $this->school();
        $this->delete("/schools/$s->id")->assertRedirect('/');
        $this->assertFalse($this->managed);
        $this->assertSame(0, School::count());
    }

    public function test_an_owner_closes_a_portal_and_opens_it_again(): void
    {
        $s = $this->school();
        $shut = fn (array $d) => $this->post("/schools/$s->id/access", $d);
        $shut(['open' => 0, 'message' => 'Please call us.', 'reason' => 'Fees not paid'])->assertSessionHas('ok');
        $this->assertSame(['open' => false, 'message' => 'Please call us.'], $this->access);
        $this->get("/schools/$s->id/health")->assertOk()->assertSee('Open the portal again')->assertSee('Please call us.');
        $this->get('/')->assertOk()->assertSee('Closed');
        $this->assertSame('Fees not paid', Event::where('kind', 'access')->first()->note);
        $this->delete("/schools/$s->id");
        $this->assertSame(1, School::count());

        $this->actingAs($this->person('manager'));
        $shut(['open' => 1])->assertForbidden();
        $this->assertFalse($this->access['open']);
        $this->get("/schools/$s->id/health")->assertOk()->assertDontSee('Open the portal again');

        // Opened while the portal is down: delivered at the next check
        $this->actingAs(User::where('role', 'owner')->first());
        $this->up = false;
        $shut(['open' => 1])->assertSessionHas('bad');
        $this->up = true;
        $this->artisan('schools:check');
        $this->assertTrue($this->access['open']);
        $this->assertFalse($s->fresh()->closed_actual);
    }

    public function test_a_portal_without_the_update_cannot_be_closed(): void
    {
        $this->access = null;
        $s = $this->school();
        $this->post("/schools/$s->id/access", ['open' => 0])->assertSessionHasErrors('access');
        $this->assertFalse($s->fresh()->closed_wanted);
        $this->get("/schools/$s->id/health")->assertOk()->assertSee('Upload the latest portal update');
    }

    public function test_the_website_gets_public_details_only(): void
    {
        $s = $this->school();
        $s->update(['data' => ['statistics' => ['students' => ['active' => 30], 'school' => ['name' => 'x', 'motto' => '<b>Learn</b> well', 'phones' => ['0801', '0802'], 'email' => 'bad', 'website' => 'javascript:alert(1)', 'logo' => 'https://portal.example.test/storage/l.png']]]]);
        $this->assertNotNull($s->fresh()->details_at);
        $first = $this->getJson('/api/public/schools')->assertOk()->assertJsonCount(1, 'schools')->json('schools.0.id'); // there as soon as it is registered
        $this->assertSame(16, strlen($first));
        $this->assertSame($first, $this->getJson('/api/public/schools')->json('schools.0.id'));
        $this->travel(1)->hours();
        $at = $s->fresh()->details_at;
        $s->fresh()->update(['checked_at' => now()]);
        $this->assertEquals($at, $s->fresh()->details_at); // a check alone is not a change

        $this->put("/schools/$s->id/website", ['listed' => 1, 'town' => 'Kabba', 'motto' => 'Learn well', 'phone' => '0803', 'website' => 'javascript:x'])->assertSessionHasErrors('website');
        $this->put("/schools/$s->id/website", ['listed' => 1, 'town' => 'Kabba', 'motto' => 'Learn well', 'phone' => '0803'])->assertSessionHasNoErrors();
        $this->assertSame(['town' => 'Kabba', 'phone' => '0803'], $s->fresh()->site);
        $this->get("/schools/$s->id/settings")->assertOk()->assertSee('On the public website');

        $id = $s->fresh()->public_id;
        $this->assertSame($first, $id);
        $this->post('/sign-out');
        $row = $this->getJson('/api/public/schools')->assertOk()->assertJsonCount(1, 'schools')->json('schools.0');
        $this->assertSame(['id', 'name', 'type', 'motto', 'town', 'address', 'phone', 'email', 'website', 'logo', 'portal', 'updated_at'], array_keys($row));
        $this->assertSame(['Learn well', 'Kabba', '0803', null, null, self::URL], [$row['motto'], $row['town'], $row['phone'], $row['email'], $row['website'], $row['portal']]);
        $this->assertSame([$id, 'topclass', 'https://portal.example.test/storage/l.png'], [$row['id'], $row['type'], $row['logo']]);
        $d = $s->fresh()->data;
        $d['statistics']['school']['logo'] = 'https://elsewhere.example.test/l.png';
        $s->fresh()->update(['data' => $d]);
        $this->assertNull($s->fresh()->details()['logo']);

        $this->put("/schools/$s->id/website", ['listed' => 0])->assertRedirect('/sign-in');
        $this->actingAs($this->person('manager'))->put("/schools/$s->id/website", ['listed' => 0])->assertForbidden();
        $this->actingAs(User::where('role', 'owner')->first())->put("/schools/$s->id/website", ['listed' => 0]);
        $this->getJson('/api/public/schools')->assertOk()->assertJsonCount(0, 'schools');
    }
}
