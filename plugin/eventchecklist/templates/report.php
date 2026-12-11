<?php
/**
 * Reports: Ketua Event (full), Ketua Divisi (per divisi), personal.
 *
 * @package EventChecklist
 * @var object $event
 */

defined( 'ABSPATH' ) || exit;

$ctx_role  = ECL_Access::ctx( $event->id );
$divisions = ECL_Repo::options( $event->id, 'division' );
$scope     = sanitize_key( ECL_Frontend::q( 'ecl_scope' ) );
$div_id    = absint( ECL_Frontend::q( 'ecl_div' ) );
if ( ! $scope ) {
	$scope = ECL_Access::can_view_report( $event->id, 'event' ) ? 'event' : ( $ctx_role->division_id ? 'division' : 'me' );
}
if ( 'division' === $scope && ! $div_id ) {
	$div_id = $ctx_role->division_id ? $ctx_role->division_id : (int) key( $divisions );
}
if ( ! ECL_Access::can_view_report( $event->id, $scope, $div_id ) ) {
	$scope = 'me';
}
$filter = array();
if ( 'division' === $scope ) {
	$filter['division_id'] = $div_id;
} elseif ( 'me' === $scope ) {
	$filter['assignee_id'] = get_current_user_id();
}
$sum     = ECL_Reports::summary( $event->id, $filter );
$mods    = ECL_Modules::all();
$health  = ECL_Reports::health( $event, $sum['overall']['pct'] );
$left    = ecl_days_left( $event->start_date );
$money   = ECL_Access::can_view_module( $event->id, 'budget' ) && 'me' !== $scope;
$titles  = array(
	'event'    => __( 'Laporan Ketua Event', 'eventchecklist' ),
	'division' => __( 'Laporan Divisi', 'eventchecklist' ) . ( isset( $divisions[ $div_id ] ) ? ': ' . $divisions[ $div_id ] : '' ),
	'me'       => __( 'Laporan Saya', 'eventchecklist' ),
);
$base    = array( 'ecl_event' => $event->id, 'ecl_view' => 'report' );
$designs = ECL_Repo::items( ECL_Access::scope_query( $event->id, 'design', array_merge( array( 'event_id' => $event->id, 'module' => 'design' ), $filter ) ) );
$timeline = ECL_Repo::items( array_merge( array( 'event_id' => $event->id, 'module' => 'timeline', 'has_deadline' => 1 ), $filter ) );
$export  = wp_nonce_url( admin_url( 'admin-post.php?action=ecl_export_csv&event_id=' . $event->id . ( 'division' === $scope ? '&division=' . $div_id : '' ) ), 'ecl_export', '_ecl_nonce' );

// Narrative summary.
$narr = sprintf(
	/* translators: 1 pct 2 done 3 total 4 overdue 5 upcoming */
	__( 'Progress keseluruhan %1$d%% — %2$d dari %3$d checklist selesai. %4$d item melewati deadline dan %5$d item jatuh tempo dalam 14 hari ke depan.', 'eventchecklist' ),
	$sum['overall']['pct'],
	$sum['overall']['done'],
	$sum['overall']['total'],
	$sum['overall']['overdue'],
	count( $sum['upcoming'] )
);
if ( isset( $sum['modules']['design'] ) && $sum['modules']['design']['total'] ) {
	$narr .= ' ' . sprintf( /* translators: 1 done 2 total */ __( 'Desain final: %1$d/%2$d.', 'eventchecklist' ), $sum['modules']['design']['done'], $sum['modules']['design']['total'] );
}
if ( $money && $sum['money']['budget_plan'] ) {
	$narr .= ' ' . sprintf( /* translators: 1 pct */ __( 'Serapan RAB %1$d%%.', 'eventchecklist' ), (int) round( $sum['money']['budget_actual'] / $sum['money']['budget_plan'] * 100 ) );
}
?>
<header class="ecl-head ecl-noprint">
	<div>
		<p class="ecl-eyebrow"><a href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $event->id ) ) ); ?>"><?php echo esc_html( $event->title ); ?></a></p>
		<h1><?php esc_html_e( 'Laporan', 'eventchecklist' ); ?></h1>
	</div>
	<div class="ecl-head__act">
		<a class="ecl-btn" href="<?php echo esc_url( $export ); ?>"><?php echo ecl_icon( 'download' ); // phpcs:ignore ?> <?php esc_html_e( 'Excel (CSV)', 'eventchecklist' ); ?></a>
		<button class="ecl-btn ecl-btn--primary" type="button" data-ecl-print><?php echo ecl_icon( 'print' ); // phpcs:ignore ?> <?php esc_html_e( 'Cetak / PDF', 'eventchecklist' ); ?></button>
	</div>
</header>

<nav class="ecl-tabs ecl-noprint">
	<?php if ( ECL_Access::can_view_report( $event->id, 'event' ) ) : ?>
		<a class="<?php echo 'event' === $scope ? 'is-on' : ''; ?>" href="<?php echo esc_url( ECL_Frontend::url( array_merge( $base, array( 'ecl_scope' => 'event' ) ) ) ); ?>"><?php esc_html_e( 'Ketua Event', 'eventchecklist' ); ?></a>
	<?php endif; ?>
	<?php
	foreach ( $divisions as $id => $name ) :
		if ( ! ECL_Access::can_view_report( $event->id, 'division', $id ) ) {
			continue;
		}
		?>
		<a class="<?php echo 'division' === $scope && $div_id === $id ? 'is-on' : ''; ?>" href="<?php echo esc_url( ECL_Frontend::url( array_merge( $base, array( 'ecl_scope' => 'division', 'ecl_div' => $id ) ) ) ); ?>"><?php echo esc_html( $name ); ?></a>
	<?php endforeach; ?>
	<a class="<?php echo 'me' === $scope ? 'is-on' : ''; ?>" href="<?php echo esc_url( ECL_Frontend::url( array_merge( $base, array( 'ecl_scope' => 'me' ) ) ) ); ?>"><?php esc_html_e( 'Tugas Saya', 'eventchecklist' ); ?></a>
</nav>

<article class="ecl-report">
	<header class="ecl-report__h">
		<div>
			<p class="ecl-eyebrow"><?php echo esc_html( $event->title ); ?> · <?php echo esc_html( ecl_date( $event->start_date, 'j F Y' ) ); ?><?php echo $event->venue ? ' · ' . esc_html( $event->venue ) : ''; ?></p>
			<h2><?php echo esc_html( $titles[ $scope ] ); ?></h2>
			<p class="ecl-muted"><?php /* translators: 1 date 2 user */ printf( esc_html__( 'Dibuat %1$s oleh %2$s', 'eventchecklist' ), esc_html( date_i18n( 'j F Y, H:i' ) ), esc_html( wp_get_current_user()->display_name ) ); ?></p>
		</div>
		<div class="ecl-report__score">
			<div class="ecl-ring ecl-ring--sm" style="--p:<?php echo (int) $sum['overall']['pct']; ?>"><b><?php echo (int) $sum['overall']['pct']; ?>%</b></div>
			<div><?php echo ecl_badge( $health[0], $health[1] ); // phpcs:ignore ?><br><small class="ecl-muted"><?php echo null !== $left ? ( $left >= 0 ? 'H-' . (int) $left : esc_html__( 'Event telah lewat', 'eventchecklist' ) ) : ''; ?></small></div>
		</div>
	</header>

	<p class="ecl-report__narr"><?php echo esc_html( $narr ); ?></p>

	<div class="ecl-kpis">
		<div class="ecl-kpi"><small><?php esc_html_e( 'Checklist', 'eventchecklist' ); ?></small><b><?php echo (int) $sum['overall']['done']; ?><em>/<?php echo (int) $sum['overall']['total']; ?></em></b><span class="ecl-muted"><?php esc_html_e( 'selesai', 'eventchecklist' ); ?></span></div>
		<div class="ecl-kpi"><small><?php esc_html_e( 'Sedang berjalan', 'eventchecklist' ); ?></small><b><?php echo (int) $sum['overall']['active']; ?></b></div>
		<div class="ecl-kpi<?php echo $sum['overall']['overdue'] ? ' is-bad' : ''; ?>"><small><?php esc_html_e( 'Terlambat', 'eventchecklist' ); ?></small><b><?php echo (int) $sum['overall']['overdue']; ?></b></div>
		<div class="ecl-kpi"><small><?php esc_html_e( 'Jatuh tempo 14 hari', 'eventchecklist' ); ?></small><b><?php echo (int) count( $sum['upcoming'] ); ?></b></div>
	</div>

	<section class="ecl-rsec">
		<h3><?php esc_html_e( '1. Progress per modul', 'eventchecklist' ); ?></h3>
		<div class="ecl-hbars">
			<?php
			foreach ( $sum['modules'] as $mk => $m ) :
				if ( ! $m['counted'] || ! $m['total'] ) {
					continue;
				}
				?>
				<div class="ecl-hbar">
					<span class="ecl-hbar__l"><?php echo esc_html( $mods[ $mk ]['label'] ); ?></span>
					<?php echo ecl_bar( $m['pct'], $mods[ $mk ]['color'] ); // phpcs:ignore ?>
					<span class="ecl-hbar__v"><b><?php echo (int) $m['pct']; ?>%</b> <small><?php echo (int) $m['done']; ?>/<?php echo (int) $m['total']; ?><?php echo $m['overdue'] ? ' · <em class="is-late">' . (int) $m['overdue'] . ' ' . esc_html__( 'telat', 'eventchecklist' ) . '</em>' : ''; ?></small></span>
				</div>
			<?php endforeach; ?>
		</div>
	</section>

	<?php if ( 'event' === $scope && $sum['divisions'] ) : ?>
	<section class="ecl-rsec">
		<h3><?php esc_html_e( '2. Kinerja per divisi', 'eventchecklist' ); ?></h3>
		<table class="ecl-table ecl-table--report">
			<thead><tr><th><?php esc_html_e( 'Divisi', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Ketua Divisi', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Item', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Selesai', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Telat', 'eventchecklist' ); ?></th><th style="width:28%"><?php esc_html_e( 'Progress', 'eventchecklist' ); ?></th><?php if ( $money ) : ?><th><?php esc_html_e( 'RAB / Realisasi', 'eventchecklist' ); ?></th><?php endif; ?></tr></thead>
			<tbody>
				<?php foreach ( $sum['divisions'] as $id => $d ) : ?>
					<tr>
						<td><span class="ecl-swatch" style="background:<?php echo esc_attr( $d['color'] ); ?>"></span> <?php if ( $id && ECL_Access::can_view_report( $event->id, 'division', $id ) ) : ?><a class="ecl-noprint-link" href="<?php echo esc_url( ECL_Frontend::url( array_merge( $base, array( 'ecl_scope' => 'division', 'ecl_div' => $id ) ) ) ); ?>"><?php echo esc_html( $d['name'] ); ?></a><?php else : ?><?php echo esc_html( $d['name'] ); ?><?php endif; ?></td>
						<td><?php echo esc_html( ecl_user_name( $d['leader'] ) ); ?></td>
						<td><?php echo (int) $d['total']; ?></td>
						<td><?php echo (int) $d['done']; ?></td>
						<td class="<?php echo $d['overdue'] ? 'is-late' : ''; ?>"><?php echo (int) $d['overdue']; ?></td>
						<td><span class="ecl-cellbar"><?php echo ecl_bar( $d['pct'], $d['color'] ); // phpcs:ignore ?><b><?php echo (int) $d['pct']; ?>%</b></span></td>
						<?php if ( $money ) : ?><td><small><?php echo esc_html( ecl_money( $d['plan'] ) ); ?><br><?php echo esc_html( ecl_money( $d['actual'] ) ); ?></small></td><?php endif; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</section>
	<?php endif; ?>

	<?php
	if ( $timeline ) :
		$min = null;
		$max = null;
		foreach ( $timeline as $t ) {
			$s   = $t->start_date ? $t->start_date : $t->deadline;
			$min = null === $min || $s < $min ? $s : $min;
			$max = null === $max || $t->deadline > $max ? $t->deadline : $max;
		}
		$span  = max( 1, ( strtotime( $max ) - strtotime( $min ) ) / DAY_IN_SECONDS + 1 );
		$today = ( strtotime( ecl_today() ) - strtotime( $min ) ) / DAY_IN_SECONDS;
		?>
	<section class="ecl-rsec">
		<h3><?php esc_html_e( '3. Timeline (Gantt)', 'eventchecklist' ); ?></h3>
		<div class="ecl-gantt" style="--today:<?php echo esc_attr( max( 0, min( 100, $today / $span * 100 ) ) ); ?>%">
			<div class="ecl-gantt__scale"><span><?php echo esc_html( ecl_date( $min, 'j M' ) ); ?></span><span><?php echo esc_html( ecl_date( $max, 'j M Y' ) ); ?></span></div>
			<?php
			foreach ( $timeline as $t ) :
				$s    = $t->start_date ? $t->start_date : $t->deadline;
				$from = ( strtotime( $s ) - strtotime( $min ) ) / DAY_IN_SECONDS / $span * 100;
				$w    = max( 1.2, ( ( strtotime( $t->deadline ) - strtotime( $s ) ) / DAY_IN_SECONDS + 1 ) / $span * 100 );
				$sst  = ECL_Modules::status( 'timeline', $t->status );
				?>
				<div class="ecl-gantt__row">
					<span class="ecl-gantt__l" title="<?php echo esc_attr( $t->title ); ?>"><?php echo esc_html( $t->title ); ?></span>
					<span class="ecl-gantt__track"><i class="<?php echo ECL_Modules::is_overdue( $t ) ? 'is-late' : ''; ?>" style="left:<?php echo esc_attr( round( $from, 2 ) ); ?>%;width:<?php echo esc_attr( round( $w, 2 ) ); ?>%;--c:<?php echo esc_attr( $sst['color'] ); ?>" title="<?php echo esc_attr( ecl_date( $s ) . ' – ' . ecl_date( $t->deadline ) . ' · ' . $sst['label'] ); ?>"></i></span>
					<span class="ecl-gantt__d"><?php echo esc_html( ecl_date( $t->deadline, 'j M' ) ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $designs ) : ?>
	<section class="ecl-rsec">
		<h3><?php esc_html_e( '4. Daftar desain', 'eventchecklist' ); ?> <small class="ecl-muted"><?php echo (int) $sum['modules']['design']['done']; ?>/<?php echo (int) $sum['modules']['design']['total']; ?> <?php esc_html_e( 'final', 'eventchecklist' ); ?></small></h3>
		<div class="ecl-pipeline ecl-pipeline--sm">
			<?php foreach ( $mods['design']['statuses'] as $sk => $s ) : ?>
				<div class="ecl-pipe" style="--c:<?php echo esc_attr( $s['color'] ); ?>"><b><?php echo (int) ( $sum['design']['status'][ $sk ] ?? 0 ); ?></b><small><?php echo esc_html( $s['label'] ); ?></small></div>
			<?php endforeach; ?>
		</div>
		<table class="ecl-table ecl-table--report">
			<thead><tr><th><?php esc_html_e( 'Desain', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Jenis', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Ukuran', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Desainer', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Deadline', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Rev', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Status', 'eventchecklist' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $designs as $d ) : ?>
					<tr class="<?php echo ECL_Modules::is_overdue( $d ) ? 'is-late' : ''; ?>">
						<td><?php echo esc_html( $d->title ); ?></td>
						<td><?php echo ECL_Frontend::cell( $d, 'meta:design_type' ); // phpcs:ignore ?></td>
						<td><?php echo ECL_Frontend::cell( $d, 'meta:dimension' ); // phpcs:ignore ?></td>
						<td><?php echo esc_html( ecl_user_name( $d->assignee_id ) ); ?></td>
						<td><?php echo ECL_Frontend::cell( $d, 'deadline' ); // phpcs:ignore ?></td>
						<td><?php echo (int) ( $d->meta['revision'] ?? 0 ); ?></td>
						<td><?php echo ECL_Frontend::cell( $d, 'status' ); // phpcs:ignore ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</section>
	<?php endif; ?>

	<?php if ( $money ) : ?>
	<section class="ecl-rsec">
		<h3><?php esc_html_e( '5. Keuangan', 'eventchecklist' ); ?></h3>
		<div class="ecl-kpis ecl-kpis--3">
			<div class="ecl-kpi"><small><?php esc_html_e( 'RAB: rencana vs realisasi', 'eventchecklist' ); ?></small><b class="ecl-kpi__money"><?php echo esc_html( ecl_money( $sum['money']['budget_actual'] ) ); ?></b><span class="ecl-muted">/ <?php echo esc_html( ecl_money( $sum['money']['budget_plan'] ) ); ?></span></div>
			<div class="ecl-kpi"><small><?php esc_html_e( 'Sponsor: deal vs pengajuan', 'eventchecklist' ); ?></small><b class="ecl-kpi__money"><?php echo esc_html( ecl_money( $sum['money']['sponsor_deal'] ) ); ?></b><span class="ecl-muted">/ <?php echo esc_html( ecl_money( $sum['money']['sponsor_plan'] ) ); ?></span></div>
			<div class="ecl-kpi"><small><?php esc_html_e( 'Vendor: dibayar vs kontrak', 'eventchecklist' ); ?></small><b class="ecl-kpi__money"><?php echo esc_html( ecl_money( $sum['money']['vendor_paid'] ) ); ?></b><span class="ecl-muted">/ <?php echo esc_html( ecl_money( $sum['money']['vendor_plan'] ) ); ?></span></div>
		</div>
		<?php if ( $sum['budget_cat'] ) : ?>
			<h4><?php esc_html_e( 'RAB per pos anggaran', 'eventchecklist' ); ?></h4>
			<div class="ecl-hbars">
				<?php
				$maxv = 1;
				foreach ( $sum['budget_cat'] as $c ) {
					$maxv = max( $maxv, $c['plan'], $c['actual'] );
				}
				foreach ( $sum['budget_cat'] as $cat => $c ) :
					$label = $mods['budget']['fields']['category']['options'][ $cat ] ?? $cat;
					?>
					<div class="ecl-hbar ecl-hbar--dual">
						<span class="ecl-hbar__l"><?php echo esc_html( $label ); ?></span>
						<span class="ecl-dual"><?php echo ecl_bar( $c['plan'] / $maxv * 100, '#cbd5e1' ); // phpcs:ignore ?><?php echo ecl_bar( $c['actual'] / $maxv * 100, $c['actual'] > $c['plan'] ? '#dc2626' : '#16a34a' ); // phpcs:ignore ?></span>
						<span class="ecl-hbar__v"><small><?php echo esc_html( ecl_money( $c['actual'] ) ); ?> / <?php echo esc_html( ecl_money( $c['plan'] ) ); ?></small></span>
					</div>
				<?php endforeach; ?>
				<p class="ecl-legend"><span style="--c:#cbd5e1"></span><?php esc_html_e( 'Rencana', 'eventchecklist' ); ?> <span style="--c:#16a34a"></span><?php esc_html_e( 'Realisasi', 'eventchecklist' ); ?> <span style="--c:#dc2626"></span><?php esc_html_e( 'Melebihi rencana', 'eventchecklist' ); ?></p>
			</div>
		<?php endif; ?>
		<?php if ( $sum['pipeline'] ) : ?>
			<h4><?php esc_html_e( 'Pipeline proposal sponsor', 'eventchecklist' ); ?></h4>
			<div class="ecl-pipeline ecl-pipeline--sm">
				<?php foreach ( $mods['sponsor']['statuses'] as $sk => $s ) : ?>
					<div class="ecl-pipe" style="--c:<?php echo esc_attr( $s['color'] ); ?>"><b><?php echo (int) ( $sum['pipeline'][ $sk ]['count'] ?? 0 ); ?></b><small><?php echo esc_html( $s['label'] ); ?></small><em><?php echo esc_html( ecl_money( ( 'deal' === $sk || 'paid' === $sk ) ? ( $sum['pipeline'][ $sk ]['actual'] ?? 0 ) : ( $sum['pipeline'][ $sk ]['plan'] ?? 0 ) ) ); ?></em></div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</section>
	<?php endif; ?>

	<section class="ecl-rsec">
		<h3><?php esc_html_e( '6. Item terlambat & jatuh tempo', 'eventchecklist' ); ?></h3>
		<?php
		$list = array_merge( $sum['overdue'], $sum['upcoming'] );
		if ( ! $list ) :
			?>
			<p class="ecl-muted"><?php esc_html_e( 'Tidak ada item terlambat atau jatuh tempo dalam 14 hari.', 'eventchecklist' ); ?></p>
		<?php else : ?>
			<table class="ecl-table ecl-table--report">
				<thead><tr><th><?php esc_html_e( 'Item', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Modul', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Divisi', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'PIC', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Deadline', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Status', 'eventchecklist' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $list as $t ) : ?>
						<tr class="<?php echo ECL_Modules::is_overdue( $t ) ? 'is-late' : ''; ?>">
							<td><a href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $event->id, 'ecl_module' => $t->module, 'ecl_item' => $t->id ) ) ); ?>"><?php echo esc_html( $t->title ); ?></a></td>
							<td><?php echo esc_html( $mods[ $t->module ]['label'] ); ?></td>
							<td><?php echo esc_html( $divisions[ $t->division_id ] ?? '—' ); ?></td>
							<td><?php echo esc_html( ecl_user_name( $t->assignee_id ) ); ?></td>
							<td><?php echo ECL_Frontend::cell( $t, 'deadline' ); // phpcs:ignore ?></td>
							<td><?php echo ECL_Frontend::cell( $t, 'status' ); // phpcs:ignore ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</section>

	<?php if ( 'me' !== $scope && $sum['people'] ) : ?>
	<section class="ecl-rsec">
		<h3><?php esc_html_e( '7. Beban kerja per PIC', 'eventchecklist' ); ?></h3>
		<table class="ecl-table ecl-table--report">
			<thead><tr><th><?php esc_html_e( 'PIC', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Tugas', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Selesai', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Telat', 'eventchecklist' ); ?></th><th style="width:30%"><?php esc_html_e( 'Progress', 'eventchecklist' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $sum['people'] as $uid => $p ) : ?>
					<tr>
						<td><?php echo $uid ? ecl_avatar( $uid ) . ' ' . esc_html( ecl_user_name( $uid ) ) : '<em class="ecl-muted">' . esc_html__( 'Belum ada PIC', 'eventchecklist' ) . '</em>'; // phpcs:ignore ?></td>
						<td><?php echo (int) $p['total']; ?></td>
						<td><?php echo (int) $p['done']; ?></td>
						<td class="<?php echo $p['overdue'] ? 'is-late' : ''; ?>"><?php echo (int) $p['overdue']; ?></td>
						<td><span class="ecl-cellbar"><?php echo ecl_bar( $p['pct'] ); // phpcs:ignore ?><b><?php echo (int) $p['pct']; ?>%</b></span></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</section>
	<?php endif; ?>

	<footer class="ecl-report__f">
		<span><?php echo esc_html( get_bloginfo( 'name' ) ); ?> · Event Checklist Pro</span>
		<span><?php esc_html_e( 'Ketua Event', 'eventchecklist' ); ?>: ____________________</span>
		<span><?php esc_html_e( 'Sekretaris', 'eventchecklist' ); ?>: ____________________</span>
	</footer>
</article>
