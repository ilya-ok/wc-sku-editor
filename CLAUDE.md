# CLAUDE.md — WooCommerce SKU Editor

**Плагин:** WooCommerce SKU Editor | **Версия:** 1.2  
**Локация:** `wp-content/plugins/wc-sku-editor/`

---

## Назначение

Редактор SKU товаров прямо в админке — без захода в карточку товара. Выбираешь категорию из иерархического списка, видишь список товаров с фото, slug и текущим SKU, меняешь и сохраняешь через AJAX.

---

## Структура

```
wc-sku-editor.php    ← единственный PHP-файл, класс WC_SKU_Editor
js/
    admin.js         ← AJAX: кнопки «Сохранить» и «Синхр. по slug»
```

---

## Как работает

1. Меню **SKU Editor** появляется в главном меню админки (capability: `manage_woocommerce`)
2. Выбор категории через иерархический `<select>` (с отступами `— `) → GET `?cat=ID` → перезагрузка
3. Список товаров: фото + название + slug + поле SKU + две кнопки
4. **Сохранить** → `wp_ajax_update_sku` → сохраняет SKU на текущем сайте, затем синхронизирует на остальные сайты мультисайта по **старому SKU**
5. **Синхр. по slug** → `wp_ajax_sync_sku_by_slug` → находит товар по slug на **каждом сайте** и устанавливает SKU из поля; возвращает счётчик `Обновлено: N/total`

---

## AJAX-действия

| action | Метод | Описание |
|--------|-------|----------|
| `update_sku` | `ajax_update_sku()` | Сохраняет SKU на текущем сайте + синхронизирует по старому SKU |
| `sync_sku_by_slug` | `ajax_sync_sku_by_slug()` | Находит товар по slug на всех сайтах, устанавливает новый SKU |

### Ответ `sync_sku_by_slug`
```json
{ "success": true, "data": { "ok": 3, "total": 4, "errors": ["domain.ru: не найден"] } }
```

---

## Синхронизация в мультисайте

**Кнопка «Сохранить»** использует `sync_sku_to_all_sites(old_sku, new_sku)`:
- Берёт старый SKU перед изменением
- Перебирает все сайты через `get_sites()`
- На каждом ищет товар через `wc_get_product_id_by_sku($old_sku)`
- Устанавливает новый SKU; если SKU занят на сайте — молча пропускает

**Кнопка «Синхр. по slug»** использует `ajax_sync_sku_by_slug()`:
- Берёт `post_name` товара с текущего сайта
- На каждом сайте ищет товар через `get_posts(['name' => $slug, 'post_type' => 'product'])`
- Нужна когда SKU уже разошлись между сайтами (старый SKU для поиска недоступен)

---

## Иерархический список категорий

`render_category_options($parent, $depth, $selected, $terms_by_parent)` — рекурсивный метод.  
Категории группируются по `$term->parent` в `$terms_by_parent[]` перед рендером.  
Отступ: `str_repeat('— ', $depth)`.

---

## Безопасность

- AJAX-запросы проверяются через `check_ajax_referer('sku_editor_nonce')`
- Nonce создаётся при `wp_localize_script`, передаётся в `skuEditor.nonce`
- `$product_id` → `intval()`, SKU → `sanitize_text_field()`, slug → `sanitize_title()`
- Если SKU не уникален, WooCommerce бросает `Exception` — перехватывается, возвращается ошибка

---

## JS-объект

```js
skuEditor.ajaxurl   // admin-ajax.php
skuEditor.nonce     // для check_ajax_referer
```
