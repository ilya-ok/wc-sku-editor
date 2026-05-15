jQuery(function ($) {

    $('.update-sku').on('click', function (e) {
        e.preventDefault();

        let row = $(this).closest('tr');
        let productId = row.data('id');
        let sku = row.find('.sku-input').val();
        let status = row.find('.status');

        status.text('...');

        $.post(skuEditor.ajaxurl, {
            action: 'update_sku',
            product_id: productId,
            sku: sku,
            _ajax_nonce: skuEditor.nonce
        })
        .done(function (response) {
            if (response.success) {
                status.text('Выполнено!').css('color', 'green');
            } else {
                status.text('Ошибка').css('color', 'red');
            }
        })
        .fail(function () {
            status.text('Ошибка').css('color', 'red');
        });
    });

});
