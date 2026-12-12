<?php
/**
 * 404.
 *
 * @package EventchecklistTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();
$ect_demo = ect_demo_url();
?>
<section class="ect-wrap ect-page ect-404">
	<p class="ect-404__code">404</p>
	<h1><?php esc_html_e( 'Halaman tidak ditemukan', 'eventchecklist-theme' ); ?></h1>
	<p><?php esc_html_e( 'Tautan mungkin sudah berubah atau halaman sudah dipindahkan. Coba salah satu halaman berikut.', 'eventchecklist-theme' ); ?></p>
	<p class="ect-404__btns">
		<a class="ect-btn ect-btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Ke beranda', 'eventchecklist-theme' ); ?></a>
		<a class="ect-btn ect-btn--ghost" href="<?php echo esc_url( ect_page_url( 'app' ) ); ?>"><?php esc_html_e( 'Dashboard', 'eventchecklist-theme' ); ?></a>
		<?php if ( $ect_demo ) : ?><a class="ect-btn ect-btn--ghost" href="<?php echo esc_url( $ect_demo ); ?>"><?php esc_html_e( 'Dashboard demo', 'eventchecklist-theme' ); ?></a><?php endif; ?>
	</p>
</section>
<?php
get_footer();
