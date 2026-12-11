<?php
/**
 * Single post.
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
		<header class="ect-page__h">
			<p class="ect-meta"><?php echo esc_html( get_the_date() ); ?> · <?php the_author(); ?></p>
			<h1><?php the_title(); ?></h1>
		</header>
		<?php if ( has_post_thumbnail() ) : ?><figure class="ect-feature"><?php the_post_thumbnail( 'large' ); ?></figure><?php endif; ?>
		<?php the_content(); ?>
		<?php wp_link_pages(); ?>
		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
		?>
	</article>
	<?php
endwhile;
get_footer();
