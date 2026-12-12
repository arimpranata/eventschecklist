<?php
/**
 * Dashboard home: my events + my tasks.
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

$user     = wp_get_current_user();
$events   = ECL_Repo::events_for_user( $user->ID );
$statuses = ECL_Modules::event_statuses();
$roles    = ECL_Modules::event_roles();
$hour     = (int) current_time( 'G' );
$open     = ECL_Join::open_events( $user->ID );
$my_reqs  = ECL_Join::requests( array( 'user_id' => $user->ID, 'status' => 'pending' ) );
$is_super = current_user_can( 'ecl_manage_all' );
$greet    = $hour < 11 ? __( 'Selamat pagi', 'eventchecklist' ) : ( $hour < 15 ? __( 'Selamat siang', 'eventchecklist' ) : ( $hour < 19 ? __( 'Selamat sore', 'eventchecklist' ) : __( 'Selamat malam', 'eventchecklist' ) ) );
?>
<header class="ecl-head">
	<div>
		<p class="ecl-eyebrow"><?php echo esc_html( date_i18n( 'l, j F Y' ) ); ?></p>
		<h1><?php echo esc_html( $greet . ', ' . ( $user->first_name ? $user->first_name : $user->display_name ) ); ?></h1>
		<p class="ecl-sub"><?php esc_html_e( 'Pantau seluruh event, tugas, dan deadline Anda dalam satu tempat.', 'eventchecklist' ); ?></p>
	</div>
	<?php if ( ECL_Access::can_create_event() ) : ?>
		<a class="ecl-btn ecl-btn--primary" href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_view' => 'new-event' ) ) ); ?>"><?php echo ecl_icon( 'plus' ); // phpcs:ignore ?> <?php esc_html_e( 'Event Baru', 'eventchecklist' ); ?></a>
	<?php endif; ?>
</header>

<div class="ecl-grid ecl-grid--home<?php echo $is_super ? ' ecl-grid--home-wide' : ''; ?>">
	<section class="ecl-card ecl-span-2">
		<div class="ecl-card__h"><h2><?php esc_html_e( 'Event Saya', 'eventchecklist' ); ?></h2><span class="ecl-muted"><?php echo (int) count( $events ); ?> event</span></div>
		<?php if ( ! $events ) : ?>
			<div class="ecl-empty">
				<?php echo ecl_icon( 'calendar' ); // phpcs:ignore ?>
				<p><?php echo ECL_Access::can_create_event() ? esc_html__( 'Belum ada event. Mulai dengan membuat event pertama — Anda bisa memakai template checklist standar.', 'eventchecklist' ) : esc_html__( 'Anda belum tergabung di event mana pun. Minta link undangan ke Admin Event, atau ajukan permintaan bergabung di samping.', 'eventchecklist' ); ?></p>
			</div>
		<?php else : ?>
			<div class="ecl-events">
				<?php
				foreach ( $events as $e ) :
					$sum  = ECL_Reports::summary( $e->id );
					$left = ecl_days_left( $e->start_date );
					$st   = isset( $statuses[ $e->status ] ) ? $statuses[ $e->status ] : array( $e->status, '#64748b' );
					$r    = ECL_Access::role( $e->id );
					?>
					<a class="ecl-ev" href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $e->id ) ) ); ?>" style="--ev:<?php echo esc_attr( $e->color ); ?>">
						<span class="ecl-ev__top">
							<?php echo ecl_badge( $st[0], $st[1] ); // phpcs:ignore ?>
							<small><?php echo esc_html( 'superadmin' === $r ? __( 'Administrator', 'eventchecklist' ) : ( isset( $roles[ $r ] ) ? $roles[ $r ] : '' ) ); ?></small>
						</span>
						<strong class="ecl-ev__t"><?php echo esc_html( $e->title ); ?></strong>
						<span class="ecl-ev__meta"><?php echo ecl_icon( 'calendar' ); // phpcs:ignore ?> <?php echo esc_html( ecl_date( $e->start_date ) ); ?><?php echo $e->venue ? ' · ' . esc_html( $e->venue ) : ''; ?></span>
						<span class="ecl-ev__prog"><?php echo ecl_bar( $sum['overall']['pct'], $e->color ); // phpcs:ignore ?><b><?php echo (int) $sum['overall']['pct']; ?>%</b></span>
						<span class="ecl-ev__stats">
							<span><b><?php echo (int) $sum['overall']['done']; ?></b>/<?php echo (int) $sum['overall']['total']; ?> <?php esc_html_e( 'selesai', 'eventchecklist' ); ?></span>
							<?php if ( $sum['overall']['overdue'] ) : ?><span class="is-late"><b><?php echo (int) $sum['overall']['overdue']; ?></b> <?php esc_html_e( 'telat', 'eventchecklist' ); ?></span><?php endif; ?>
							<?php if ( null !== $left && $left >= 0 ) : ?><span><b>H-<?php echo (int) $left; ?></b></span><?php endif; ?>
						</span>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</section>

	<?php if ( ! $is_super ) : // The Administrator follows events, not personal tasks. ?>
	<section class="ecl-card">
		<div class="ecl-card__h"><h2><?php esc_html_e( 'Tugas Saya', 'eventchecklist' ); ?></h2></div>
		<?php ecl_template( 'part-my-tasks', array( 'limit' => 12 ) ); ?>
	</section>
	<?php endif; ?>

	<?php if ( ! $is_super && ( $open || $my_reqs ) ) : ?>
	<section class="ecl-card ecl-join-card" id="join">
		<div class="ecl-card__h"><h2><?php esc_html_e( 'Gabung ke event', 'eventchecklist' ); ?></h2></div>
		<?php if ( $my_reqs ) : ?>
			<ul class="ecl-reqlist">
				<?php
				foreach ( $my_reqs as $r ) :
					$rev = ECL_Repo::event( $r->event_id );
					?>
					<li>
						<span><strong><?php echo esc_html( $rev ? $rev->title : '#' . $r->event_id ); ?></strong><small><?php echo esc_html( $roles[ $r->role ] ?? $r->role ); ?> · <?php esc_html_e( 'menunggu persetujuan', 'eventchecklist' ); ?></small></span>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ecl-inline">
							<input type="hidden" name="action" value="ecl_request_cancel"><input type="hidden" name="request_id" value="<?php echo (int) $r->id; ?>">
							<?php wp_nonce_field( 'ecl_request_cancel', '_ecl_nonce' ); ?>
							<button class="ecl-btn ecl-btn--sm" type="submit"><?php esc_html_e( 'Batalkan', 'eventchecklist' ); ?></button>
						</form>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<?php
		$pending_ids = wp_list_pluck( $my_reqs, 'event_id' );
		$open        = array_filter(
			$open,
			static function ( $o ) use ( $pending_ids ) {
				return ! in_array( $o->id, $pending_ids, false ); // phpcs:ignore WordPress.PHP.StrictInArray
			}
		);
		if ( $open ) :
			?>
			<form class="ecl-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="ecl_join_request">
				<?php wp_nonce_field( 'ecl_join_request', '_ecl_nonce' ); ?>
				<div class="ecl-field"><label for="j-ev"><?php esc_html_e( 'Event yang menerima anggota', 'eventchecklist' ); ?></label>
					<select id="j-ev" name="join_event" required><option value=""><?php esc_html_e( 'Pilih event…', 'eventchecklist' ); ?></option>
						<?php foreach ( $open as $o ) : ?><option value="<?php echo (int) $o->id; ?>"><?php echo esc_html( $o->title . ( $o->start_date ? ' · ' . ecl_date( $o->start_date ) : '' ) ); ?></option><?php endforeach; ?>
					</select>
				</div>
				<div class="ecl-field"><label for="j-role"><?php esc_html_e( 'Sebagai', 'eventchecklist' ); ?></label>
					<select id="j-role" name="join_role"><?php foreach ( ECL_Join::request_roles() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
				</div>
				<div class="ecl-field"><label for="j-msg"><?php esc_html_e( 'Pesan (opsional)', 'eventchecklist' ); ?></label><textarea id="j-msg" name="join_message" rows="2" maxlength="500"></textarea></div>
				<?php ECL_Privacy::notice( 'join_request', __( 'Kirim permintaan', 'eventchecklist' ) ); ?>
				<button class="ecl-btn ecl-btn--primary ecl-btn--block" type="submit"><?php esc_html_e( 'Kirim permintaan', 'eventchecklist' ); ?></button>
			</form>
		<?php endif; ?>
	</section>
	<?php endif; ?>
</div>
