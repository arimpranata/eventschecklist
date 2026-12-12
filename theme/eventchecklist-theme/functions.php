<?php
/**
 * Eventchecklist theme functions.
 *
 * @package EventchecklistTheme
 */

defined( 'ABSPATH' ) || exit;

define( 'ECT_VERSION', '1.5.0' );

require get_template_directory() . '/inc/customizer.php';
require get_template_directory() . '/inc/seo.php';

/**
 * Theme setup.
 */
function ect_setup() {
	load_theme_textdomain( 'eventchecklist-theme', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array( 'height' => 64, 'width' => 220, 'flex-width' => true, 'flex-height' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'rank-math-breadcrumbs' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/theme.css' );
	register_nav_menus(
		array(
			'primary' => __( 'Menu Utama', 'eventchecklist-theme' ),
			'footer'  => __( 'Menu Footer', 'eventchecklist-theme' ),
		)
	);
}
add_action( 'after_setup_theme', 'ect_setup' );

/**
 * Assets (local fonts stack only — no third-party requests).
 */
function ect_assets() {
	wp_enqueue_style( 'ect-theme', get_template_directory_uri() . '/assets/css/theme.css', array(), ECT_VERSION );
	wp_add_inline_style( 'ect-theme', ':root{--ect-brand:' . esc_attr( get_theme_mod( 'ect_brand', '#6029fc' ) ) . ';--ect-accent:' . esc_attr( get_theme_mod( 'ect_accent', '#011e5a' ) ) . '}' );
	wp_enqueue_script( 'ect-theme', get_template_directory_uri() . '/assets/js/theme.js', array(), ECT_VERSION, true );
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'ect_assets' );

/**
 * Plugin brand colour follows the theme colour unless set in plugin settings.
 *
 * @param mixed $value Option value.
 * @return mixed
 */
function ect_sync_brand( $value ) {
	if ( is_array( $value ) && empty( $value['brand_color'] ) ) {
		$value['brand_color'] = get_theme_mod( 'ect_brand', '#6029fc' );
	}
	return $value;
}
add_filter( 'option_ecl_settings', 'ect_sync_brand' );

/**
 * Is the plugin active?
 *
 * @return bool
 */
function ect_has_plugin() {
	return class_exists( 'ECL_Auth' );
}

/**
 * URL of a plugin page.
 *
 * @param string $key app|login|register.
 * @return string
 */
function ect_page_url( $key ) {
	return ect_has_plugin() ? ECL_Auth::page_url( $key ) : wp_login_url();
}

/**
 * Privacy policy URL ('' when there is none yet).
 *
 * @return string
 */
function ect_privacy_url() {
	if ( class_exists( 'ECL_Privacy' ) ) {
		$u = ECL_Privacy::policy_url();
		return home_url( '/' ) === $u ? '' : $u;
	}
	return (string) get_privacy_policy_url();
}

/**
 * Public demo URL ('' when the demo is off).
 *
 * @return string
 */
function ect_demo_url() {
	if ( ! class_exists( 'ECL_Demo' ) ) {
		return '';
	}
	$ids = ECL_Demo::enabled() ? ECL_Demo::ids() : array();
	return $ids ? ECL_Frontend::url( array( 'ecl_event' => end( $ids ) ) ) : '';
}

/**
 * Admin notice when the plugin is missing.
 */
function ect_plugin_notice() {
	if ( ect_has_plugin() || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-warning"><p><strong>Eventchecklist:</strong> ' . esc_html__( 'Aktifkan plugin "Event Checklist Pro" untuk fitur dashboard event, login Google, undangan tim, dan laporan.', 'eventchecklist-theme' ) . '</p></div>';
}
add_action( 'admin_notices', 'ect_plugin_notice' );

/**
 * Body classes.
 *
 * @param array $c Classes.
 * @return array
 */
function ect_body_class( $c ) {
	if ( is_page_template( 'page-templates/template-app.php' ) ) {
		$c[] = 'ect-app-page';
	}
	return $c;
}
add_filter( 'body_class', 'ect_body_class' );

/**
 * Fallback menu.
 */
function ect_menu_fallback() {
	echo '<ul class="ect-menu">';
	echo '<li><a href="' . esc_url( home_url( '/#fitur' ) ) . '">' . esc_html__( 'Fitur', 'eventchecklist-theme' ) . '</a></li>';
	if ( ect_demo_url() ) {
		echo '<li><a href="' . esc_url( home_url( '/#demo' ) ) . '">' . esc_html__( 'Demo', 'eventchecklist-theme' ) . '</a></li>';
	}
	echo '<li><a href="' . esc_url( home_url( '/#cara-kerja' ) ) . '">' . esc_html__( 'Cara Kerja', 'eventchecklist-theme' ) . '</a></li>';
	echo '<li><a href="' . esc_url( home_url( '/#peran' ) ) . '">' . esc_html__( 'Hak Akses', 'eventchecklist-theme' ) . '</a></li>';
	echo '<li><a href="' . esc_url( home_url( '/#keamanan' ) ) . '">' . esc_html__( 'Keamanan', 'eventchecklist-theme' ) . '</a></li>';
	echo '<li><a href="' . esc_url( home_url( '/#faq' ) ) . '">' . esc_html__( 'FAQ', 'eventchecklist-theme' ) . '</a></li>';
	echo '</ul>';
}

/**
 * Inline SVG icons for the landing page.
 *
 * @param string $name Icon.
 * @return string
 */
function ect_icon( $name ) {
	if ( function_exists( 'ecl_icon' ) ) {
		return ecl_icon( $name );
	}
	return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/></svg>';
}

/**
 * Disable emoji scripts (fewer requests, faster).
 */
function ect_cleanup() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
}
add_action( 'init', 'ect_cleanup' );
