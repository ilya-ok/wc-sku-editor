# CLAUDE.md — WooCommerce SKU Editor

**Плагин:** WooCommerce SKU Editor | **Версия:** 1.0  
**Локация:** `wp-content/plugins/wc-sku-editor/`

---

## Назначение

Редактор SKU товаров прямо в админке — без захода в карточку товара. Выбираешь категорию, видишь список товаров с фото и текущим SKU, меняешь и сохраняешь через AJAX.

---

## Структура

```
wc-sku-editor.php    ← единственный PHP-файл, класс WC_SKU_Editor
js/
    admin.js         ← AJAX: отправляет новый SKU при клике "Сохранить"
```

---

## Как работает

1. Меню **SKU Editor** появляется в главном меню админки (capability: `manage_woocommerce`)
2. Выбор категории через `<select>` → GET-параметр `?cat=ID` → перезагрузка страницы
3. Список товаров категории выводится таблицей (фото + название + поле SKU + кнопка)
4. Клик **Сохранить** → `wp_ajax_update_sku` → `$product->set_sku() + $product->save()`
5. Ответ: `wp_send_json_success()` или `wp_send_json_error()`

---

## Безопасность

- AJAX-запрос проверяется через `check_ajax_referer('sku_editor_nonce')`
- Nonce создаётся при `wp_localize_script` и передаётся в `skuEditor.nonce`
- `$product_id` приводится через `intval()`, SKU — через `sanitize_text_field()`
- Если SKU не уникален, WooCommerce бросает `Exception` — перехватывается и возвращается ошибка

---

## JS-объект

```js
skuEditor.ajaxurl   // admin-ajax.php
skuEditor.nonce     // для check_ajax_referer
```
