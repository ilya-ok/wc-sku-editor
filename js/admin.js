jQuery(function ($) {

    // Сохранить SKU на текущем сайте (+ синхронизация по старому SKU)
    $(document).on('click', '.update-sku', function (e) {
        e.preventDefault();

        var row    = $(this).closest('tr');
        var status = row.find('.status');

        status.text('...').css('color', '');

        $.post(skuEditor.ajaxurl, {
            action:      'update_sku',
            product_id:  row.data('id'),
            sku:         row.find('.sku-input').val(),
            _ajax_nonce: skuEditor.nonce
        })
        .done(function (response) {
            if (response.success) {
                status.text('Сохранено').css('color', 'green');
            } else {
                var msg = response.data && response.data.message ? response.data.message : 'Ошибка';
                status.text(msg).css('color', 'red');
            }
        })
        .fail(function () {
            status.text('Ошибка соединения').css('color', 'red');
        });
    });

    // Синхронизировать SKU по slug на все города
    $(document).on('click', '.sync-sku-by-slug', function (e) {
        e.preventDefault();

        var row    = $(this).closest('tr');
        var status = row.find('.status');

        status.text('Синхронизирую...').css('color', '');

        $.post(skuEditor.ajaxurl, {
            action:      'sync_sku_by_slug',
            product_id:  row.data('id'),
            sku:         row.find('.sku-input').val(),
            _ajax_nonce: skuEditor.nonce
        })
        .done(function (response) {
            if (response.success) {
                var d = response.data;
                var text = 'Обновлено: ' + d.ok + '/' + d.total;
                if (d.errors && d.errors.length) {
                    text += ' | ' + d.errors.join('; ');
                    status.text(text).css('color', 'orange');
                } else {
                    status.text(text).css('color', 'green');
                }
            } else {
                var msg = response.data && response.data.message ? response.data.message : 'Ошибка';
                status.text(msg).css('color', 'red');
            }
        })
        .fail(function () {
            status.text('Ошибка соединения').css('color', 'red');
        });
    });

});
