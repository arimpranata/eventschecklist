<?php
/**
 * Activity feed.
 *
 * @package EventChecklist
 * @var array  $activity
 * @var bool   $show_item
 * @var object $event
 */

defined( 'ABSPATH' ) || exit;

if ( ! $activity ) {
	echo '<div class="ecl-empty"><p>' . esc_html__( 'Belum ada aktivitas.', 'eventchecklist' ) . '</p></div>';
	return;
}
$cache = array();
?>
<ol class="ecl-feed">
	<?php
	foreach ( $activity as $a ) :
		$item = null;
		if ( ! empty( $show_item ) && $a->item_id ) {
			if ( ! array_key_exists( $a->item_id, $cache ) ) {
				$cache[ $a->item_id ] = ECL_Repo::item( $a->item_id );
			}
			$item = $cache[ $a->item_id ];
			if ( $item && ! ECL_Access::can_view_item( $item ) ) {
				continue;
			}
		}
		$name = $a->user_id ? ecl_user_name( $a->user_id ) : __( 'Pengguna', 'eventchecklist' );
		?>
		<li class="ecl-feed__i<?php echo 'comment' === $a->type ? ' is-comment' : ''; ?>">
			<?php echo ecl_avatar( $a->user_id, $name ); // phpcs:ignore ?>
			<div>
				<p><strong><?php echo esc_html( $name ); ?></strong>
				<?php if ( 'comment' === $a->type ) : ?>
					<span class="ecl-muted"><?php esc_html_e( 'berkomentar', 'eventchecklist' ); ?></span>
					<?php if ( $item ) : ?> <a href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $item->event_id, 'ecl_module' => $item->module, 'ecl_item' => $item->id ) ) ); ?>"><?php echo esc_html( $item->title ); ?></a><?php endif; ?>
					</p><blockquote><?php echo nl2br( esc_html( $a->message ) ); ?></blockquote>
				<?php else : ?>
					<?php echo esc_html( $a->message ); ?>
					<?php if ( $item ) : ?> — <a href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $item->event_id, 'ecl_module' => $item->module, 'ecl_item' => $item->id ) ) ); ?>"><?php echo esc_html( $item->title ); ?></a><?php endif; ?>
					</p>
				<?php endif; ?>
				<time datetime="<?php echo esc_attr( $a->created_at ); ?>"><?php echo esc_html( human_time_diff( strtotime( $a->created_at ), current_time( 'timestamp' ) ) . ' ' . __( 'lalu', 'eventchecklist' ) ); ?></time>
			</div>
		</li>
	<?php endforeach; ?>
</ol>
