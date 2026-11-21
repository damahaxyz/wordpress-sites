/* Local fork of StoreApps Auto Apply Coupons 1.1.0, GPLv2+. */
jQuery(function ($) {
    $('.sa_aacscwc-coupon-search').not('.enhanced').each(function () {
        var field = $(this);
        field.selectWoo({
            multiple: true,
            allowClear: true,
            placeholder: field.data('placeholder'),
            minimumInputLength: 1,
            width: 'resolve',
            ajax: {
                url: wc_enhanced_select_params.ajax_url,
                dataType: 'json', delay: 250,
                data: function (params) {
                    return { term: params.term, action: field.data('action'), security: field.data('security') };
                },
                processResults: function (data) {
                    return { results: Object.keys(data || {}).map(function (id) { return { id: id, text: data[id] }; }) };
                }
            }
        }).addClass('enhanced');
    });
});
