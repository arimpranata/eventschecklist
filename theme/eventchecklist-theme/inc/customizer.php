<?php
/**
 * Customizer: colours & landing copy.
 *
 * @package EventchecklistTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register customizer settings.
 *
 * @param WP_Customize_Manager $wp Manager.
 */
function ect_customize( $wp ) {
	$wp->add_section( 'ect_landing', array( 'title' => __( 'Eventchecklist: Landing Page', 'eventchecklist-theme' ), 'priority' => 30 ) );

	$colors = array(
		'ect_brand'  => array( __( 'Warna utama', 'eventchecklist-theme' ), '#6029fc' ),
		'ect_accent' => array( __( 'Warna aksen', 'eventchecklist-theme' ), '#011e5a' ),
	);
	foreach ( $colors as $k => $c ) {
		$wp->add_setting( $k, array( 'default' => $c[1], 'sanitize_callback' => 'sanitize_hex_color' ) );
		$wp->add_control( new WP_Customize_Color_Control( $wp, $k, array( 'label' => $c[0], 'section' => 'colors' ) ) );
	}

	$texts = array(
		'ect_hero_eyebrow' => array( __( 'Label kecil hero', 'eventchecklist-theme' ), __( 'Aplikasi event planner & checklist panitia', 'eventchecklist-theme' ), 'text' ),
		'ect_hero_title'   => array( __( 'Judul hero', 'eventchecklist-theme' ), __( 'Checklist persiapan event, terpantau dalam satu dashboard.', 'eventchecklist-theme' ), 'text' ),
		'ect_hero_text'    => array( __( 'Deskripsi hero', 'eventchecklist-theme' ), __( 'Kelola timeline, daftar desain, vendor, divisi, surat-menyurat, RAB, dan proposal sponsor untuk banyak event sekaligus. Hak akses per peran dan laporan siap kirim untuk ketua event.', 'eventchecklist-theme' ), 'textarea' ),
		'ect_cta_text'     => array( __( 'Teks tombol utama', 'eventchecklist-theme' ), __( 'Mulai gratis', 'eventchecklist-theme' ), 'text' ),
		'ect_footer_text'  => array( __( 'Teks footer', 'eventchecklist-theme' ), __( 'Platform manajemen event untuk panitia, EO, dan komunitas.', 'eventchecklist-theme' ), 'textarea' ),
	);
	foreach ( $texts as $k => $t ) {
		$wp->add_setting( $k, array( 'default' => $t[1], 'sanitize_callback' => 'textarea' === $t[2] ? 'sanitize_textarea_field' : 'sanitize_text_field', 'transport' => 'refresh' ) );
		$wp->add_control( $k, array( 'label' => $t[0], 'section' => 'ect_landing', 'type' => $t[2] ) );
	}
}
add_action( 'customize_register', 'ect_customize' );

/**
 * Theme mod with default from registry.
 *
 * @param string $key Key.
 * @return string
 */
function ect_text( $key ) {
	$defaults = array(
		'ect_hero_eyebrow' => __( 'Event planner & checklist untuk panitia profesional', 'eventchecklist-theme' ),
		'ect_hero_title'   => __( 'Semua persiapan event, terpantau dalam satu dashboard.', 'eventchecklist-theme' ),
		'ect_hero_text'    => __( 'Timeline, daftar desain, vendor, divisi, surat-menyurat, RAB, sampai proposal sponsor — dengan hak akses per peran dan laporan siap kirim untuk ketua event.', 'eventchecklist-theme' ),
		'ect_cta_text'     => __( 'Mulai gratis', 'eventchecklist-theme' ),
		'ect_footer_text'  => __( 'Platform manajemen event untuk panitia, EO, dan komunitas.', 'eventchecklist-theme' ),
	);
	return (string) get_theme_mod( $key, isset( $defaults[ $key ] ) ? $defaults[ $key ] : '' );
}
