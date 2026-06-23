<?php
/*
Plugin Name: WooCommerce SKU Editor
Description: AJAX-редактор SKU товаров по категории
Version: 1.2
*/

if ( ! defined( 'ABSPATH' ) ) exit;

class WC_SKU_Editor {

    public function __construct() {
        add_action( 'admin_menu', [$this, 'add_menu'] );
        add_action( 'admin_enqueue_scripts', [$this, 'scripts'] );
        add_action( 'wp_ajax_update_sku',        [$this, 'ajax_update_sku'] );
        add_action( 'wp_ajax_sync_sku_by_slug',  [$this, 'ajax_sync_sku_by_slug'] );
    }

    public function add_menu() {
        add_menu_page(
            'SKU Editor',
            'SKU Editor',
            'manage_woocommerce',
            'wc-sku-editor',
            [$this, 'page'],
            'dashicons-edit'
        );
    }

    public function scripts( $hook ) {
        if ( $hook !== 'toplevel_page_wc-sku-editor' ) return;

        wp_enqueue_script(
            'wc-sku-editor',
            plugin_dir_url(__FILE__) . 'js/admin.js',
            ['jquery'],
            null,
            true
        );

        wp_localize_script('wc-sku-editor', 'skuEditor', [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('sku_editor_nonce'),
        ]);
    }

    public function page() {
        $selected = isset($_GET['cat']) ? intval($_GET['cat']) : 0;

        $all_terms       = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'name']);
        $terms_by_parent = [];
        foreach ($all_terms as $term) {
            $terms_by_parent[$term->parent][] = $term;
        }
        ?>
        <div class="wrap">
            <h1>Редактор SKU</h1>

            <form method="get" style="margin-bottom:15px;">
                <input type="hidden" name="page" value="wc-sku-editor">
                <select name="cat" onchange="this.form.submit()">
                    <option value="">Выберите категорию</option>
                    <?php $this->render_category_options(0, 0, $selected, $terms_by_parent); ?>
                </select>
            </form>

            <?php if ($selected): ?>
                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th>Фото</th>
                            <th>Название</th>
                            <th>SKU</th>
                            <th>Действие</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $products = get_posts([
                            'post_type'   => 'product',
                            'numberposts' => -1,
                            'tax_query'   => [[
                                'taxonomy' => 'product_cat',
                                'field'    => 'term_id',
                                'terms'    => $selected,
                            ]],
                        ]);

                        foreach ($products as $post):
                            $product = wc_get_product($post->ID);
                        ?>
                        <tr data-id="<?= $post->ID ?>" data-slug="<?= esc_attr($post->post_name) ?>">
                            <td><?= $product->get_image([50, 50]) ?></td>
                            <td>
                                <a href="<?= get_permalink($post->ID) ?>" target="_blank">
                                    <?= esc_html($product->get_name()) ?>
                                </a>
                                <a href="<?= get_edit_post_link($post->ID) ?>" target="_blank" style="margin-left:10px;">
                                    Редактировать
                                </a>
                                <br><small style="color:#999;"><?= esc_html($post->post_name) ?></small>
                            </td>
                            <td>
                                <input type="text" class="sku-input" value="<?= esc_attr($product->get_sku()) ?>">
                            </td>
                            <td>
                                <button class="button update-sku">Сохранить</button>
                                <button class="button sync-sku-by-slug" style="margin-left:5px;">Синхр. по slug</button>
                                <span class="status" style="margin-left:10px;display:block;margin-top:4px;"></span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php
    }

    private function render_category_options( $parent, $depth, $selected, $terms_by_parent ) {
        if ( empty($terms_by_parent[$parent]) ) return;
        foreach ( $terms_by_parent[$parent] as $term ) {
            $indent = str_repeat('— ', $depth);
            printf(
                '<option value="%d" %s>%s%s</option>',
                $term->term_id,
                selected($selected, $term->term_id, false),
                esc_html($indent),
                esc_html($term->name)
            );
            $this->render_category_options($term->term_id, $depth + 1, $selected, $terms_by_parent);
        }
    }

    // -------------------------------------------------------------------------
    // AJAX: сохранить SKU на текущем сайте + синхронизация по старому SKU
    // -------------------------------------------------------------------------

    public function ajax_update_sku() {
        check_ajax_referer('sku_editor_nonce');

        $product_id = intval($_POST['product_id']);
        $sku        = sanitize_text_field($_POST['sku']);

        $product = wc_get_product($product_id);
        if (!$product) {
            wp_send_json_error(['message' => 'Товар не найден']);
        }

        $old_sku = $product->get_sku();

        try {
            $product->set_sku($sku);
            $product->save();
        } catch (Exception $e) {
            wp_send_json_error(['message' => $e->getMessage()]);
        }

        if (is_multisite() && $old_sku !== $sku) {
            $this->sync_sku_to_all_sites($old_sku, $sku);
        }

        wp_send_json_success();
    }

    // -------------------------------------------------------------------------
    // AJAX: синхронизировать SKU на все сайты по slug товара
    // -------------------------------------------------------------------------

    public function ajax_sync_sku_by_slug() {
        check_ajax_referer('sku_editor_nonce');

        $product_id = intval($_POST['product_id']);
        $sku        = sanitize_text_field($_POST['sku']);

        $post = get_post($product_id);
        if (!$post) {
            wp_send_json_error(['message' => 'Товар не найден']);
        }

        $slug    = $post->post_name;
        $ok      = 0;
        $errors  = [];

        foreach (get_sites(['number' => 0]) as $site) {
            switch_to_blog($site->blog_id);

            $site_info = get_blog_details($site->blog_id);
            $domain    = $site_info ? $site_info->domain : "Сайт {$site->blog_id}";

            $posts = get_posts([
                'name'        => $slug,
                'post_type'   => 'product',
                'post_status' => 'any',
                'numberposts' => 1,
            ]);

            if (!empty($posts)) {
                $product = wc_get_product($posts[0]->ID);
                if ($product) {
                    try {
                        $product->set_sku($sku);
                        $product->save();
                        $ok++;
                    } catch (Exception $e) {
                        $errors[] = $domain . ': ' . $e->getMessage();
                    }
                }
            } else {
                $errors[] = $domain . ': не найден';
            }

            restore_current_blog();
        }

        $total = count(get_sites(['number' => 0]));

        wp_send_json_success([
            'ok'     => $ok,
            'total'  => $total,
            'errors' => $errors,
        ]);
    }

    // -------------------------------------------------------------------------
    // Синхронизация SKU на все сайты по старому SKU
    // -------------------------------------------------------------------------

    private function sync_sku_to_all_sites($old_sku, $new_sku) {
        if (empty($old_sku)) {
            return;
        }

        $current_site_id = get_current_blog_id();

        foreach (get_sites(['number' => 0]) as $site) {
            if ((int)$site->blog_id === $current_site_id) {
                continue;
            }

            switch_to_blog($site->blog_id);

            $product_id = wc_get_product_id_by_sku($old_sku);
            if ($product_id) {
                $product = wc_get_product($product_id);
                if ($product) {
                    try {
                        $product->set_sku($new_sku);
                        $product->save();
                    } catch (Exception $e) {
                        // SKU занят на этом сайте — пропускаем
                    }
                }
            }

            restore_current_blog();
        }
    }
}

new WC_SKU_Editor();
