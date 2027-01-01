<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Payment;
use App\Models\School;
use App\Models\User;
use App\Services\Billing;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private array $period = ['session' => '2026/2027', 'term' => 'First Term'];

    private int $active = 100;

    private array $growth = [
        ['session' => '2025/2026', 'term' => 'Third Term', 'total' => 90, 'male' => 45, 'female' => 45],
        ['session' => '2026/2027', 'term' => 'First Term', 'total' => 110, 'male' => 55, 'female' => 55],
    ];

    private function as(string $role): static
    {
        return $this->actingAs(User::firstOrCreate(['email' => "$role@example.test"], ['name' => $role, 'password' => 'secret-pass-1', 'role' => $role, 'is_active' => true]));
    }

    private function school(string $name = 'Example College', int $n = 1): School
    {
        $s = School::create(['name' => $name, 'url' => "https://portal$n.example.test", 'secret' => str_repeat('k', 40), 'key_id' => "id$n"]);
        $this->check();

        return $s->fresh();
    }

    /** Runs the real check against a pretend portal. */
    private function check(): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(fn () => Http::response(['ok' => true, 'portal' => ['type' => 'topclass', 'managed' => true], 'health' => [], 'features' => [], 'statistics' => [
            'period' => $this->period, 'growth' => $this->growth, 'staff' => ['active' => 5], 'usage' => ['users_7d' => 1],
            'students' => ['registered' => 150, 'active' => $this->active, 'inactive' => 20, 'left' => 30, 'by_status' => ['Active' => $this->active, 'Graduated' => 30, 'Suspended' => 20],
                'gender' => ['male' => 50, 'female' => 50, 'unknown' => 0], 'new' => 0, 'returning' => 0, 'no_class' => 0],
        ]]));
        $this->artisan('schools:check')->assertSuccessful();
    }

    private function price(School $s, string $amount, string $start, string $on = 'active')
    {
        return $this->as('owner')->post("/schools/$s->id/billing/prices", ['amount' => $amount, 'start' => $start, 'charge_on' => $on]);
    }

    private function pay(School $s, string $amount, array $more = [])
    {
        return $this->as('owner')->post("/schools/$s->id/billing/payments", $more + ['amount' => $amount, 'paid_on' => now()->toDateString(), 'method' => 'transfer', 'form_id' => (string) Str::uuid()]);
    }

    private function ledger(School $s): array
    {
        return Billing::ledger(School::find($s->id));
    }

    public function test_amounts_are_read_and_written_exactly(): void
    {
        foreach (['₦1,500' => 150000, '1500.5' => 150050, '0.29' => 29, 'NGN 20' => 2000, '-20,000' => -2000000, '' => null, 'abc' => null, '1.234' => null, '99999999999' => null] as $in => $out) {
            $this->assertSame($out, Money::read((string) $in), (string) $in);
        }
        $this->assertSame('₦1,500', Money::show(150000));
        $this->assertSame('-₦0.05', Money::show(-5));
        $this->assertSame('1500.05', Money::plain(150005));
    }

    public function test_term_and_session_amounts(): void
    {
        $s = $this->school();
        $this->price($s, '1,500', '2026/2027|1')->assertSessionHasNoErrors();
        $l = $this->ledger($s);
        $this->assertSame(100 * 150000, $l['now']['charge']);
        $this->assertSame(3 * 100 * 150000, $l['sessions']['2026/2027']['total']);
        $this->assertSame(100 * 150000, $l['owed']);               // terms to come are not owed
        $this->assertNull($l['sessions']['2025/2026']['rows'][0]['charge']); // before the first price

        $this->price($s, '2000', '2026/2027|2');                    // a rise next term leaves this one alone
        $l = $this->ledger($s);
        $this->assertSame(15000000, $l['now']['charge']);
        $this->assertSame(15000000 + 2 * 20000000, $l['sessions']['2026/2027']['total']);

        $this->price($s, '1000', '2025/2026|3');                    // an old term uses the number enrolled
        $this->assertSame(90 * 100000, $this->ledger($s)['sessions']['2025/2026']['charge']);

        $this->price($s, '1500', '2026/2027|1', 'enrolled');        // the same term again replaces its price
        $this->assertSame(110 * 150000, $this->ledger($s)['now']['charge']);
        $this->assertSame(3, $s->prices()->count());
    }

    public function test_numbers_follow_the_portal_then_stay_when_the_term_ends(): void
    {
        $s = $this->school();
        $this->price($s, '1000', '2026/2027|1');
        $this->active = 120;
        $this->check();
        $this->assertSame(120, $this->ledger($s)['now']['count']);

        $this->period['term'] = 'Second Term';
        $this->active = 80;
        $this->growth[1]['total'] = 5; // students deleted afterwards
        $this->growth[] = ['session' => '2026/2027', 'term' => 'Second Term', 'total' => 80, 'male' => 40, 'female' => 40];
        $this->check();
        $rows = $this->ledger($s)['sessions']['2026/2027']['rows'];
        $this->assertSame([120, 80], array_column($rows, 'count'));
        $this->assertSame(200 * 100000, $this->ledger($s)['owed']);
    }

    public function test_payments_cover_the_named_term_then_the_oldest_debt(): void
    {
        $s = $this->school();
        $this->price($s, '1000', '2025/2026|3'); // 90 000 then 100 000 naira
        $now = $this->ledger($s)['now']['term'];
        $this->pay($s, '40000')->assertSessionHasNoErrors();
        $this->pay($s, '110000', ['school_term_id' => $now->id])->assertSessionHasNoErrors();
        $l = $this->ledger($s);
        $this->assertSame(['part', 'covered'], [$l['sessions']['2025/2026']['rows'][0]['state'], $l['now']['state']]);
        $this->assertSame(40000 * 100, $l['owed']);
        $this->assertSame(0, $l['credit']);

        $this->pay($s, '50000');
        $l = $this->ledger($s);
        $this->assertSame([0, 10000 * 100], [$l['owed'], $l['credit']]);
        $this->assertSame($l['received'], $l['charged'] - $l['owed'] + $l['credit']);
    }

    public function test_a_payment_is_saved_once_and_cancelled_not_deleted(): void
    {
        $s = $this->school();
        $this->price($s, '1000', '2026/2027|1');
        $same = ['form_id' => (string) Str::uuid(), 'reference' => 'TRF-1'];
        $this->pay($s, '100', $same);
        $this->pay($s, '100', $same)->assertRedirect('/billing/payments/'.Payment::first()->id);
        $this->pay($s, '100', ['reference' => 'TRF-1'])->assertSessionHasErrors('reference');
        $this->pay($s, '0')->assertSessionHasErrors('amount');
        $this->pay($s, '-5')->assertSessionHasErrors('amount');
        $this->pay($s, '5', ['paid_on' => now()->addDay()->toDateString()])->assertSessionHasErrors('paid_on');
        $this->assertSame(1, Payment::count());

        $p = Payment::first();
        $this->post("/billing/payments/$p->id/cancel")->assertSessionHasErrors('cancel_reason');
        $this->post("/billing/payments/$p->id/cancel", ['cancel_reason' => 'Wrong school'])->assertRedirect();
        $this->assertSame(0, $this->ledger($s)['received']);
        $this->get("/billing/payments/$p->id")->assertOk()->assertSee('Wrong school');
        $this->pay($s, '100', ['reference' => 'TRF-1'])->assertSessionHasNoErrors();
    }

    public function test_an_agreed_number_and_a_discount(): void
    {
        $s = $this->school();
        $this->price($s, '1000', '2026/2027|1');
        $t = $this->ledger($s)['now']['term'];
        $url = "/schools/$s->id/billing/terms/$t->id";
        $this->put($url, ['students_set' => 95])->assertSessionHasErrors('note');
        $this->put($url, ['adjustment' => '-5000'])->assertSessionHasErrors('note');
        $this->put($url, ['students_set' => 95, 'adjustment' => '-5000', 'note' => 'Agreed with the principal'])->assertSessionHasNoErrors();
        $this->check(); // the next check keeps it
        $this->assertSame(90000 * 100, $this->ledger($s)['now']['charge']);
        $other = $this->school('Other', 2);
        $this->get("/schools/$other->id/billing/terms/$t->id")->assertNotFound();
    }

    public function test_who_sees_and_changes_money(): void
    {
        $s = $this->school();
        $this->price($s, '1234', '2026/2027|1');
        $this->pay($s, '777');
        $p = Payment::first();
        $pages = ['/billing', '/billing?session=2025/2026', '/billing/export', '/billing/payments?from=2020-01-01&method=transfer', '/billing/payments/export', "/billing/payments/$p->id", "/schools/$s->id/billing", "/schools/$s->id/billing/statement"];
        foreach (['owner', 'manager'] as $role) {
            foreach ($pages as $page) {
                $this->as($role)->get($page)->assertOk();
            }
        }
        $t = $s->terms()->first();
        $this->as('owner')->get("/schools/$s->id/billing/payments/new")->assertOk();
        $this->get("/schools/$s->id/billing/terms/$t->id")->assertOk();
        $this->as('manager')->post("/schools/$s->id/billing/prices", [])->assertForbidden();
        $this->post("/billing/payments/$p->id/cancel", ['cancel_reason' => 'x'])->assertForbidden();
        $this->get('/history')->assertSee('1,234');

        foreach ($pages as $page) {
            $this->as('viewer')->get($page)->assertForbidden();
        }
        foreach (['/', '/history', '/history?kind=billing', "/schools/$s->id", "/schools/$s->id/history"] as $page) {
            $this->get($page)->assertOk()->assertDontSee('1,234')->assertDontSee('₦');
        }
    }

    public function test_downloads_hold_the_numbers_and_no_formulas(): void
    {
        $s = $this->school('=cmd College');
        $this->price($s, '1000', '2026/2027|1');
        $this->pay($s, '2500.50');
        $this->assertStringContainsString("\"'=cmd College\",2026/2027,\"First Term\",1000,100,100,20,30,100000,100000,200000,300000,2500.50,97499.50", $this->get('/billing/export')->streamedContent());
        $this->assertStringContainsString('2500.50', $this->get('/billing/payments/export')->streamedContent());
    }

    public function test_payments_stay_when_a_school_is_removed(): void
    {
        $s = $this->school();
        $this->pay($s, '500');
        $this->delete("/schools/$s->id")->assertRedirect('/');
        $this->get('/billing/payments')->assertOk()->assertSee('Example College');
        $this->get('/billing/payments/'.Payment::first()->id)->assertOk();
        $this->get('/billing')->assertOk();
        $this->assertSame(0, Event::where('kind', 'billing')->count());
    }

    public function test_every_report_opens_and_downloads(): void
    {
        $s = $this->school();
        $this->price($s, '1000', '2026/2027|1');
        $this->pay($s, '2500');
        $this->pay($s, '700');
        $this->post('/billing/payments/'.Payment::latest('id')->first()->id.'/cancel', ['cancel_reason' => 'Mistake']);
        $this->school('Second School', 2);
        $this->as('owner')->get('/reports')->assertOk();
        foreach (array_keys(\App\Services\Reports::KINDS) as $kind) {
            foreach (['', "&school=$s->id", '&from=2020-01-01&to=bad&session=none&school=999'] as $more) {
                $this->get("/reports?kind=$kind$more")->assertOk();
                $this->get("/reports/export?kind=$kind$more")->assertOk()->streamedContent();
            }
        }
        $this->get('/reports?kind=summary')->assertSee('Suspended');
        $this->get('/reports?kind=payments')->assertSee('₦2,500')->assertDontSee('₦700');
        $this->get('/reports?kind=debts')->assertSee('₦97,500');
        $this->assertStringContainsString('"Whole session 2026/2027"', $csv = $this->get('/reports/export?kind=billing')->streamedContent());
        $this->assertStringContainsString('"Example College",100000,200000,300000,2500,97500', $csv);
        $this->get('/reports?kind=nothing')->assertNotFound();
        $this->get('/reports/export')->assertNotFound();
    }

    public function test_viewers_get_reports_without_money(): void
    {
        $s = $this->school();
        $this->price($s, '1234', '2026/2027|1');
        $this->pay($s, '777');
        $this->as('viewer')->get('/reports')->assertOk()->assertDontSee('Payments received');
        foreach (\App\Services\Reports::KINDS as $kind => $k) {
            foreach (['/reports', '/reports/export'] as $page) {
                $res = $this->get("$page?kind=$kind")->assertStatus($k[2] ? 403 : 200);
                $this->assertStringNotContainsString('₦', $page === '/reports' || $k[2] ? $res->getContent() : $res->streamedContent());
            }
        }
    }

    public function test_a_removed_school_still_counts_in_payments_received(): void
    {
        $s = $this->school();
        $this->pay($s, '500');
        $this->delete("/schools/$s->id");
        $this->get('/reports?kind=payments')->assertOk()->assertSee('Example College')->assertSee('₦500');
    }

    private function confirm(School $s, array $what, int $owed, array $more = [])
    {
        return $this->as('owner')->post("/schools/$s->id/billing/confirm", $what + $more + ['owed' => $owed, 'paid_on' => now()->toDateString(), 'method' => 'transfer', 'form_id' => (string) Str::uuid()]);
    }

    public function test_marking_a_term_paid_records_what_is_missing_and_fixes_the_amount(): void
    {
        $s = $this->school();
        $this->price($s, '1000', '2026/2027|1'); // 100 000 naira
        $t = $this->ledger($s)['now']['term'];
        $this->pay($s, '30000');
        $this->as('owner')->get("/schools/$s->id/billing/confirm?term=$t->id")->assertOk()->assertSee('70,000');
        $this->confirm($s, ['term' => $t->id], 100000 * 100)->assertSessionHasErrors('owed'); // an old page
        $this->confirm($s, ['term' => $t->id], 70000 * 100, ['method' => ''])->assertSessionHasErrors('paid_on');
        $this->assertSame(1, Payment::count());
        $this->confirm($s, ['term' => $t->id], 70000 * 100)->assertSessionHasNoErrors();
        $this->confirm($s, ['term' => $t->id], 70000 * 100)->assertSessionHasNoErrors(); // pressed twice
        $this->assertSame(2, Payment::count());
        $l = $this->ledger($s);
        $this->assertSame(['paid', 0, 0], [$l['now']['state'], $l['owed'], $l['credit']]);
        $this->get("/schools/$s->id/billing")->assertOk()->assertDontSee('Mark paid');
        $this->get("/schools/$s->id/billing/terms/$t->id")->assertOk()->assertSee('Take the mark off');

        // More students and a new price do not reopen it
        $this->active = 140;
        $this->check();
        $this->price($s, '5000', '2026/2027|1');
        $this->assertSame([100000 * 100, 0], [$this->ledger($s)['now']['charge'], $this->ledger($s)['owed']]);
        $this->post("/schools/$s->id/billing/terms/$t->id/unconfirm")->assertSessionHasNoErrors();
        $this->assertSame([140 * 5000 * 100, 'part'], [$this->ledger($s)['now']['charge'], $this->ledger($s)['now']['state']]);
    }

    public function test_a_session_is_marked_paid_and_a_cancelled_payment_takes_the_mark_off(): void
    {
        $s = $this->school();
        $this->price($s, '1000', '2025/2026|3');
        $this->confirm($s, ['session' => '2026/2027'], 100000 * 100)->assertSessionHasNoErrors();
        $l = $this->ledger($s);
        $this->assertSame(['unpaid', 'paid'], [$l['sessions']['2025/2026']['rows'][0]['state'], $l['now']['state']]);
        $this->assertSame(90000 * 100, $l['owed']);

        $p = Payment::first();
        $this->post("/billing/payments/$p->id/cancel", ['cancel_reason' => 'Bounced'])->assertRedirect();
        $this->assertSame('unpaid', $this->ledger($s)['now']['state']);
        $this->assertNull($this->ledger($s)['now']['term']->paid_at);
        $this->assertTrue(Event::where('text', 'like', '%no longer marked paid%')->exists());
    }

    public function test_a_covered_term_waits_for_confirmation(): void
    {
        $s = $this->school();
        $this->price($s, '1000', '2026/2027|1');
        $this->pay($s, '100000');
        $t = $this->ledger($s)['now']['term'];
        $this->as('owner')->get('/billing')->assertOk()->assertSee('Waiting for your confirmation');
        $this->confirm($s, ['term' => $t->id], 0, ['paid_on' => null, 'method' => null])->assertSessionHasNoErrors();
        $this->assertSame(1, Payment::count());
        $this->get('/billing')->assertOk()->assertDontSee('Waiting for your confirmation');
        foreach (['manager', 'viewer'] as $r) {
            $this->as($r)->post("/schools/$s->id/billing/terms/$t->id/unconfirm")->assertForbidden();
            $this->get("/schools/$s->id/billing/confirm?term=$t->id")->assertForbidden();
        }
    }
}
