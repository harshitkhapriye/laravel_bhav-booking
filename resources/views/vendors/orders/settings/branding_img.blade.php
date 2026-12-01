{{-- NEW ADDITION (v12): one image card (logo / signature / watermark). JS fills the state (settings/js.blade.php). --}}
<div class="jos-bx jos-img" data-key="{{ $key }}" data-type="image" data-max-kb="{{ $f['max_kb'] ?? 1024 }}" data-ph="{{ $f['placeholder'] ?? 'Choose file' }}">
    <div class="jos-bx-h"><span class="jos-bx-ic"><i class="fa {{ $f['icon'] ?? 'fa-image' }}"></i></span><div><b>{{ $f['label'] }}</b><small>{{ $f['help'] ?? '' }}</small></div></div>
    <label class="jos-file">
        <input type="file" accept="image/png,image/jpeg,image/svg+xml,image/webp">
        <span class="jos-fn">{{ $val ? 'Image added' : ($f['placeholder'] ?? 'Choose file') }}</span><span class="jos-br">Browse</span>
    </label>
    <div class="jos-img-prev" @if(!$val) hidden @endif><img src="{{ $val }}" alt="{{ $f['label'] }}"><button type="button" class="jos-img-rm">Remove</button></div>
    <div class="jos-demo"><span>Try a demo:</span></div>
</div>
