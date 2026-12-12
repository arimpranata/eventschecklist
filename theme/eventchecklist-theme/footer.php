<?php
/**
 * Footer.
 *
 * @package EventchecklistTheme
 */

defined( 'ABSPATH' ) || exit;
$ect_privacy = ect_privacy_url();
$ect_demo    = ect_demo_url();
?>
</main>
<footer class="ect-footer">
	<div class="ect-wrap ect-footer__grid">
		<div class="ect-footer__brand">
			<div class="ect-logo ect-logo--footer"><?php echo ect_logo( 'white', 48 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<p><?php echo esc_html( ect_text( 'ect_footer_text' ) ); ?></p>
			<?php if ( $ect_demo ) : ?>
				<a class="ect-btn ect-btn--primary" href="<?php echo esc_url( $ect_demo ); ?>"><?php esc_html_e( 'Coba dashboard demo', 'eventchecklist-theme' ); ?></a>
			<?php endif; ?>
		</div>
		<nav aria-label="<?php esc_attr_e( 'Produk', 'eventchecklist-theme' ); ?>">
			<h2><?php esc_html_e( 'Produk', 'eventchecklist-theme' ); ?></h2>
			<ul>
				<li><a href="<?php echo esc_url( home_url( '/#fitur' ) ); ?>"><?php esc_html_e( 'Fitur', 'eventchecklist-theme' ); ?></a></li>
				<?php if ( $ect_demo ) : ?><li><a href="<?php echo esc_url( home_url( '/#demo' ) ); ?>"><?php esc_html_e( 'Event demo', 'eventchecklist-theme' ); ?></a></li><?php endif; ?>
				<li><a href="<?php echo esc_url( home_url( '/#cara-kerja' ) ); ?>"><?php esc_html_e( 'Cara kerja', 'eventchecklist-theme' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/#laporan' ) ); ?>"><?php esc_html_e( 'Laporan', 'eventchecklist-theme' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/#faq' ) ); ?>"><?php esc_html_e( 'FAQ', 'eventchecklist-theme' ); ?></a></li>
			</ul>
		</nav>
		<nav aria-label="<?php esc_attr_e( 'Akun', 'eventchecklist-theme' ); ?>">
			<h2><?php esc_html_e( 'Akun', 'eventchecklist-theme' ); ?></h2>
			<ul>
				<?php if ( is_user_logged_in() ) : ?>
					<li><a href="<?php echo esc_url( ect_page_url( 'app' ) ); ?>"><?php esc_html_e( 'Dashboard', 'eventchecklist-theme' ); ?></a></li>
				<?php else : ?>
					<li><a href="<?php echo esc_url( ect_page_url( 'login' ) ); ?>"><?php esc_html_e( 'Masuk', 'eventchecklist-theme' ); ?></a></li>
					<li><a href="<?php echo esc_url( ect_page_url( 'register' ) ); ?>"><?php esc_html_e( 'Daftar gratis', 'eventchecklist-theme' ); ?></a></li>
				<?php endif; ?>
			</ul>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'footer',
					'container'      => false,
					'menu_class'     => 'ect-fmenu',
					'fallback_cb'    => '__return_false',
					'depth'          => 1,
				)
			);
			?>
		</nav>
		<nav aria-label="<?php esc_attr_e( 'Legal', 'eventchecklist-theme' ); ?>">
			<h2><?php esc_html_e( 'Privasi', 'eventchecklist-theme' ); ?></h2>
			<ul>
				<?php if ( $ect_privacy ) : ?>
					<li><a href="<?php echo esc_url( $ect_privacy ); ?>"><?php esc_html_e( 'Kebijakan Privasi', 'eventchecklist-theme' ); ?></a></li>
					<li><a href="<?php echo esc_url( $ect_privacy . '#hak' ); ?>"><?php esc_html_e( 'Hak atas data pribadi', 'eventchecklist-theme' ); ?></a></li>
					<li><a href="<?php echo esc_url( $ect_privacy . '#cookie' ); ?>"><?php esc_html_e( 'Cookie', 'eventchecklist-theme' ); ?></a></li>
				<?php endif; ?>
				<li><a href="<?php echo esc_url( home_url( '/#keamanan' ) ); ?>"><?php esc_html_e( 'Keamanan', 'eventchecklist-theme' ); ?></a></li>
			</ul>
		</nav>
	</div>
	<div class="ect-wrap ect-footer__bottom">
		<span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?></span>
		<span><?php esc_html_e( 'Tanpa iklan & pelacak pihak ketiga · Sesuai UU 27/2022', 'eventchecklist-theme' ); ?></span>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
