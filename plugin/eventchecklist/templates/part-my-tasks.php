<?php
/**
 * My open tasks list.
 *
 * @package EventChecklist
 * @var int $limit
 */

defined( 'ABSPATH' ) || exit;

$tasks  = ECL_Frontend::my_tasks( isset( $limit ) ? (int) $limit : 12 );
$titles = array();
foreach ( ECL_Repo::events_for_user( get_current_user_id() ) as $e ) {
	$titles[ (int) $e->id ] = $e->title;
}
if ( ! $tasks ) :
	?>
	<div class="ecl-empty"><?php echo ecl_icon( 'check' ); // phpcs:ignore ?><p><?php esc_html_e( 'Tidak ada tugas terbuka untuk Anda. Mantap!', 'eventchecklist' ); ?></p></div>
	<?php
	return;
endif;
?>
<ul class="ecl-tasks">
	<?php
	foreach ( $tasks as $t ) :
		$def  = ECL_Modules::get( $t->module );
		$st   = ECL_Modules::status( $t->module, $t->status );
		$left = ecl_days_left( $t->deadline );
		?>
		<li class="ecl-task">
			<span class="ecl-task__mod" style="--mc:<?php echo esc_attr( $def['color'] ); ?>"><?php echo ecl_icon( $def['icon'] ); // phpcs:ignore ?></span>
			<a class="ecl-task__t" href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $t->event_id, 'ecl_module' => $t->module, 'ecl_item' => $t->id ) ) ); ?>">
				<strong><?php echo esc_html( $t->title ); ?></strong>
				<small><?php echo esc_html( $def['label'] . ' · ' . ( isset( $titles[ (int) $t->event_id ] ) ? $titles[ (int) $t->event_id ] : '' ) ); ?></small>
			</a>
			<?php echo ecl_badge( $st['label'], $st['color'] ); // phpcs:ignore ?>
			<span class="ecl-due<?php echo null !== $left && $left < 0 ? ' is-late' : ( null !== $left && $left <= 3 ? ' is-soon' : '' ); ?>">
				<?php
				if ( null === $left ) {
					esc_html_e( 'Tanpa deadline', 'eventchecklist' );
				} elseif ( $left < 0 ) {
					/* translators: %d days */
					printf( esc_html__( 'Telat %d hari', 'eventchecklist' ), absint( $left ) );
				} elseif ( 0 === $left ) {
					esc_html_e( 'Hari ini', 'eventchecklist' );
				} else {
					echo esc_html( ecl_date( $t->deadline, 'j M' ) );
				}
				?>
			</span>
		</li>
	<?php endforeach; ?>
</ul>
