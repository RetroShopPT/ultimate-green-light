<?php
/**
 * Plugin Name: Ultimate Green Light
 * Description: Shows an automatic stock indicator only on the physical products you select.
 * Version: 1.2.0
 * Author: UltimateMiSTer
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Text Domain: ultimate-green-light
 */
namespace UltimateMiSTer\GreenLight;
defined( 'ABSPATH' ) || exit;

const MODE_OPTION = 'ultimatemister_green_light_mode';
const PRODUCT_KEY = '_ugl_enabled';

function product_selected( $id ) {
    $value = get_post_meta( $id, PRODUCT_KEY, true );
    if ( '' !== $value ) { return 'yes' === $value; }
    // Read-only fallback for the historical pilot, never enable arbitrary products on another site.
    if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'ultimatemister.com', 'www.ultimatemister.com' ), true ) ) { return false; }
    $p = wc_get_product( $id );
    return $p && 'LAGGY' === $p->get_sku() && 'mister-laggy' === $p->get_slug();
}

function in_scope( $id ) {
    $mode = get_option( MODE_OPTION, 'pilot' );
    return 'off' !== $mode && product_selected( $id );
}

function editor() {
    global $product_object;
    if ( ! $product_object instanceof \WC_Product ) { return; }
    woocommerce_wp_checkbox( array( 'id' => 'ugl_product_enabled', 'label' => 'Show Ultimate Green Light',
        'value' => product_selected( $product_object->get_id() ) ? 'yes' : 'no',
        'description' => 'Show the green notice on this product only while physical stock is available.' ) );
    wp_nonce_field( 'ugl_product_' . $product_object->get_id(), 'ugl_product_nonce', false );
}
function save_product( $product ) {
    $id = $product->get_id();
    $nonce = $_POST['ugl_product_nonce'] ?? null;
    if ( ! current_user_can( 'edit_post', $id ) || ! is_string( $nonce ) ||
        ! wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce ) ), 'ugl_product_' . $id ) ) { return; }
    $product->update_meta_data( PRODUCT_KEY, 'yes' === ( $_POST['ugl_product_enabled'] ?? '' ) ? 'yes' : 'no' );
}

function available( $product ) {
    if ( ! $product instanceof \WC_Product || ! $product->is_type( array( 'simple', 'variation' ) ) ||
        $product->is_virtual() || ! $product->is_purchasable() ||
        'instock' !== $product->get_stock_status() || $product->is_on_backorder( 1 ) ) {
        return false;
    }
    if ( ! $product->managing_stock() ) { return true; } // Respect WooCommerce's manual stock status.
    $pool_id = (int) $product->get_stock_managed_by_id();
    $pool = $pool_id === (int) $product->get_id() ? $product : wc_get_product( $pool_id );
    if ( ! $pool || null === $pool->get_stock_quantity() ) { return false; }
    return (float) $pool->get_stock_quantity() - (float) wc_get_held_stock_quantity( $pool ) >= 1;
}

function render() {
    global $product;
    if ( ! is_product() || ! $product instanceof \WC_Product ||
        (int) get_queried_object_id() !== (int) $product->get_id() || ! in_scope( $product->get_id() ) ) { return; }
    $variable = $product->is_type( 'variable' );
    if ( ! $variable && ! available( $product ) ) { return; }
    if ( $variable ) {
        wp_enqueue_script( 'ultimate-green-light-variants', plugins_url( 'variations.js', __FILE__ ), array( 'jquery', 'wc-add-to-cart-variation' ), '1.0.0', true );
    }
    echo '<p class="ultimate-green-light" data-ugl-product="' . esc_attr( $product->get_id() ) . '" data-nosnippet' .
        ( $variable ? ' hidden style="display:none"' : '' ) . '><span aria-hidden="true" style="display:inline-block;width:.8em;height:.8em;border-radius:50%;background-color:#39862d;vertical-align:baseline"></span> <strong>' .
        esc_html__( 'Now in stock – ready to ship!', 'ultimate-green-light' ) . '</strong></p>';
}

function variation_data( $data, $parent, $variation ) {
    if ( is_array( $data ) && in_scope( $parent->get_id() ) ) {
        $data['ugl_ready'] = ! empty( $data['variation_is_visible'] ) && ! empty( $data['variation_is_active'] ) && available( $variation );
    }
    return $data;
}

function menu() {
    add_submenu_page( 'woocommerce', 'Ultimate Green Light', 'Ultimate Green Light', 'manage_woocommerce', 'ultimate-green-light', __NAMESPACE__ . '\\settings' );
}
function settings() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) { return; }
    $mode = 'off' === get_option( MODE_OPTION, 'pilot' ) ? 'off' : 'selected';
    echo '<div class="wrap"><h1>Ultimate Green Light</h1><p>Show a green stock notice before the short description. Stock, prices and order data are never changed.</p>';
    if ( isset( $_GET['saved'] ) ) { echo '<div class="notice notice-success"><p>Settings saved.</p></div>'; }
    echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ugl_save_scope">';
    wp_nonce_field( 'ugl_save_scope' );
    echo '<fieldset><legend><strong>Where to show the indicator</strong></legend>';
    foreach ( array( 'selected' => 'Selected products only (Product data → General → Show Ultimate Green Light)', 'off' => 'Off on all products' ) as $key => $label ) {
        echo '<p><label><input type="radio" name="ugl_mode" value="' . esc_attr( $key ) . '" ' . checked( $mode, $key, false ) . '> ' . esc_html( $label ) . '</label></p>';
    }
    echo '</fieldset><p>For variable products the notice follows the selected variation. Out-of-stock and backordered items do not get a green light.</p>';
    submit_button();
    echo '</form></div>';
}
function save_scope() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) { wp_die( 'Not authorized.', '', array( 'response' => 403 ) ); }
    check_admin_referer( 'ugl_save_scope' );
    $mode = isset( $_POST['ugl_mode'] ) && is_string( $_POST['ugl_mode'] ) ? sanitize_key( wp_unslash( $_POST['ugl_mode'] ) ) : '';
    if ( ! in_array( $mode, array( 'selected', 'off' ), true ) ) { wp_die( 'Invalid mode.', '', array( 'response' => 400 ) ); }
    update_option( MODE_OPTION, $mode );
    wp_safe_redirect( admin_url( 'admin.php?page=ultimate-green-light&saved=1' ) );
    exit;
}

add_action( 'woocommerce_single_product_summary', __NAMESPACE__ . '\\render', 19 );
add_filter( 'woocommerce_available_variation', __NAMESPACE__ . '\\variation_data', 10, 3 );
add_action( 'admin_menu', __NAMESPACE__ . '\\menu' );
add_action( 'woocommerce_product_options_general_product_data', __NAMESPACE__ . '\\editor' );
add_action( 'woocommerce_admin_process_product_object', __NAMESPACE__ . '\\save_product' );
add_action( 'admin_post_ugl_save_scope', __NAMESPACE__ . '\\save_scope' );
