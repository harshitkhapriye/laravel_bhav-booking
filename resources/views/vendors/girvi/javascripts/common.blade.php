@php
    $todayRates = \App\Models\DailyRate::getTodayRates();
    $rateUnitGrams = (int) config('bhav.rate_unit_grams', 10);
    $goldRate = (float) ($todayRates['GOLD']['rate'] ?? config('bhav.default_rates.GOLD', 165000));
    $silverRate = (float) ($todayRates['SILVER']['rate'] ?? config('bhav.default_rates.SILVER', 1800));
    $maxRate = (float) config('bhav.max_rate', 9999999.99);
    $fineFormula = \App\Models\OrderSetting::get('fine_formula', 'tunch_wastage');
@endphp
<script>
    (function (global) {
        var GOLD_BASE_RATE = {{ $goldRate }};
        var SILVER_BASE_RATE = {{ $silverRate }};
        var RATE_UNIT_GRAMS = {{ $rateUnitGrams > 0 ? $rateUnitGrams : 10 }};
        var MAX_RATE = {{ $maxRate }};

        global.fineCalculationMethod = @json($fineFormula);

        global.getMetalRates = function (metal, karat) {
            var m = String(metal || 'gold').toLowerCase();
            var baseRate = (m === 'silver' || m === '2') ? SILVER_BASE_RATE : GOLD_BASE_RATE;
            var title = (m === 'silver' || m === '2') ? 'Silver' : 'Gold';

            return {
                metal: m,
                karat: karat || (m === 'silver' ? '999' : '22K'),
                sell_rate: baseRate,
                purchase_rate: baseRate,
                unit: RATE_UNIT_GRAMS,
                min: 1,
                max: MAX_RATE,
                title: title
            };
        };

        global.getMetalRateUnit = function (metal, karat) {
            var info = global.getMetalRates(metal, karat);
            return info && info.unit ? parseFloat(info.unit) : RATE_UNIT_GRAMS;
        };

        global.getMetalRateForPurpose = function (metal, karat, purpose) {
            var info = global.getMetalRates(metal, karat);
            if (!info) return 0;
            return String(purpose || 'sell').toLowerCase() === 'purchase'
                ? (parseFloat(info.purchase_rate) || 0)
                : (parseFloat(info.sell_rate) || 0);
        };

        global.convertMetalRate = function (metal, karat, rawRate) {
            var unit = global.getMetalRateUnit(metal, karat) || RATE_UNIT_GRAMS;
            var rate = parseFloat(rawRate) || 0;
            return unit > 0 ? (rate / unit) : rate;
        };

        global.checkRateLimit = function (metalCode, rate, karat, typeOfRate) {
            var val = parseFloat(rate);
            var isSilver = (String(metalCode) === '2' || String(metalCode).toLowerCase() === 'silver');
            var title = isSilver ? 'Silver' : 'Gold';

            if (isNaN(val) || val < 0) {
                return { valid: false, min: 0, max: MAX_RATE, title: title, msg: title + ' rate cannot be negative.' };
            }
            if (val > MAX_RATE) {
                return { valid: false, min: 0, max: MAX_RATE, title: title, msg: title + ' rate exceeds maximum allowed limit.' };
            }
            return { valid: true, min: 0, max: MAX_RATE, title: title, msg: '' };
        };
    })(window);
</script>
