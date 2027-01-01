@php [$c, $w] = ['paid' => ['online', 'Paid'], 'covered' => ['wait', 'To confirm'], 'part' => ['problem', 'Part paid'], 'unpaid' => ['offline', 'Not paid'], 'none' => ['new', 'No price set']][$state]; @endphp
<span class="state"><span class="dot {{ $c }}"></span>{{ $w }}</span>
