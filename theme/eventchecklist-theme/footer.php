<?php
/**
 * Footer.
 *
 * @package EventchecklistTheme
 */

defined( 'ABSPATH' ) || exit;
?>
</main>
<footer class="ect-footer">
	<div class="ect-wrap ect-footer__in">
		<div>
			<div class="ect-logo ect-logo--footer"><?php echo ect_logo( 'white', 48 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<p><?php echo esc_html( ect_text( 'ect_footer_text' ) ); ?></p>
		</div>
		<nav aria-label="<?php esc_attr_e( 'Menu footer', 'eventchecklist-theme' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'footer',
					'container'      => false,
					'menu_class'     => 'ect-fmenu',
					'fallback_cb'    => 'ect_menu_fallback',
					'depth'          => 1,
				)
			);
			?>
		</nav>
	</div>
	<div class="ect-wrap ect-footer__bottom">
		<span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?></span>
		<?php if ( get_privacy_policy_url() ) : ?><a href="<?php echo esc_url( get_privacy_policy_url() ); ?>"><?php esc_html_e( 'Kebijakan Privasi', 'eventchecklist-theme' ); ?></a><?php endif; ?>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
