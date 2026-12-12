<?php
/**
 * Page.
 *
 * @package EventchecklistTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$ect_is_policy = (int) get_the_ID() === (int) get_option( 'wp_page_for_privacy_policy' ) || has_shortcode( get_the_content(), 'ecl_privacy_policy' );
	?>
	<header class="ect-pagehead<?php echo $ect_is_policy ? ' ect-pagehead--legal' : ''; ?>">
		<div class="ect-wrap">
			<?php ect_breadcrumbs(); ?>
			<?php if ( $ect_is_policy ) : ?><p class="ect-eyebrow"><?php esc_html_e( 'Pelindungan data pribadi', 'eventchecklist-theme' ); ?></p><?php endif; ?>
			<h1><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p class="ect-pagehead__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php elseif ( $ect_is_policy ) : ?>
				<p class="ect-pagehead__lead"><?php esc_html_e( 'Bagaimana data Anda dikumpulkan, dipakai, dijaga, dan dihapus, sesuai UU No. 27 Tahun 2022.', 'eventchecklist-theme' ); ?></p>
			<?php endif; ?>
		</div>
	</header>
	<article <?php post_class( 'ect-wrap ect-page ect-prose' ); ?>>
		<?php the_content(); ?>
		<?php wp_link_pages(); ?>
	</article>
	<?php
endwhile;
get_footer();
