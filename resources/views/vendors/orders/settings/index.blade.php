{{-- =====================================================================
     NEW ADDITION (v11): Order setting page.
     Route: vendor.orders.settings (OrderSettingController@index). Opens from the "Setting" button on the order board.
     Everything on this page is built from config/order_settings.php -> add a setting there and it shows here.
     ===================================================================== --}}
@extends('layouts.vendors.app')

@section('title', 'Order Setting')

@section('css')
    @include('vendors.orders.settings.css')
@endsection

@section('content')
    {{-- ===================== NEW ADDITION (v12.1): page works even if the backend config / model is still v11 =====================
         The v12 layout (Bill format A4 + Thermal, live preview, dropdowns, Logo and branding) is defined here as well.
         Values from config/order_settings.php are kept; only the v12 parts are added / switched.
         $jrcLocalKeys = settings the server does not know yet (old backend) -> saved in this browser until the backend is updated. --}}
    @php
        $v12Cats = [
            'format'    => ['label' => 'Bill format',            'icon' => 'fa-paint-brush', 'help' => 'Pick how the order receipt looks. Click the preview to see it full size.', 'preview' => true],
            'logo'      => ['label' => 'Logo and branding',      'icon' => 'fa-image',       'help' => 'Add your shop logo, signature or seal, bill watermark and tagline.', 'preview' => true],
            'numbering' => ['label' => 'Order numbering',        'icon' => 'fa-list-ol',     'help' => 'Order ID prefixes', 'soon' => true],
            'rules'     => ['label' => 'Calculations and rules', 'icon' => 'fa-calculator',  'help' => 'How items are calculated and how orders move.'],
            'terms'     => ['label' => 'Terms and due balance',  'icon' => 'fa-file-alt',    'help' => 'Due display and conditions', 'soon' => true],
        ];
        foreach ((array) $categories as $ck => $c) {                       // keep any other category the senior added (not the old "columns")
            if ($ck !== 'columns' && !isset($v12Cats[$ck])) $v12Cats[$ck] = $c;
        }
        $categories = $v12Cats;
        $v12Fields = [
            'receipt_format'   => ['category' => 'format', 'section' => 'Receipt design', 'type' => 'cards', 'default' => 'classic', 'options' => [
                                      'classic' => ['label' => 'Classic', 'help' => 'Standard order receipt with shop header, customer details, items table, advance and balance.', 'paper' => 'A4'],
                                      'thermal' => ['label' => 'Thermal', 'help' => 'Narrow receipt for 80mm thermal printers at the counter.', 'paper' => '80mm']]],
            'receipt_title'    => ['category' => 'format', 'section' => 'Receipt details', 'dropdown' => true],
            'show_shop_header' => ['category' => 'format', 'section' => 'Receipt details', 'dropdown' => true],
            'show_remark'      => ['category' => 'format', 'section' => 'Receipt details', 'dropdown' => true],
            'show_payment'     => ['category' => 'format', 'section' => 'Receipt details', 'dropdown' => true],
            'show_signature'   => ['category' => 'format', 'section' => 'Receipt details', 'dropdown' => true],
            'show_urgent'      => ['category' => 'format', 'section' => 'Receipt details', 'dropdown' => true],
            'print_columns'    => ['category' => 'format', 'section' => 'Print columns', 'dropdown' => true],
            'form_hidden_fields' => ['page' => false, 'form_save' => true],
            'logo_image'        => ['category' => 'logo', 'section' => null, 'type' => 'image', 'label' => 'Shop logo', 'help' => 'Shown at the top of printed bills. PNG, JPG, SVG or WEBP.', 'placeholder' => 'Choose logo file', 'icon' => 'fa-tag', 'default' => '', 'max_kb' => 1024],
            'signature_image'   => ['category' => 'logo', 'section' => null, 'type' => 'image', 'label' => 'Authorised signature / seal', 'help' => 'Shown above the authorised signature line at the bottom of the bill.', 'placeholder' => 'Choose signature file', 'icon' => 'fa-pen-nib', 'default' => '', 'max_kb' => 1024],
            'watermark_image'   => ['category' => 'logo', 'section' => null, 'type' => 'image', 'label' => 'Bill watermark', 'help' => 'Faint image in the centre of printed A4 bills.', 'placeholder' => 'Choose watermark file', 'icon' => 'fa-tint', 'default' => '', 'max_kb' => 1024],
            'watermark_opacity' => ['category' => 'logo', 'section' => null, 'type' => 'range', 'label' => 'Watermark opacity', 'help' => 'Recommended: 5% - 10%', 'default' => 6, 'min' => 1, 'max' => 100, 'suffix' => '%'],
            'shop_tagline'      => ['category' => 'logo', 'section' => null, 'type' => 'text', 'label' => 'Shop tagline', 'help' => 'Printed under the shop name on bills. Up to 5 words, e.g. FINE GOLD & DIAMOND JEWELLERY.', 'placeholder' => 'e.g. Fine gold and diamond jewellery (leave empty for none)', 'icon' => 'fa-bookmark', 'default' => 'Fine gold and silver jewellery', 'max' => 60, 'max_words' => 5],
        ];
        $jrcLocalKeys = [];
        foreach ($v12Fields as $k => $ov) {
            if (isset($schema[$k])) { $schema[$k] = array_merge($schema[$k], $ov); continue; }
            if (isset($ov['type'])) { $schema[$k] = $ov; $jrcLocalKeys[] = $k; }   // not in the server config yet
        }
        $skipKeys = [];
        $settings = (array) $settings;
        foreach ($schema as $k => $f) {
            if (!array_key_exists($k, $settings)) $settings[$k] = $f['default'] ?? null;
            if (($f['page'] ?? true) === false) $skipKeys[] = $k;
        }
    @endphp
    {{-- ===================== end NEW ADDITION (v12.1) ===================== --}}
    @php
        $anchor = [header_btn_generate('Orders', route('vendor.orders.list'))];
        $path = ['Orders' => route('vendor.orders.list'), 'Order Setting' => route('vendor.orders.settings')];
        $data = new_component_array('newbreadcrumb', 'Order Setting', $path);
        $firstCat = array_key_first($categories);
        // fields grouped: category -> section -> [key => field]
        $grouped = [];
        foreach ($schema as $k => $f) {
            $grouped[$f['category'] ?? 'rules'][$f['section'] ?? ''][$k] = $f;
        }
    @endphp
    <x-new-bread-crumb :data=$data :anchor=$anchor />

    <div class="jos-root" id="jos-root"
         data-save-url="{{ route('vendor.orders.settings.save') }}"
         data-local-keys='@json($jrcLocalKeys)' data-skip-keys='@json($skipKeys)' {{-- NEW ADDITION (v12.1) --}}
         data-settings='@json((object) $settings)'>
        <div class="jos-g">
            <aside class="jos-side">
                <div class="jos-side-h">Categories</div>
                @foreach ($categories as $ck => $c)
                    <button type="button" class="jos-cat {{ $ck === $firstCat ? 'on' : '' }}" data-cat="{{ $ck }}">
                        <span class="jos-ci"><i class="fa {{ $c['icon'] ?? 'fa-cog' }}"></i></span>
                        <span class="jos-ct"><b>{{ $c['label'] }}</b>@if(!empty($c['soon']))<small>Coming soon</small>@endif</span>
                        @if($ck === 'columns')<em class="jos-badge" data-count="print_columns"></em>@endif
                    </button>
                @endforeach
            </aside>

            {{-- ===== OLD v11 panels (commented in v12, replaced below) =====
            <div class="jos-col">
                <section class="jos-main">
                    @foreach ($categories as $ck => $c)
                        <div class="jos-panel" data-panel="{{ $ck }}" @if($ck !== $firstCat) hidden @endif>
                            <div class="jos-h">
                                <div><h3>{{ $c['label'] }}</h3><p>{{ $c['help'] ?? '' }}</p></div>
                                @if($ck === 'format')
                                    { {-- ===== HOOK FOR SENIOR: receipt preview =====
                                         Connect the existing order receipt preview here. On click this page fires
                                         $(document).trigger('ju:order-settings:preview', [currentValues]) with the values on screen
                                         (even before Save). Bind that event, or replace this button's click. --} }
                                    <button type="button" class="jos-btn" id="jos-preview"><i class="fa fa-eye mr-1"></i> Preview receipt</button>
                                @endif
                                @if($ck === 'columns')<span class="jos-cnt" data-count-label="print_columns"></span>@endif
                            </div>

                            @if (!empty($c['soon']) || empty($grouped[$ck]))
                                <div class="jos-empty"><i class="fa {{ $c['icon'] ?? 'fa-cog' }}"></i><b>Coming soon</b><small>Settings for this section will be added here.</small></div>
                            @else
                                @foreach ($grouped[$ck] as $section => $fields)
                                    <div class="jos-sec">
                                        @if($section)<h4>{{ $section }}</h4>@endif
                                        @foreach ($fields as $key => $f)
                                            @include('vendors.orders.settings.field', ['key' => $key, 'f' => $f, 'val' => $settings[$key] ?? ($f['default'] ?? null)])
                                        @endforeach
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    @endforeach
                </section>
            ===== end of OLD v11 panels ===== --}}
            {{-- ===================== NEW ADDITION (v12): panels with live receipt preview, dropdown sections and Logo and branding ===================== --}}
            @php
                $jrcBr = optional(optional(auth()->user())->shopbranch);
                $grouped = [];   // v12: fields with 'page' => false are saved from the order form, not shown here
                foreach ($schema as $k => $f) {
                    if (($f['page'] ?? true) === false) continue;
                    $grouped[$f['category'] ?? 'rules'][$f['section'] ?? ''][$k] = $f;
                }
                $accOpen = true;
            @endphp
            {{-- NEW ADDITION (myapp10): shop details fallback to config/shop.php --}}
            @php $jrcShopJs = ['name' => $jrcBr->branch_name ?? $jrcBr->name ?? config('shop.name', 'Your shop name'), 'addr' => $jrcBr->address ?? config('shop.address', 'Shop address'), 'phone' => $jrcBr->mobile_no ?? config('shop.mobile', ''), 'gst' => $jrcBr->gst_num ?? config('shop.gst_num', '')]; @endphp
            <script>window.JOS_SHOP = {!! json_encode($jrcShopJs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!};</script>
            <div class="jos-col">
                @if (count($jrcLocalKeys))
                    {{-- NEW ADDITION (v12.1): backend config is still v11 -> branding is kept in this browser until backend_new is copied --}}
                    <div class="jos-old-be"><i class="fa fa-info-circle"></i> Logo and branding is saved in this browser for now. To save it for all users, copy the files from <b>backend_new</b> and run <code>php artisan config:clear</code>.</div>
                @endif
                <section class="jos-main">
                    @foreach ($categories as $ck => $c)
                        <div class="jos-panel" data-panel="{{ $ck }}" @if($ck !== $firstCat) hidden @endif>
                            <div class="jos-h">
                                <div><h3>{{ $c['label'] }}</h3><p>{{ $c['help'] ?? '' }}</p></div>
                                @if(!empty($c['preview']))
                                    {{-- HOOK FOR SENIOR (same as v11): the click also fires $(document).trigger('ju:order-settings:preview', [values]).
                                         If you bind it and call e.preventDefault(), the built-in preview below does not open. --}}
                                    <button type="button" class="jos-btn jos-preview-btn" @if($ck === 'format') id="jos-preview" @endif><i class="fa fa-eye mr-1"></i> Preview receipt</button>
                                @endif
                            </div>

                            @if (!empty($c['soon']) || empty($grouped[$ck]))
                                <div class="jos-empty"><i class="fa {{ $c['icon'] ?? 'fa-cog' }}"></i><b>Coming soon</b><small>Settings for this section will be added here.</small></div>
                            @else
                                @if(!empty($c['preview']))<div class="jos-fw"><div class="jos-fw-l">@endif

                                @if ($ck === 'logo')
                                    @include('vendors.orders.settings.branding', ['fields' => $grouped['logo']['']])
                                @else
                                    @foreach ($grouped[$ck] as $section => $fields)
                                        @php $drop = collect($fields)->contains(fn ($f) => !empty($f['dropdown'])); @endphp
                                        @if ($drop)
                                            @php $first = collect($fields)->first(); $isCols = array_key_exists('print_columns', $fields); @endphp
                                            <div class="jos-acc {{ $accOpen ? 'open' : '' }}">
                                                <button type="button" class="jos-acc-h" aria-expanded="{{ $accOpen ? 'true' : 'false' }}">
                                                    <span class="jos-acc-i"><i class="fa {{ $isCols ? 'fa-columns' : 'fa-file-alt' }}"></i></span>
                                                    <span class="jos-acc-t"><b>{{ $section }}</b><small @if($isCols) data-count-label="print_columns" @endif>{{ $isCols ? '' : 'Title, header, remark, payment, signature' }}</small></span>
                                                    <i class="fa fa-chevron-down jos-acc-c"></i>
                                                </button>
                                                <div class="jos-acc-b">
                                                    @foreach ($fields as $key => $f)
                                                        @include('vendors.orders.settings.field', ['key' => $key, 'f' => $f, 'val' => $settings[$key] ?? ($f['default'] ?? null), 'mpinIsSet' => $mpinIsSet ?? false])
                                                    @endforeach
                                                </div>
                                            </div>
                                            @php $accOpen = false; @endphp
                                        @else
                                            <div class="jos-sec">
                                                @if($section)<h4>{{ $section }}</h4>@endif
                                                {{-- NEW ADDITION (myapp10): Calculation snapshot note --}}
                                                @if($section === 'Calculation')
                                                    <p class="small text-muted mb-2" style="font-weight:600;">Changes apply to new orders only; saved orders keep their own calculation.</p>
                                                @endif
                                                @foreach ($fields as $key => $f)
                                                    @include('vendors.orders.settings.field', ['key' => $key, 'f' => $f, 'val' => $settings[$key] ?? ($f['default'] ?? null), 'mpinIsSet' => $mpinIsSet ?? false])
                                                @endforeach
                                            </div>
                                        @endif
                                    @endforeach
                                @endif

                                @if(!empty($c['preview']))</div>
                                    <button type="button" class="jos-live" aria-label="Open receipt preview"><span class="jos-live-t">Live preview</span><span class="jos-live-w"><span class="jos-live-in"></span></span><span class="jos-live-o"><i class="fa fa-search-plus"></i> Click to open</span></button>
                                </div>@endif
                            @endif
                        </div>
                    @endforeach
                </section>
                <div class="jos-bar" id="jos-bar">
                    <span id="jos-bar-t">All changes saved</span>
                    <button type="button" class="jos-disc" id="jos-discard">Discard</button>
                    <button type="button" class="jos-save" id="jos-save"><i class="fa fa-save mr-1"></i> Save settings</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('javascript')
    {{-- NEW ADDITION (v12): receipt preview popup + sample receipt renderer --}}
    <div class="jos-pv" id="jos-pv" hidden>
        <div class="jos-pv-box">
            <div class="jos-pv-bar"><b>Receipt preview</b><span class="jos-pv-zm"><button type="button" data-z="page" class="on">Full page</button><button type="button" data-z="width">Zoom in</button></span><button type="button" class="jos-pv-x" aria-label="Close">✕</button></div>
            <div class="jos-pv-wrap"><div class="jos-pv-in"></div></div>
            <p class="jos-pv-note">Sample order. The real receipt uses these settings after you press Save settings.</p>
        </div>
    </div>
    @include('vendors.orders.settings.preview')
    @include('vendors.orders.settings.js')
@endsection
