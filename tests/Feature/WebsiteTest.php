<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use App\Models\Website;
use App\Services\Signature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebsiteTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'w123456789012345678901234567890123456789012345678901234567890123';

    /** What the pretend website was asked. */
    private array $asked = [];

    /** What it answers instead of its usual: [status, body]. */
    private ?array $instead = null;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(function (Request $r) {
            $this->assertSame('https://site.example.test/api/console/site', $r->url());
            $good = Signature::make(self::KEY, 'POST', 'api/console/site', $r->header('X-Console-Time')[0], $r->header('X-Console-Nonce')[0], $r->body());
            if (! hash_equals($good, $r->header('X-Console-Signature')[0])) {
                return Http::response(['ok' => false, 'code' => 'bad_key', 'message' => 'no'], 401);
            }
            $this->asked[] = $r->data();
            if ($this->instead && $r['do'] !== 'describe') {
                return Http::response($this->instead[1], $this->instead[0]);
            }
            $row = ['id' => 7, 'title' => 'Old title', 'on' => false, 'updated_at' => '2027-01-01T10:00:00+01:00', 'public_url' => null];
            $field = fn ($name, $kind, $more = []) => $more + ['name' => $name, 'label' => ucfirst($name), 'kind' => $kind, 'help' => null, 'required' => false, 'half' => false, 'default' => null, 'options' => null, 'max_bytes' => $kind === 'image' ? 5242880 : null];
            $lead = ['id' => 3, 'kind' => 'demo', 'status' => 'new', 'name' => 'Ada Private', 'phone' => '0809 111', 'email' => 'ada@example.test', 'school' => 'Hill School', 'message' => 'Please call', 'notes' => null, 'created_at' => '2027-01-01T10:00:00+01:00'];

            return Http::response(['ok' => true] + match ($r['do']) {
                'describe' => ['site' => ['name' => 'Vite Schools', 'url' => 'https://site.example.test'], 'waiting' => ['enquiries' => 2, 'testimonials' => 0], 'enquiry_statuses' => ['new' => 'New', 'won' => 'Signed up'],
                    'types' => [
                        ['key' => 'posts', 'one' => 'post', 'many' => 'News', 'intro' => 'Updates.', 'icon' => 'newspaper', 'can_add' => true, 'can_delete' => true, 'columns' => ['published_on' => 'Date'], 'fields' => [
                            $field('title', 'text', ['required' => true]), $field('body', 'markdown'), $field('image', 'image'), $field('published_on', 'date'), $field('audiences', 'checks', ['options' => [['value' => 'parents', 'label' => 'Parents'], ['value' => 'teachers', 'label' => 'Teachers']]]),
                            $field('is_published', 'checkbox', ['default' => false]), $field('odd', 'colour'),
                        ]],
                        ['key' => 'schools', 'one' => 'school', 'many' => 'Schools', 'intro' => '', 'icon' => 'school', 'can_add' => false, 'can_delete' => false, 'columns' => [], 'fields' => [$field('story', 'markdown')]],
                    ], 'settings' => [['title' => 'Contact details', 'fields' => [$field('phone', 'text'), $field('whatsapp', 'text')]], ['title' => 'Company', 'fields' => [$field('company_story', 'markdown', ['label' => 'Company story'])]]]],
                'list' => ['rows' => [$row + ['columns' => ['published_on' => '2027-01-01']]], 'page' => 1, 'pages' => 3, 'total' => 101],
                'get' => ['record' => $row + ['values' => ['title' => 'Old title', 'body' => '<script>x</script>', 'audiences' => ['parents'], 'published_on' => '2027-01-01', 'is_published' => false], 'images' => ['image' => 'https://site.example.test/uploads/a.png']]],
                'save' => ['id' => 7, 'updated_at' => '2027-01-01T10:05:00+01:00', 'public_url' => null],
                'settings', 'save_settings' => ['values' => ['phone' => '0800']],
                'enquiries' => ['rows' => [$lead], 'page' => 1, 'pages' => 1, 'total' => 1, 'totals' => ['new' => 1]],
                'enquiry' => ['enquiry' => $lead],
                default => [],
            });
        });
    }

    private function as(string $role): static
    {
        return $this->actingAs(User::firstOrCreate(['email' => "$role@example.test"], ['name' => $role, 'password' => 'secret-pass-1', 'role' => $role, 'is_active' => true]));
    }

    private function code(string $key = self::KEY, string $url = 'https://site.example.test', string $prefix = 'VSW1.'): string
    {
        return $prefix.rtrim(strtr(base64_encode(json_encode(['u' => $url, 'k' => $key])), '+/', '-_'), '=');
    }

    private function connected(): static
    {
        $this->as('owner')->post('/website/connection', ['code' => $this->code()])->assertRedirect('/website');
        $this->asked = [];

        return $this;
    }

    private function last(string $do): array
    {
        return collect($this->asked)->last(fn ($a) => $a['do'] === $do) ?? [];
    }

    public function test_only_a_good_website_code_connects_and_its_key_is_encrypted(): void
    {
        $this->as('owner')->get('/website')->assertOk()->assertSee('Connect the website');
        foreach ([$this->code(prefix: 'VSC1.'), $this->code(str_repeat('x', 64)), $this->code(url: 'http://site.example.test'), 'hello'] as $bad) {
            $this->post('/website/connection', ['code' => $bad])->assertSessionHasErrors('code');
        }
        $this->assertNull(Website::current());
        $this->connected()->get('/website')->assertOk()->assertSee('2 new enquiries')->assertSee('News');
        $this->assertStringNotContainsString(self::KEY, DB::table('websites')->value('secret'));
        $this->post('/schools', ['code' => $this->code()])->assertSessionHasErrors('code'); // not a school
        $this->delete('/website/connection');
        $this->assertNull(Website::current());
    }

    public function test_content_is_listed_and_edited(): void
    {
        $this->connected()->get('/website/content/posts?show=hidden&q=old&page=2')->assertOk()->assertSee('Old title')->assertSee('Page 1 of 3');
        $this->assertSame(['do' => 'list', 'type' => 'posts', 'q' => 'old', 'show' => 'hidden', 'page' => 2], $this->last('list'));
        $this->get('/website/content/posts/7')->assertOk()->assertSee('&lt;script&gt;x&lt;/script&gt;', false)->assertDontSee('<script>x</script>', false)->assertSee('own admin.');

        $this->post('/website/content/posts/7', ['seen' => 'T1', 'title' => 'Old title', 'v' => ['title' => 'New title', 'body' => '', 'audiences' => ['', 'teachers'], 'is_published' => '1', 'odd' => 'x', 'sneaky' => 'x'],
            'img' => ['image' => UploadedFile::fake()->image('a.png', 20, 20)], 'remove' => ['image' => 1, 'other' => 1]])->assertRedirect('/website/content/posts/7')->assertSessionHasNoErrors();
        $sent = $this->last('save');
        $this->assertSame(['title' => 'New title', 'body' => null, 'audiences' => ['teachers'], 'is_published' => true], $sent['values']);
        $this->assertSame(['7', 'T1', []], [$sent['id'], $sent['seen'], $sent['remove']]);
        $this->assertNotFalse(imagecreatefromstring(base64_decode($sent['images']['image']['data'])));
        $this->assertSame('Post “New title” changed.', Event::latest('id')->value('text'));

        $this->post('/website/content/posts', ['v' => ['title' => 'Fresh']])->assertSessionHasNoErrors();
        $this->assertNull($this->last('save')['id']);
        $this->post('/website/content/posts/7', ['img' => ['image' => UploadedFile::fake()->create('a.pdf', 10)]])->assertSessionHasErrors('img.image');
        $this->get('/website/content/schools/new')->assertNotFound();
        $this->post('/website/content/schools', ['v' => ['story' => 'x']])->assertNotFound();
        $this->delete('/website/content/schools/7')->assertNotFound();
        $this->get('/website/content/nothing')->assertNotFound();

        $this->post('/website/content/posts/7/switch', ['on' => 1])->assertSessionHas('ok');
        $this->assertTrue($this->last('switch')['on']);
        $this->delete('/website/content/posts/7')->assertRedirect('/website/content/posts');
        $this->post('/website/settings', ['v' => ['phone' => '0801', 'console_url' => 'x']])->assertSessionHas('ok');
        $this->assertSame(['phone' => '0801'], $this->last('save_settings')['values']);
    }

    public function test_refusals_keep_what_was_typed(): void
    {
        $this->connected()->from('/website/content/posts/7');
        $this->instead = [422, ['ok' => false, 'code' => 'invalid', 'message' => 'Bad.', 'errors' => ['title' => ['The title is too long.'], 'audiences.0' => ['Pick another.']]]];
        $this->post('/website/content/posts/7', ['v' => ['title' => 'Typed']])->assertRedirect('/website/content/posts/7')->assertSessionHasErrors(['title', 'audiences']);
        $this->instead = null;
        $this->get('/website/content/posts/7')->assertSee('The title is too long.')->assertSee('value="Typed"', false);

        $this->instead = [409, ['ok' => false, 'code' => 'changed', 'message' => 'x']];
        $this->post('/website/content/posts/7', ['seen' => 'OLD', 'v' => ['title' => 'Typed']])->assertSessionHas('bad');
        $this->instead = null;
        $this->get('/website/content/posts/7')->assertSee('value="Typed"', false)->assertSee('value="2027-01-01T10:00:00+01:00"', false)->assertDontSee('value="OLD"', false);

        $this->instead = [404, ['ok' => false, 'code' => 'missing', 'message' => 'x']];
        $this->get('/website/content/posts/9')->assertNotFound()->assertSee('not on the website any more');
        $this->instead = [500, ['message' => 'boom secret']];
        $this->get('/website/content/posts')->assertStatus(502)->assertDontSee('boom secret');
    }

    public function test_enquiries_pass_through_and_are_not_kept(): void
    {
        $this->connected()->as('manager')->get('/website/enquiries?status=new')->assertOk()->assertSee('Ada Private')->assertSee('Signed up');
        $this->get('/website/enquiries/3')->assertOk()->assertSee('Please call');
        $this->post('/website/enquiries/3', ['status' => 'won', 'notes' => 'Ada Private signed'])->assertSessionHas('ok');
        $this->assertSame(['do' => 'save_enquiry', 'id' => '3', 'status' => 'won', 'notes' => 'Ada Private signed'], $this->last('save_enquiry'));
        $this->assertStringNotContainsString('Ada', Event::all()->toJson());
        $this->delete('/website/enquiries/3')->assertForbidden();
    }

    public function test_who_may_do_what(): void
    {
        $this->connected()->get('/website')->assertSee('/website/settings#f-company_story', false)->assertSee('/website/settings#f-whatsapp', false);
        $this->get('/website/settings')->assertSee('<textarea id="f-company_story" name="v[company_story]"', false);
        $this->as('manager')->get('/website')->assertOk()->assertDontSee('/website/settings', false);
        $this->get('/website/content/posts')->assertOk()->assertDontSee('Press again to delete');
        $this->delete('/website/content/posts/7')->assertForbidden();
        $this->get('/website/settings')->assertForbidden();
        $this->post('/website/settings', ['v' => ['phone' => '1']])->assertForbidden();
        $this->post('/website/connection', ['code' => 'x'])->assertForbidden();
        $this->as('viewer')->get('/website')->assertForbidden();
        $this->get('/website/enquiries')->assertForbidden();
        $this->post('/website/content/posts/7', ['v' => ['title' => 'x']])->assertForbidden();
        $this->get('/history')->assertOk()->assertDontSee('Website connected');
        $this->assertSame([], array_filter($this->asked, fn ($a) => in_array($a['do'], ['save', 'delete', 'save_settings'], true)));
    }
}
