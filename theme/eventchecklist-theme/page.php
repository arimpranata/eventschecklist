<?php
/**
 * Page.
 *
 * @package EventchecklistTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();
ect_breadcrumbs();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'ect-wrap ect-page ect-prose' ); ?>>
		<header class="ect-page__h"><h1><?php the_title(); ?></h1></header>
		<?php the_content(); ?>
		<?php wp_link_pages(); ?>
	</article>
	<?php
endwhile;
get_footer();
