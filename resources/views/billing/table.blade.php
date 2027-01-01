{{-- $payments --}}
@use('App\Support\Money')
<div class="tw"><table class="rows"><thead><tr><th>Payment</th>@if ($showSchool ?? true)<th>School</th>@endif<th class="n">Amount</th><th>How</th><th>For</th><th>Recorded by</th></tr></thead><tbody>
@foreach ($payments as $p)<tr class="{{ $p->cancelled_at ? 'gone' : '' }}"><td><a class="who" href="{{ route('billing.receipt', $p) }}"><span><b>{{ $p->paid_on->format('j M Y') }}</b><small>{{ $p->receipt() }}{{ $p->cancelled_at ? ', cancelled' : '' }}</small></span></a></td>
@if ($showSchool ?? true)<td data-l="School">@if ($p->school)<a href="{{ route('school.billing', $p->school) }}">{{ $p->school->name }}</a>@else{{ $p->school_name }}@endif</td>@endif
<td class="n" data-l="Amount"><span class="amt">{{ Money::show($p->amount) }}</span></td><td data-l="How">{{ \App\Models\Payment::METHODS[$p->method] ?? $p->method }}@if ($p->reference)<br><span class="small soft">{{ $p->reference }}</span>@endif</td>
<td data-l="For">{{ $p->term?->label() ?? 'Oldest debt first' }}</td><td data-l="Recorded by">{{ $p->user->name ?? 'Not known' }}</td></tr>@endforeach</tbody></table></div>
