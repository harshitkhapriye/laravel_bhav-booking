(function ($) {
    if (!$ || !$.fn) {
        return;
    }

    if (!$.fn.smartDataTableDestroy) {
        $.fn.smartDataTableDestroy = function () {
            return this;
        };
    }

    if (!$.fn.smartDataTableRedraw) {
        $.fn.smartDataTableRedraw = function () {
            return this;
        };
    }
})(window.jQuery);
