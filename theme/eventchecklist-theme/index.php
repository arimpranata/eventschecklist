<?php
/**
 * Main template (blog / archive fallback).
 *
 * @package EventchecklistTheme
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<section class="ect-wrap ect-page">
	<header class="ect-page__h">
		<h1><?php echo is_home() ? esc_html( get_the_title( get_option( 'page_for_posts' ) ) ? get_the_title( get_option( 'page_for_posts' ) ) : __( 'Artikel', 'eventchecklist-theme' ) ) : wp_kses_post( get_the_archive_title() ); ?></h1>
	</header>
	<?php if ( have_posts() ) : ?>
		<div class="ect-posts">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article <?php post_class( 'ect-post-card' ); ?>>
					<?php if ( has_post_thumbnail() ) : ?><a href="<?php the_permalink(); ?>" class="ect-post-card__img"><?php the_post_thumbnail( 'medium_large' ); ?></a><?php endif; ?>
					<div class="ect-post-card__b">
						<p class="ect-meta"><?php echo esc_html( get_the_date() ); ?></p>
						<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<?php the_excerpt(); ?>
					</div>
				</article>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Belum ada konten.', 'eventchecklist-theme' ); ?></p>
	<?php endif; ?>
</section>
<?php
get_footer();
