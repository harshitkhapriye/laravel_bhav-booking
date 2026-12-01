{{-- NEW ADDITION (v11): order settings for JS -> window.JU_ORDER_SET (used by the board and the create / edit page).
     Safe if the OrderSetting model / table is not there yet: then JS uses its own defaults. --}}
@php
    try {
        $juOrderSet = class_exists(\App\Models\OrderSetting::class) ? \App\Models\OrderSetting::forShop() : [];
    } catch (\Throwable $e) {
        $juOrderSet = [];
    }
@endphp
<script>window.JU_ORDER_SET = @json((object) $juOrderSet);</script>
