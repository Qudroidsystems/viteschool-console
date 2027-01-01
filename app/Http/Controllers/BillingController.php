<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Payment;
use App\Models\Price;
use App\Models\School;
use App\Models\SchoolTerm;
use App\Services\Billing;
use App\Support\Csv;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Prices, expected amounts and payments. Owners change them, managers see them. */
class BillingController extends Controller
{
    public function index(Request $request)
    {
        [$rows, $sessions, $session] = $this->overview($request);

        $from = now()->startOfMonth()->subMonths(11);
        $paid = Payment::good()->where('paid_on', '>=', $from->toDateString())->get(['amount', 'paid_on'])
            ->groupBy(fn ($p) => $p->paid_on->format('Y-m'))->map->sum('amount');
        $months = collect(range(0, 11))->map(fn ($i) => $from->copy()->addMonths($i));

        return view('billing.index', [
            'rows' => $rows, 'sessions' => $sessions, 'session' => $session,
            'payments' => Payment::with('school', 'term')->latest('paid_on')->latest('id')->limit(6)->get(),
            'months' => $paid->isEmpty() ? null : [
                'terms' => $months->map(fn ($m) => ['label' => $m->format('M y'), 'full' => $m->format('F Y')])->all(),
                'lines' => [['name' => 'Received (₦)', 'values' => $months->map(fn ($m) => (int) round(($paid[$m->format('Y-m')] ?? 0) / 100))->all()]],
            ],
        ]);
    }

    public function export(Request $request)
    {
        [$rows, , $session] = $this->overview($request);

        return $this->csv('billing-'.Str::slug((string) $session).'.csv',
            ['School', 'Session', 'Latest term', 'Price per student', 'Students charged', 'Active now', 'Not active now', 'Left', 'Term amount', 'Charged this session', 'Still to come (estimate)', 'Whole session (estimate)', 'Paid on this session', 'Owed on this session', 'Owed in all', 'Credit'],
            $rows->map(function ($r) use ($session) {
                $s = $r['session'];
                $t = $r['term'];

                return [$r['school']->name, $session, $t ? $t['term']->name : '', Money::plain($t['price'] ?? null), $t['count'] ?? '',
                    $r['school']->stat('students.active'), $r['school']->stat('students.inactive'), $r['school']->stat('students.left'),
                    Money::plain($t['charge'] ?? null), Money::plain($s['charge'] ?? null), Money::plain($s['coming'] ?? null), Money::plain($s['total'] ?? null),
                    Money::plain($s['paid'] ?? null), Money::plain($s['owed'] ?? null), Money::plain($r['ledger']['owed']), Money::plain($r['ledger']['credit'])];
            }));
    }

    public function school(School $school)
    {
        return view('school.billing', ['school' => $school, 'ledger' => Billing::ledger($school), 'starts' => Billing::starts($school)]);
    }

    public function statement(School $school)
    {
        return view('billing.statement', ['school' => $school, 'ledger' => Billing::ledger($school)]);
    }

    public function savePrice(Request $request, School $school)
    {
        $starts = Billing::starts($school);
        $data = $request->validate([
            'amount' => 'required|string|max:30', 'start' => ['required', Rule::in(array_keys($starts))],
            'charge_on' => ['required', Rule::in(array_keys(Price::CHARGE_ON))], 'note' => 'nullable|string|max:200',
        ], ['start.*' => 'Choose the term the price starts from.']);
        $amount = $this->money($data['amount'], 'amount', 0);
        [$session, $no] = explode('|', $data['start']);

        $price = $school->prices()->firstOrNew(['session' => $session, 'term_no' => (int) $no]);
        $was = $price->exists ? ' (was '.Money::show($price->amount).')' : '';
        $price->fill(['amount' => $amount, 'charge_on' => $data['charge_on'], 'note' => $data['note'] ?? null, 'user_id' => Auth::id()])->save();
        Event::note('billing', 'Price set to '.Money::show($amount).$was.' per student from '.$starts[$data['start']].', '.lcfirst(Price::CHARGE_ON[$data['charge_on']]).'.', $school, $data['note'] ?? null);

        return redirect()->route('school.billing', $school)->with('ok', 'The price is saved. The amounts below use it now.');
    }

    public function deletePrice(School $school, Price $price)
    {
        $price->delete();
        Event::note('billing', 'Price of '.Money::show($price->amount).' from '.$price->session.', '.(Billing::TERMS[$price->term_no] ?? 'term').' removed.', $school);

        return redirect()->route('school.billing', $school)->with('ok', 'That price is removed. The one before it applies again.');
    }

    public function term(School $school, SchoolTerm $term)
    {
        return view('billing.term', compact('school', 'term'));
    }

    public function saveTerm(Request $request, School $school, SchoolTerm $term)
    {
        $this->notMarked($term);
        $data = $request->validate([
            'students_set' => 'nullable|integer|min:0|max:1000000', 'adjustment' => 'nullable|string|max:30',
            'note' => 'nullable|string|max:200|required_with:students_set',
        ], ['note.required_with' => 'Say why, so others understand it later.']);
        $adjust = blank($data['adjustment'] ?? null) ? 0 : $this->money($data['adjustment'], 'adjustment');
        if ($adjust && blank($data['note'] ?? null)) {
            throw ValidationException::withMessages(['note' => 'Say why, so others understand it later.']);
        }
        $term->update(['students_set' => $data['students_set'] ?? null, 'adjustment' => $adjust, 'note' => $data['note'] ?? null]);
        if ($term->wasChanged(['students_set', 'adjustment'])) {
            Event::note('billing', $term->label().': '.($term->students_set === null ? 'the counted number of students is used' : number_format($term->students_set).' students are charged')
                .($adjust ? ', '.($adjust < 0 ? 'discount ' : 'extra charge ').Money::show(abs($adjust)) : '').'.', $school, $term->note);
        }

        return redirect()->route('school.billing', $school)->with('ok', $term->label().' is saved.');
    }

    public function deleteTerm(School $school, SchoolTerm $term)
    {
        $this->notMarked($term);
        $term->delete();
        Event::note('billing', $term->label().' removed from the bill.', $school);

        return redirect()->route('school.billing', $school)->with('ok', $term->label().' is removed. It comes back if the portal still reports it.');
    }

    /** One term, or with ?session= every term of a session that has started. */
    public function confirm(Request $request, School $school)
    {
        return view('billing.confirm', ['school' => $school] + $this->toConfirm($request, $school));
    }

    /** The money is confirmed: records what is still missing as a payment, then marks the terms paid. */
    public function saveConfirm(Request $request, School $school)
    {
        $data = $request->validate([
            'form_id' => 'required|uuid', 'owed' => 'required|integer', 'paid_on' => 'nullable|date_format:Y-m-d|after:2000-01-01|before_or_equal:today',
            'method' => ['nullable', Rule::in(array_keys(Payment::METHODS))], 'reference' => 'nullable|string|max:100', 'note' => 'nullable|string|max:200',
        ], ['paid_on.before_or_equal' => 'The date cannot be in the future.']);

        $what = DB::transaction(function () use ($request, $school, $data) {
            School::whereKey($school->id)->lockForUpdate()->first(); // two presses wait for each other
            $school->unsetRelations();
            $todo = $this->toConfirm($request, $school);
            if (! $todo['rows']) {
                return $todo['name'];
            }
            if ($todo['owed'] !== (int) $data['owed']) {
                throw ValidationException::withMessages(['owed' => 'The amount changed while this page was open. It is now '.Money::show($todo['owed']).'. Check it and press again.']);
            }
            if ($todo['owed'] && (blank($data['paid_on'] ?? null) || blank($data['method'] ?? null))) {
                throw ValidationException::withMessages(['paid_on' => 'Give the date and how it was paid.']);
            }
            foreach ($todo['rows'] as $r) {
                if ($r['owed'] > 0) {
                    $p = Payment::create([
                        'school_id' => $school->id, 'school_name' => $school->name, 'school_term_id' => $r['term']->id, 'amount' => $r['owed'],
                        'paid_on' => $data['paid_on'], 'method' => $data['method'], 'reference' => $data['reference'] ?? null, 'note' => $data['note'] ?? null,
                        'form_id' => (string) Str::uuid(), 'user_id' => Auth::id(),
                    ]);
                    Event::note('billing', 'Payment of '.Money::show($p->amount).' recorded ('.$p->receipt().').', $school, $p->note);
                }
                $r['term']->update(['paid_at' => now(), 'paid_by' => Auth::id(), 'paid_charge' => $r['charge']]);
                Event::note('billing', $r['term']->label().' marked paid, '.Money::show($r['charge']).'.', $school, $data['note'] ?? null);
            }

            return $todo['name'];
        });

        return redirect()->route('school.billing', $school)->with('ok', $what.' is marked paid.');
    }

    public function unconfirm(School $school, SchoolTerm $term)
    {
        if ($term->paid_at) {
            $term->update(['paid_at' => null, 'paid_by' => null, 'paid_charge' => null]);
            Event::note('billing', $term->label().' is no longer marked paid.', $school);
        }

        return redirect()->route('school.billing', $school)->with('ok', $term->label().' is no longer marked paid. Its payments are still recorded.');
    }

    private function toConfirm(Request $request, School $school): array
    {
        $ledger = Billing::ledger($school);
        $session = (string) $request->string('session');
        $all = collect($ledger['sessions'])->flatMap(fn ($s) => $s['rows']);
        $rows = $all->filter(fn ($r) => $session !== '' ? $r['term']->session === $session : $r['term']->id === (int) $request->input('term'))->values();
        abort_if($rows->isEmpty(), 404);
        $name = $session !== '' ? $session : $rows[0]['term']->label();
        $open = $rows->filter(fn ($r) => $r['charge'] > 0 && ! $r['term']->paid_at)->values();

        return ['name' => $name, 'session' => $session, 'rows' => $open->all(), 'owed' => (int) $open->sum('owed'), 'unpriced' => $rows->whereNull('charge')->count(),
            'ahead' => $session !== '' ? count($ledger['sessions'][$session]['ahead']) : 0];
    }

    private function notMarked(SchoolTerm $term): void
    {
        if ($term->paid_at) {
            throw ValidationException::withMessages(['students_set' => 'This term is marked paid, so its amount is fixed. Take the mark off first.']);
        }
    }

    public function newPayment(School $school)
    {
        return view('billing.payment', ['school' => $school, 'ledger' => Billing::ledger($school)]);
    }

    public function savePayment(Request $request, School $school)
    {
        $data = $request->validate([
            'amount' => 'required|string|max:30', 'paid_on' => 'required|date_format:Y-m-d|after:2000-01-01|before_or_equal:today',
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))], 'form_id' => 'required|uuid',
            'school_term_id' => ['nullable', Rule::exists('school_terms', 'id')->where('school_id', $school->id)],
            'reference' => ['nullable', 'string', 'max:100'], 'payer' => 'nullable|string|max:120', 'note' => 'nullable|string|max:200',
        ], ['paid_on.before_or_equal' => 'The date cannot be in the future.']);
        if ($have = Payment::where('form_id', $data['form_id'])->first()) {
            return redirect()->route('billing.receipt', $have); // pressed twice
        }
        $data['amount'] = $this->money($data['amount'], 'amount', 1);
        if (filled($data['reference'] ?? null) && ($same = $school->payments()->good()->where('reference', $data['reference'])->first())) {
            throw ValidationException::withMessages(['reference' => 'This reference is already on payment '.$same->receipt().' of '.Money::show($same->amount).'.']);
        }
        $payment = Payment::create($data + ['school_id' => $school->id, 'school_name' => $school->name, 'user_id' => Auth::id()]);
        Event::note('billing', 'Payment of '.Money::show($payment->amount).' recorded ('.$payment->receipt().').', $school, $payment->note);

        return redirect()->route('billing.receipt', $payment)->with('ok', 'The payment is recorded.');
    }

    public function payments(Request $request)
    {
        $q = $this->filtered($request);

        return view('billing.payments', [
            'sum' => (clone $q)->good()->sum('amount'), 'count' => (clone $q)->good()->count(),
            'payments' => $q->with('school', 'term', 'user')->latest('paid_on')->latest('id')->paginate(50)->withQueryString(),
            'schools' => School::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function exportPayments(Request $request)
    {
        return $this->csv('payments-'.now()->format('Y-m-d').'.csv',
            ['Receipt', 'Date paid', 'School', 'Amount', 'Method', 'Reference', 'Paid by', 'For', 'Note', 'Recorded by', 'Cancelled', 'Reason'],
            $this->filtered($request)->with('school', 'term', 'user')->orderBy('paid_on')->orderBy('id')->get()->map(fn ($p) => [
                $p->receipt(), $p->paid_on->format('Y-m-d'), $p->school->name ?? $p->school_name, Money::plain($p->amount), Payment::METHODS[$p->method] ?? $p->method,
                $p->reference, $p->payer, $p->term?->label() ?? 'Oldest debt first', $p->note, $p->user->name ?? '', $p->cancelled_at?->format('Y-m-d'), $p->cancel_reason,
            ]));
    }

    public function receipt(Payment $payment)
    {
        return view('billing.receipt', ['payment' => $payment->load('school', 'term', 'user', 'canceller'), 'ledger' => $payment->school ? Billing::ledger($payment->school) : null]);
    }

    public function cancel(Request $request, Payment $payment)
    {
        $data = $request->validate(['cancel_reason' => 'required|string|max:200'], ['cancel_reason.required' => 'Say why this payment is cancelled.']);
        // Only the first of two presses counts.
        if (Payment::whereKey($payment->id)->whereNull('cancelled_at')->update(['cancelled_at' => now(), 'cancelled_by' => Auth::id()] + $data)) {
            Event::note('billing', 'Payment '.$payment->receipt().' of '.Money::show($payment->amount).' cancelled.', $payment->school, $data['cancel_reason']);
            foreach ($payment->school ? Billing::unmarkUncovered($payment->school) : [] as $label) {
                Event::note('billing', $label.' is no longer marked paid, because a payment was cancelled.', $payment->school);
            }
        }

        return redirect()->route('billing.receipt', $payment)->with('ok', 'The payment is cancelled and no longer counts.');
    }

    /** Every school's account for one session: the newest one unless another is asked for. */
    private function overview(Request $request): array
    {
        $rows = School::with('prices', 'terms', 'payments')->orderBy('name')->get()->map(fn ($s) => ['school' => $s, 'ledger' => Billing::ledger($s)]);
        $sessions = $rows->flatMap(fn ($r) => array_keys($r['ledger']['sessions']))->unique()->sortDesc()->values();
        $session = $sessions->contains($request->query('session')) ? $request->query('session') : $sessions->first();
        $rows = $rows->map(function ($r) use ($session) {
            $r['session'] = $r['ledger']['sessions'][$session] ?? null;
            $r['term'] = $r['session'] ? end($r['session']['rows']) : null;

            return $r;
        });

        return [$rows, $sessions, $session];
    }

    private function filtered(Request $request)
    {
        $day = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;

        return Payment::query()
            ->when((int) $request->query('school'), fn ($q, $id) => $q->where('school_id', $id))
            ->when(isset(Payment::METHODS[(string) $request->string('method')]), fn ($q) => $q->where('method', (string) $request->string('method')))
            ->when($day($request->query('from')), fn ($q, $d) => $q->where('paid_on', '>=', $d))
            ->when($day($request->query('to')), fn ($q, $d) => $q->where('paid_on', '<=', $d));
    }

    private function money(string $text, string $field, ?int $least = null): int
    {
        $kobo = Money::read($text);
        if ($kobo === null || ($least !== null && $kobo < $least)) {
            throw ValidationException::withMessages([$field => 'Write an amount in naira, for example 1,500 or 1500.50.']);
        }

        return $kobo;
    }

    private function csv(string $name, array $head, iterable $rows)
    {
        return Csv::download($name, [$head, ...$rows]);
    }
}
