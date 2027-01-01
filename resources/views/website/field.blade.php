{{-- $f: the field as the website describes it, $value, $image: address of the present picture --}}
@php
    $n = $f['name']; $kind = $f['kind'] ?? 'text'; $id = 'f-'.$n; $v = old("v.$n", $value); $need = $f['required'] ?? false; $opts = $f['options'] ?? [];
    $bad = $errors->first($n) ?: $errors->first("img.$n"); $help = $f['help'] ?? null; $of = $help ? "$id-help" : null;
@endphp
<div class="fl {{ ($f['half'] ?? false) ? '' : 'full' }}">
@if ($kind === 'checkbox')
<label class="check"><input type="hidden" name="v[{{ $n }}]" value="0"><input id="{{ $id }}" type="checkbox" name="v[{{ $n }}]" value="1" @checked($v)>{{ $f['label'] }}</label>
@elseif ($kind === 'checks')
<fieldset class="plain"><legend class="lab">{{ $f['label'] }}</legend><input type="hidden" name="v[{{ $n }}][]" value="">@foreach ($opts as $o)<label class="check"><input type="checkbox" name="v[{{ $n }}][]" value="{{ $o['value'] }}" @checked(in_array((string) $o['value'], array_map('strval', (array) $v), true))>{{ $o['label'] }}</label>@endforeach</fieldset>
@elseif ($kind === 'image')
<label for="{{ $id }}">{{ $f['label'] }}</label>@if ($image)<img class="shot" src="{{ $image }}" alt="The present picture">@endif
<input id="{{ $id }}" type="file" name="img[{{ $n }}]" accept="image/jpeg,image/png,image/webp" @required($need && ! $image)>
@if ($image && ! $need)<label class="check"><input type="checkbox" name="remove[{{ $n }}]" value="1" @checked(old("remove.$n"))>Remove the present picture</label>@endif
<span class="help">JPG, PNG or WebP, up to {{ round(($f['max_bytes'] ?? 5242880) / 1048576, 1) }} MB.</span>
@elseif (! in_array($kind, \App\Http\Controllers\WebsiteController::KINDS, true))
<span class="lab">{{ $f['label'] }}</span><span class="help">Change this in the website's own admin.</span>
@else
<label for="{{ $id }}">{{ $f['label'] }}@unless ($need) <span class="soft opt">(optional)</span>@endunless</label>
@if ($kind === 'textarea' || $kind === 'markdown')
<textarea id="{{ $id }}" name="v[{{ $n }}]" @class(['long' => $kind === 'markdown']) @if ($bad) aria-invalid="true" @endif @if ($of) aria-describedby="{{ $of }}" @endif @required($need)>{{ is_scalar($v) ? $v : '' }}</textarea>
@if ($kind === 'markdown')<span class="help"># starts a heading, - starts a list item, **bold**, [words](https://address) makes a link.</span>@endif
@elseif ($kind === 'select')
@php $has = collect($opts)->contains(fn ($o) => (string) $o['value'] === (string) $v); @endphp
<select id="{{ $id }}" name="v[{{ $n }}]" @if ($bad) aria-invalid="true" @endif @if ($of) aria-describedby="{{ $of }}" @endif @required($need)>@if (! collect($opts)->contains(fn ($o) => (string) $o['value'] === '') && (! $need || ! $has))<option value="">{{ $need ? 'Choose' : 'Not set' }}</option>@endif @foreach ($opts as $o)<option value="{{ $o['value'] }}" @selected((string) $o['value'] === (string) $v)>{{ $o['label'] }}</option>@endforeach</select>
@else
<input id="{{ $id }}" name="v[{{ $n }}]" type="{{ ['number' => 'number', 'date' => 'date', 'url' => 'url'][$kind] ?? 'text' }}" value="{{ $kind === 'date' ? substr((string) $v, 0, 10) : (is_scalar($v) ? $v : '') }}" @if ($bad) aria-invalid="true" @endif @if ($of) aria-describedby="{{ $of }}" @endif @required($need) autocomplete="off">
@endif
@endif
@if ($help)<span class="help" id="{{ $of }}">{{ $help }}</span>@endif
@if ($bad)<span class="err" role="alert">{{ $bad }}</span>@endif
</div>
