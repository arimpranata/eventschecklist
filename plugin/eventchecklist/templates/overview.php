<?php
/**
 * Event overview.
 *
 * @package EventChecklist
 * @var object $event
 */

defined( 'ABSPATH' ) || exit;

$sum      = ECL_Reports::summary( $event->id );
$left     = ecl_days_left( $event->start_date );
$health   = ECL_Reports::health( $event, $sum['overall']['pct'] );
$statuses = ECL_Modules::event_statuses();
$st       = isset( $statuses[ $event->status ] ) ? $statuses[ $event->status ] : array( $event->status, '#64748b' );
$mods     = ECL_Modules::all();
$divs     = ECL_Repo::options( $event->id, 'division' );
$level    = ECL_Access::level( $event->id );
$activity = ECL_Repo::activity( array( 'event_id' => $event->id, 'limit' => 12 ) );
$can_money = ECL_Access::can_view_module( $event->id, 'budget' );
?>
<header class="ecl-hero" style="--ev:<?php echo esc_attr( $event->color ); ?>">
	<div class="ecl-hero__main">
		<p class="ecl-eyebrow"><?php echo ecl_badge( $st[0], $st[1] ); // phpcs:ignore ?> <?php echo ecl_badge( $health[0], $health[1] ); // phpcs:ignore ?></p>
		<h1><?php echo esc_html( $event->title ); ?></h1>
		<p class="ecl-hero__meta">
			<span><?php echo ecl_icon( 'calendar' ); // phpcs:ignore ?> <?php echo esc_html( ecl_date( $event->start_date, 'l, j F Y' ) ); ?><?php echo $event->end_date && $event->end_date !== $event->start_date ? ' – ' . esc_html( ecl_date( $event->end_date ) ) : ''; ?></span>
			<?php if ( $event->venue ) : ?><span><?php echo ecl_icon( 'pin' ); // phpcs:ignore ?> <?php echo esc_html( $event->venue ); ?></span><?php endif; ?>
		</p>
		<?php if ( $event->description ) : ?><p class="ecl-hero__desc"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $event->description ), 40 ) ); ?></p><?php endif; ?>
	</div>
	<div class="ecl-hero__side">
		<div class="ecl-ring" style="--p:<?php echo (int) $sum['overall']['pct']; ?>"><b><?php echo (int) $sum['overall']['pct']; ?>%</b><small><?php esc_html_e( 'progress', 'eventchecklist' ); ?></small></div>
		<?php if ( null !== $left ) : ?>
			<div class="ecl-countdown"><b><?php echo $left >= 0 ? 'H-' . (int) $left : esc_html__( 'Selesai', 'eventchecklist' ); ?></b><small><?php echo $left > 0 ? esc_html__( 'menuju hari H', 'eventchecklist' ) : ( 0 === $left ? esc_html__( 'Hari ini!', 'eventchecklist' ) : esc_html__( 'event telah lewat', 'eventchecklist' ) ); ?></small></div>
		<?php endif; ?>
	</div>
</header>

<div class="ecl-kpis">
	<div class="ecl-kpi"><small><?php esc_html_e( 'Total checklist', 'eventchecklist' ); ?></small><b><?php echo (int) $sum['overall']['total']; ?></b><span class="ecl-muted"><?php echo (int) $sum['overall']['done']; ?> <?php esc_html_e( 'selesai', 'eventchecklist' ); ?></span></div>
	<div class="ecl-kpi<?php echo $sum['overall']['overdue'] ? ' is-bad' : ''; ?>"><small><?php esc_html_e( 'Lewat deadline', 'eventchecklist' ); ?></small><b><?php echo (int) $sum['overall']['overdue']; ?></b><span class="ecl-muted"><?php echo (int) count( $sum['upcoming'] ); ?> <?php esc_html_e( 'jatuh tempo ≤14 hari', 'eventchecklist' ); ?></span></div>
	<?php if ( isset( $sum['modules']['design'] ) ) : ?>
	<div class="ecl-kpi"><small><?php esc_html_e( 'Desain final', 'eventchecklist' ); ?></small><b><?php echo (int) $sum['modules']['design']['done']; ?><em>/<?php echo (int) $sum['modules']['design']['total']; ?></em></b><?php echo ecl_bar( $sum['modules']['design']['pct'], $mods['design']['color'] ); // phpcs:ignore ?></div>
	<?php endif; ?>
	<?php if ( $can_money ) : ?>
	<div class="ecl-kpi"><small><?php esc_html_e( 'Realisasi RAB', 'eventchecklist' ); ?></small><b class="ecl-kpi__money"><?php echo esc_html( ecl_money( $sum['money']['budget_actual'] ) ); ?></b><span class="ecl-muted"><?php esc_html_e( 'dari', 'eventchecklist' ); ?> <?php echo esc_html( ecl_money( $sum['money']['budget_plan'] ) ); ?></span></div>
	<div class="ecl-kpi"><small><?php esc_html_e( 'Sponsor deal', 'eventchecklist' ); ?></small><b class="ecl-kpi__money"><?php echo esc_html( ecl_money( $sum['money']['sponsor_deal'] ) ); ?></b><span class="ecl-muted"><?php esc_html_e( 'pipeline', 'eventchecklist' ); ?> <?php echo esc_html( ecl_money( $sum['money']['sponsor_plan'] ) ); ?></span></div>
	<?php endif; ?>
</div>

<section class="ecl-card">
	<div class="ecl-card__h"><h2><?php esc_html_e( 'Progress per modul', 'eventchecklist' ); ?></h2><?php if ( ECL_Access::can_menu( $event->id, 'report' ) ) : ?><a class="ecl-link" href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $event->id, 'ecl_view' => 'report' ) ) ); ?>"><?php esc_html_e( 'Laporan lengkap →', 'eventchecklist' ); ?></a><?php endif; ?></div>
	<div class="ecl-modules">
		<?php
		foreach ( $mods as $mk => $m ) :
			if ( ! ECL_Access::can_view_module( $event->id, $mk ) ) {
				continue;
			}
			$ms    = isset( $sum['modules'][ $mk ] ) ? $sum['modules'][ $mk ] : array( 'total' => 0, 'done' => 0, 'overdue' => 0, 'pct' => 0, 'counted' => false );
			$count = isset( $sum['counts'][ $mk ] ) ? $sum['counts'][ $mk ] : 0;
			?>
			<a class="ecl-mod" style="--mc:<?php echo esc_attr( $m['color'] ); ?>" href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $event->id, 'ecl_module' => $mk ) ) ); ?>">
				<span class="ecl-mod__i"><?php echo ecl_icon( 'team_support' === $mk ? 'support' : ( 'team_core' === $mk ? 'team' : $m['icon'] ) ); // phpcs:ignore ?></span>
				<span class="ecl-mod__b">
					<strong><?php echo esc_html( $m['label'] ); ?></strong>
					<?php if ( $ms['counted'] ) : ?>
						<small><?php echo (int) $ms['done']; ?>/<?php echo (int) $ms['total']; ?> <?php esc_html_e( 'selesai', 'eventchecklist' ); ?><?php echo $ms['overdue'] ? ' · <em class="is-late">' . (int) $ms['overdue'] . ' ' . esc_html__( 'telat', 'eventchecklist' ) . '</em>' : ''; ?></small>
						<?php echo ecl_bar( $ms['pct'], $m['color'] ); // phpcs:ignore ?>
					<?php else : ?>
						<small><?php echo (int) $count; ?> <?php esc_html_e( 'data', 'eventchecklist' ); ?></small>
					<?php endif; ?>
				</span>
				<?php if ( $ms['counted'] ) : ?><b class="ecl-mod__p"><?php echo (int) $ms['pct']; ?>%</b><?php endif; ?>
			</a>
		<?php endforeach; ?>
	</div>
</section>

<div class="ecl-grid ecl-grid--2">
	<section class="ecl-card">
		<div class="ecl-card__h"><h2><?php echo ecl_icon( 'alert' ); // phpcs:ignore ?> <?php esc_html_e( 'Perlu tindakan', 'eventchecklist' ); ?></h2></div>
		<?php
		$list = array_slice( array_merge( $sum['overdue'], $sum['upcoming'] ), 0, 10 );
		if ( ! $list ) :
			?>
			<div class="ecl-empty"><?php echo ecl_icon( 'check' ); // phpcs:ignore ?><p><?php esc_html_e( 'Tidak ada item terlambat atau jatuh tempo dalam 14 hari.', 'eventchecklist' ); ?></p></div>
		<?php else : ?>
			<ul class="ecl-tasks">
				<?php
				foreach ( $list as $t ) :
					$d    = $mods[ $t->module ];
					$sst  = ECL_Modules::status( $t->module, $t->status );
					$dl   = ecl_days_left( $t->deadline );
					?>
					<li class="ecl-task">
						<span class="ecl-task__mod" style="--mc:<?php echo esc_attr( $d['color'] ); ?>"><?php echo ecl_icon( $d['icon'] ); // phpcs:ignore ?></span>
						<a class="ecl-task__t" href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $event->id, 'ecl_module' => $t->module, 'ecl_item' => $t->id ) ) ); ?>">
							<strong><?php echo esc_html( $t->title ); ?></strong>
							<small><?php echo esc_html( $d['label'] ); ?><?php echo $t->division_id && isset( $divs[ $t->division_id ] ) ? ' · ' . esc_html( $divs[ $t->division_id ] ) : ''; ?><?php echo $t->assignee_id ? ' · ' . esc_html( ecl_user_name( $t->assignee_id ) ) : ''; ?></small>
						</a>
						<?php echo ecl_badge( $sst['label'], $sst['color'] ); // phpcs:ignore ?>
						<span class="ecl-due <?php echo $dl < 0 ? 'is-late' : 'is-soon'; ?>"><?php echo $dl < 0 ? sprintf( /* translators: %d days */ esc_html__( 'Telat %d hr', 'eventchecklist' ), absint( $dl ) ) : esc_html( ecl_date( $t->deadline, 'j M' ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>

	<section class="ecl-card">
		<div class="ecl-card__h"><h2><?php echo ecl_icon( 'clock' ); // phpcs:ignore ?> <?php esc_html_e( 'Aktivitas terbaru', 'eventchecklist' ); ?></h2></div>
		<?php ecl_template( 'part-activity', array( 'activity' => $activity, 'show_item' => true, 'event' => $event ) ); ?>
	</section>
</div>

<?php if ( isset( $sum['modules']['design'] ) && $sum['modules']['design']['total'] ) : ?>
<section class="ecl-card">
	<div class="ecl-card__h"><h2><?php echo ecl_icon( 'design' ); // phpcs:ignore ?> <?php esc_html_e( 'Status daftar desain', 'eventchecklist' ); ?></h2><a class="ecl-link" href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $event->id, 'ecl_module' => 'design', 'ecl_layout' => 'board' ) ) ); ?>"><?php esc_html_e( 'Buka board desain →', 'eventchecklist' ); ?></a></div>
	<div class="ecl-pipeline">
		<?php
		foreach ( $mods['design']['statuses'] as $sk => $s ) :
			$n = isset( $sum['design']['status'][ $sk ] ) ? $sum['design']['status'][ $sk ] : 0;
			?>
			<a class="ecl-pipe" style="--c:<?php echo esc_attr( $s['color'] ); ?>" href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $event->id, 'ecl_module' => 'design', 'ecl_status' => $sk ) ) ); ?>"><b><?php echo (int) $n; ?></b><small><?php echo esc_html( $s['label'] ); ?></small></a>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>
