<?php
/**
 * Plugin Name: Lattafa Concept Core
 * Description: Private catalogue import foundation.
 * Version: 0.2.0
 * Text Domain: lattafa-concept-core
 */
defined('ABSPATH') || exit;
add_action('init', function () {
    register_post_type('lc_editorial', [
        'label' => __('Editorial', 'lattafa-concept-core'),
        'public' => false, 'show_ui' => true, 'show_in_rest' => true,
        'supports' => ['title', 'editor', 'thumbnail']
    ]);
    foreach (['_lc_source', '_lc_size', '_lc_family', '_lc_notes', '_lc_ar_status'] as $key) {
        register_post_meta('product', $key, [
            'type' => 'string', 'single' => true, 'show_in_rest' => false,
            'sanitize_callback' => 'sanitize_text_field',
            'auth_callback' => function () { return current_user_can('edit_products'); }
        ]);
    }
});
if (defined('WP_CLI') && WP_CLI) {
    WP_CLI::add_command('lattafa import', function ($args, $assoc_args) {
        if (!class_exists('WC_Product_Simple')) WP_CLI::error('WooCommerce must be active.');
        $path = $assoc_args['file'] ?? '/data/products.json';
        if (!is_readable($path)) WP_CLI::error('Cannot read dataset.');
        $records = json_decode(file_get_contents($path), true);
        if (!is_array($records) || !array_is_list($records)) WP_CLI::error('Expected a JSON list.');
        $seen = [];
        foreach ($records as $row) {
            if (!is_array($row) || empty($row['slug']) || empty($row['name']) || !preg_match('/^[a-z0-9-]+$/', $row['slug']) || isset($seen[$row['slug']]) || !in_array($row['category'] ?? '', ['Men','Women','Unisex'], true) || !filter_var($row['source'] ?? '', FILTER_VALIDATE_URL) || !is_array($row['notes'] ?? null)) WP_CLI::error('Invalid or duplicate record.');
            $seen[$row['slug']] = true;
        }
        if (isset($assoc_args['dry-run'])) { WP_CLI::success(count($records).' valid records; no writes.'); return; }
        foreach ($records as $row) {
            $sku = 'LC-' . $row['slug'];
            $id = wc_get_product_id_by_sku($sku);
            $product = $id ? wc_get_product($id) : new WC_Product_Simple();
            if (!$product || !$product->is_type('simple')) WP_CLI::error('SKU collision: '.$sku);
            $product->set_name(sanitize_text_field($row['name']));
            $product->set_slug($row['slug']);
            $product->set_sku($sku);
            $product->set_status('draft');
            $product->set_reviews_allowed(false);
            $product->set_regular_price('');
            $product->set_description('[CLIENT TO PROVIDE]');
            $term = term_exists($row['category'], 'product_cat');
            if (!$term) $term = wp_insert_term($row['category'], 'product_cat');
            if (is_wp_error($term)) WP_CLI::error($term->get_error_message());
            $product->set_category_ids([(int)(is_array($term) ? $term['term_id'] : $term)]);
            $product->update_meta_data('_lc_source', esc_url_raw($row['source']));
            $product->update_meta_data('_lc_size', sanitize_text_field($row['size'] ?? ''));
            $product->update_meta_data('_lc_family', sanitize_text_field($row['family'] ?? ''));
            $product->update_meta_data('_lc_notes', sanitize_text_field(implode(', ', $row['notes'])));
            $product->update_meta_data('_lc_ar_status', '[ترجمة مطلوبة]');
            $product->save();
        }
        WP_CLI::success(count($records).' draft products imported/updated.');
    });
}

// This private concept must never accept live transactions or fabricate availability.
add_filter('woocommerce_is_purchasable', '__return_false', 99);
add_filter('woocommerce_variation_is_purchasable', '__return_false', 99);
add_filter('woocommerce_product_get_reviews_allowed', '__return_false', 99);
add_filter('woocommerce_product_tabs', function ($tabs) { unset($tabs['reviews']); return $tabs; }, 99);
add_filter('woocommerce_get_availability_text', function () { return '[CLIENT TO PROVIDE]'; }, 99);
add_filter('woocommerce_structured_data_product', function ($markup) {
    unset($markup['offers'], $markup['aggregateRating'], $markup['review']);
    return $markup;
}, 99);
add_filter('wp_robots', function ($robots) { $robots['noindex'] = true; $robots['nofollow'] = true; return $robots; });
