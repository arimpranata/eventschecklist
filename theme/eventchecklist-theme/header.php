<?php
/**
 * Header.
 *
 * @package EventchecklistTheme
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>document.documentElement.classList.add('ect-js');</script>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="ect-skip" href="#content"><?php esc_html_e( 'Lewati ke konten', 'eventchecklist-theme' ); ?></a>
<header class="ect-header" data-ect-header>
	<div class="ect-wrap ect-header__in">
		<div class="ect-logo">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php else : ?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="ect-logo__txt" rel="home">
					<span class="ect-logo__mark" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"/></svg></span>
					<?php bloginfo( 'name' ); ?>
				</a>
			<?php endif; ?>
		</div>
		<button class="ect-nav-toggle" aria-controls="ect-nav" aria-expanded="false" data-ect-nav-toggle><span></span><span class="screen-reader-text"><?php esc_html_e( 'Menu', 'eventchecklist-theme' ); ?></span></button>
		<nav id="ect-nav" class="ect-nav" aria-label="<?php esc_attr_e( 'Menu utama', 'eventchecklist-theme' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'ect-menu',
					'fallback_cb'    => 'ect_menu_fallback',
					'depth'          => 2,
				)
			);
			?>
			<div class="ect-nav__cta">
				<?php if ( is_user_logged_in() ) : ?>
					<a class="ect-btn ect-btn--primary" href="<?php echo esc_url( ect_page_url( 'app' ) ); ?>"><?php esc_html_e( 'Buka Dashboard', 'eventchecklist-theme' ); ?></a>
				<?php else : ?>
					<a class="ect-btn ect-btn--ghost" href="<?php echo esc_url( ect_page_url( 'login' ) ); ?>"><?php esc_html_e( 'Masuk', 'eventchecklist-theme' ); ?></a>
					<a class="ect-btn ect-btn--primary" href="<?php echo esc_url( ect_page_url( 'register' ) ); ?>"><?php echo esc_html( ect_text( 'ect_cta_text' ) ); ?></a>
				<?php endif; ?>
			</div>
		</nav>
	</div>
</header>
<main id="content" class="ect-main">
