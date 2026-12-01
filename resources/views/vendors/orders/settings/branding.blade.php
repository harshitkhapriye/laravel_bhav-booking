{{-- =====================================================================
     NEW ADDITION (v12): Logo and branding cards (Shop logo, Signature / seal, Watermark + opacity, Tagline).
     Values: logo_image / signature_image / watermark_image (image URL or new data:image), watermark_opacity (1-100), shop_tagline (max 5 words).
     Images are read in the browser and sent with Save settings; OrderSetting::storeImages() writes them to storage.
     ===================================================================== --}}
@php
    $img = function ($key) use ($fields, $settings) {
        $f = $fields[$key]; $v = $settings[$key] ?? '';
        return view('vendors.orders.settings.branding_img', ['key' => $key, 'f' => $f, 'val' => $v])->render();
    };
    $op = (int) ($settings['watermark_opacity'] ?? 6);
    $tag = (string) ($settings['shop_tagline'] ?? '');
    $wc = count(preg_split('/\s+/u', trim($tag), -1, PREG_SPLIT_NO_EMPTY));
@endphp
<div class="jos-bx-grid">
    @if(isset($fields['logo_image'])){!! $img('logo_image') !!}@endif
    @if(isset($fields['signature_image'])){!! $img('signature_image') !!}@endif

    @if(isset($fields['watermark_image']))
        <div class="jos-bx jos-bx-wide">
            <div class="jos-bx-wm">
                <div class="jos-bx-wm-l">
                    {!! $img('watermark_image') !!}
                    @if(isset($fields['watermark_opacity']))
                        <div class="jos-op" data-key="watermark_opacity" data-type="range">
                            <div class="jos-op-h"><span>{{ $fields['watermark_opacity']['label'] }}</span><b class="jos-op-v">{{ $op }}%</b></div>
                            <input type="range" min="{{ $fields['watermark_opacity']['min'] ?? 1 }}" max="{{ $fields['watermark_opacity']['max'] ?? 100 }}" value="{{ $op }}" aria-label="Watermark opacity">
                            <div class="jos-op-f"><span>Light (1%)</span><em>{{ $fields['watermark_opacity']['help'] ?? '' }}</em><span>Dark (100%)</span></div>
                        </div>
                    @endif
                </div>
                <div class="jos-bx-wm-r"><span class="jos-wm-t">Watermark preview</span><div class="jos-wm-box" id="jos-wm-box"></div></div>
            </div>
        </div>
    @endif

    @if(isset($fields['shop_tagline']))
        @php $f = $fields['shop_tagline']; @endphp
        <div class="jos-bx jos-bx-wide" data-key="shop_tagline" data-type="text" data-max-words="{{ $f['max_words'] ?? 0 }}">
            <div class="jos-bx-h"><span class="jos-bx-ic"><i class="fa {{ $f['icon'] ?? 'fa-bookmark' }}"></i></span><div><b>{{ $f['label'] }}</b><small>{{ $f['help'] ?? '' }}</small></div>
                <span class="jos-wc {{ $wc >= ($f['max_words'] ?? 99) ? 'full' : '' }}">{{ $wc }} / {{ $f['max_words'] ?? '' }} words</span></div>
            <input type="text" class="jos-in jos-tag-in" maxlength="{{ $f['max'] ?? 60 }}" value="{{ $tag }}" placeholder="{{ $f['placeholder'] ?? '' }}">
        </div>
    @endif
</div>
