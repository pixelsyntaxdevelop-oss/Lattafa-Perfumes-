<?php
/**
 * Plugin Name: Lattafa Concept Core
 * Description: Private catalogue import foundation.
 * Version: 0.3.0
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

// Native product search and deliberately non-transactional concept bag.
add_shortcode('lc_product_search', function () {
    return '<form class="lc-search" role="search" method="get" action="' . esc_url(home_url('/')) . '"><label class="screen-reader-text" for="lc-search">Search fragrances</label><input id="lc-search" type="search" name="s" placeholder="Search fragrances" value="' . esc_attr(get_search_query(false)) . '"><input type="hidden" name="post_type" value="product"><button type="submit">Search</button></form>';
});
function lc_demo_product_button($product = null) {
    if (!is_object($product) || !is_a($product, 'WC_Product') || $product->get_status() !== 'publish' || strpos($product->get_sku(), 'LC-') !== 0) return '';
    return '<button type="button" class="lc-demo-add" data-lc-id="' . esc_attr((string) $product->get_id()) . '" data-lc-name="' . esc_attr($product->get_name()) . '" data-lc-url="' . esc_url($product->get_permalink()) . '">Add to preview bag</button>';
}
add_action('woocommerce_after_shop_loop_item', function () { global $product; echo lc_demo_product_button($product); }, 20);
add_action('woocommerce_single_product_summary', function () { global $product; echo lc_demo_product_button($product); }, 35);
add_filter('render_block_woocommerce/product-button', function ($content, $block, $instance) {
    if (!function_exists('wc_get_product')) return $content;
    $id = $instance->context['postId'] ?? 0;
    if (!$id && is_singular('product')) $id = get_queried_object_id();
    return $content . lc_demo_product_button($id ? wc_get_product($id) : null);
}, 10, 3);
add_shortcode('lc_preview_bag', function () {
    return '<div class="lc-bag" data-lc-demo-page="bag" data-shop="' . esc_url(wc_get_page_permalink('shop')) . '" data-checkout="' . esc_url(home_url('/preview-checkout/')) . '"><p>Loading preview bag…</p></div><noscript>JavaScript is required to use the preview bag. No order or payment is processed.</noscript>';
});
add_shortcode('lc_preview_checkout', function () {
    return '<div class="lc-bag" data-lc-demo-page="checkout" data-bag="' . esc_url(home_url('/preview-bag/')) . '"><p>Loading preview summary…</p></div><noscript>JavaScript is required to use the preview summary.</noscript>';
});
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_script('lc-demo-bag', plugins_url('assets/demo-bag.js', __FILE__), [], '0.3.0', true);
    wp_enqueue_style('lc-demo-bag', plugins_url('assets/demo-bag.css', __FILE__), [], '0.3.0');
});
