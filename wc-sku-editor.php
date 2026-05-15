<?php
/*
Plugin Name: WooCommerce SKU Editor
Description: AJAX-редактор SKU товаров по категории
Version: 1.0
*/

if ( ! defined( 'ABSPATH' ) ) exit;

class WC_SKU_Editor {

    public function __construct() {
        add_action( 'admin_menu', [$this, 'add_menu'] );
        add_action( 'admin_enqueue_scripts', [$this, 'scripts'] );
        add_action( 'wp_ajax_update_sku', [$this, 'ajax_update_sku'] );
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
            'nonce'   => wp_create_nonce('sku_editor_nonce')
        ]);
    }

    public function page() {
        $categories = get_terms([
            'taxonomy' => 'product_cat',
            'hide_empty' => false
        ]);

        $selected = isset($_GET['cat']) ? intval($_GET['cat']) : 0;
        ?>
        <div class="wrap">
            <h1>Редактор SKU</h1>

            <form method="get">
                <input type="hidden" name="page" value="wc-sku-editor">
                <select name="cat" onchange="this.form.submit()">
                    <option value="">Выберите категорию</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat->term_id ?>" <?= selected($selected, $cat->term_id) ?>>
                            <?= esc_html($cat->name) ?>
                        </option>
                    <?php endforeach; ?>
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
                            'post_type' => 'product',
                            'numberposts' => -1,
                            'tax_query' => [[
                                'taxonomy' => 'product_cat',
                                'field'    => 'term_id',
                                'terms'    => $selected
                            ]]
                        ]);

                        foreach ($products as $post):
                            $product = wc_get_product($post->ID);
                        ?>
                        <tr data-id="<?= $post->ID ?>">
                            <td><?= $product->get_image([50,50]) ?></td>
                            <td>
                                <a href="<?= get_permalink($post->ID) ?>" target="_blank">
                                    <?= esc_html($product->get_name()) ?>
                                </a>
                                <a href="<?= get_edit_post_link($post->ID) ?>" target="_blank" style="margin-left:10px;">
                                    Редактировать
                                </a>
                            </td>
                            <td>
                                <input type="text" class="sku-input" value="<?= esc_attr($product->get_sku()) ?>">
                            </td>
                            <td>
                                <button class="button update-sku">Сохранить</button>
                                <span class="status" style="margin-left:10px;"></span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php
    }

    public function ajax_update_sku() {
        check_ajax_referer('sku_editor_nonce');

        $product_id = intval($_POST['product_id']);
        $sku = sanitize_text_field($_POST['sku']);

        $product = wc_get_product($product_id);

        if (!$product) {
            wp_send_json_error();
        }

        try {
            $product->set_sku($sku);
            $product->save();
            wp_send_json_success();
        } catch (Exception $e) {
            wp_send_json_error();
        }
    }
}

new WC_SKU_Editor();
