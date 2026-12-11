<?php
/**
 * 404.
 *
 * @package EventchecklistTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<section class="ect-wrap ect-page ect-404">
	<p class="ect-eyebrow">404</p>
	<h1><?php esc_html_e( 'Halaman tidak ditemukan', 'eventchecklist-theme' ); ?></h1>
	<p><?php esc_html_e( 'Tautan mungkin sudah berubah. Kembali ke beranda atau buka dashboard event Anda.', 'eventchecklist-theme' ); ?></p>
	<p><a class="ect-btn ect-btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Ke beranda', 'eventchecklist-theme' ); ?></a> <a class="ect-btn ect-btn--ghost" href="<?php echo esc_url( ect_page_url( 'app' ) ); ?>"><?php esc_html_e( 'Dashboard', 'eventchecklist-theme' ); ?></a></p>
</section>
<?php
get_footer();
