{{-- NEW ADDITION (v11): one setting control, drawn from its config entry ($key, $f, $val). --}}
@php $type = $f['type'] ?? 'text'; @endphp

@if ($type === 'cards')
    <div class="jos-cards" data-key="{{ $key }}" data-type="cards">
        @foreach ($f['options'] as $ov => $o)
            <button type="button" class="jos-card {{ (string) $val === (string) $ov ? 'on' : '' }}" data-val="{{ $ov }}">
                <span class="jos-tick">✓ Selected</span>
                <span class="jos-thumb jos-thumb-{{ $ov }}"><i class="h"></i><i class="l"></i><i class="l s"></i><i class="t"></i><i class="t"></i><i class="l r"></i><i class="l s g"></i></span>
                <b>{{ $o['label'] }}</b><small>{{ $o['help'] ?? '' }}</small><span class="jos-paper">{{ $o['paper'] ?? '' }}</span>
            </button>
        @endforeach
    </div>

@elseif ($type === 'multi')
    @php $invert = !empty($f['invert']); $list = (array) $val; @endphp
    <div class="jos-multi" data-key="{{ $key }}" data-type="multi" data-invert="{{ $invert ? 1 : 0 }}" data-max="{{ $f['max'] ?? 0 }}">
        @if (!empty($f['presets']))
            <div class="jos-quick">Quick pick:
                @foreach ($f['presets'] as $pn => $pv)
                    <button type="button" data-preset='@json($pv)'>{{ $pn }}</button>
                @endforeach
                <button type="button" data-preset='[]'>Clear all</button>
            </div>
        @endif
        <div class="jos-list {{ $invert ? '' : 'jos-grid2' }}">
            @foreach ($f['options'] as $ov => $o)
                @php $on = $invert ? !in_array($ov, $list) : in_array($ov, $list); @endphp
                <div class="jos-row">
                    <div class="jos-tx"><b>{{ $o[0] }}</b><small>{{ $o[1] ?? '' }}</small></div>
                    <button type="button" class="jos-sw {{ $on ? 'on' : '' }}" role="switch" aria-checked="{{ $on ? 'true' : 'false' }}" data-val="{{ $ov }}"
                        data-on="{{ $invert ? 'Show' : 'On' }}" data-off="{{ $invert ? 'Hide' : 'Off' }}"><span class="jos-knob"></span><em>{{ $on ? ($invert ? 'Show' : 'On') : ($invert ? 'Hide' : 'Off') }}</em></button>
                </div>
            @endforeach
        </div>
        @if ($key === 'print_columns')
            <div class="jos-prev"><span>Receipt preview</span><div class="jos-prev-t"></div></div>
        @endif
    </div>

@else
    <div class="jos-row jos-one" data-key="{{ $key }}" data-type="{{ $type }}">
        <div class="jos-tx"><b>{{ $f['label'] ?? $key }}</b><small>{{ $f['help'] ?? '' }}</small></div>
        <div class="jos-c">
            @if ($type === 'bool')
                <button type="button" class="jos-sw {{ $val ? 'on' : '' }}" role="switch" aria-checked="{{ $val ? 'true' : 'false' }}" data-on="On" data-off="Off"><span class="jos-knob"></span><em>{{ $val ? 'On' : 'Off' }}</em></button>
            @elseif ($type === 'select')
                <select class="jos-sel">
                    @foreach ($f['options'] as $ov => $ol)
                        <option value="{{ $ov }}" {{ (string) $val === (string) $ov ? 'selected' : '' }}>{{ $ol }}</option>
                    @endforeach
                </select>
            @elseif ($type === 'number')
                <span class="jos-num"><input type="number" min="{{ $f['min'] ?? 0 }}" max="{{ $f['max'] ?? '' }}" value="{{ $val }}"> {{ $f['suffix'] ?? '' }}</span>
            @else
                <input type="text" class="jos-in" maxlength="{{ $f['max'] ?? 255 }}" value="{{ $val }}">
            @endif
        </div>
    </div>
@endif
