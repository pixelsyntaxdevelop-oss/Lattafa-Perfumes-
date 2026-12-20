<?php
defined('ABSPATH') || exit;
add_action('after_setup_theme', function () {
    add_theme_support('woocommerce');
    add_editor_style('style.css');
});
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('lattafa-concept', get_stylesheet_uri(), [], wp_get_theme()->get('Version'));
    wp_add_inline_style('lattafa-concept', ':root{--lc-hero-image:url(' . esc_url(get_theme_file_uri('assets/hero.webp')) . ')}');
});
add_filter('woocommerce_product_get_price_html', function ($html, $product) {
    return $product->get_price() === '' ? '<span class="lc-product-notice">[CLIENT TO PROVIDE]</span>' : $html;
}, 10, 2);
