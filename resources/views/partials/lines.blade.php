{{-- $data = ['terms' => [['label','full']], 'lines' => [['name','values']]], $label = what the chart shows, $slots = colour slot of each line --}}
@php $slots ??= range(1, max(1, count($data['lines']))); @endphp
@if (count($data['lines']) > 1)<div class="key">@foreach ($data['lines'] as $i => $l)<span><i class="ln" style="background:{{ $slots[$i] ? 'var(--s'.$slots[$i].')' : 'var(--navy)' }}"></i>{{ $l['name'] }}</span>@endforeach</div>@endif
<div class="chart" role="img" tabindex="0" aria-label="{{ $label }}" data-lines="{{ json_encode($data + ['slots' => $slots]) }}"></div>
<details class="asT"><summary>Show as a table</summary><div class="tw"><table><thead><tr><th>{{ $first ?? 'Term' }}</th>@foreach ($data['lines'] as $l)<th class="n">{{ $l['name'] }}</th>@endforeach</tr></thead><tbody>
@foreach ($data['terms'] as $t => $term)<tr><td>{{ $term['full'] }}</td>@foreach ($data['lines'] as $l)<td class="n">{{ $l['values'][$t] === null ? '' : number_format($l['values'][$t]) }}</td>@endforeach</tr>@endforeach</tbody></table></div></details>
