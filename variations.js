/* WooCommerce supplies the same variation events for inline and Ajax-loaded data. */
(function ($) {
    'use strict';
    $(document).on('show_variation hide_variation reset_data', '.variations_form', function (event, variation, purchasable) {
        var id = this.getAttribute('data-product_id');
        if (!id || !/^\d+$/.test(id)) return;
        var badge = this.closest('.product')?.querySelector('[data-ugl-product="' + id + '"]');
        if (!badge) return;
        var ready = event.type === 'show_variation' && !!variation && variation.ugl_ready === true && purchasable !== false;
        badge.hidden = !ready;
        badge.style.display = ready ? '' : 'none';
    });
})(jQuery);
