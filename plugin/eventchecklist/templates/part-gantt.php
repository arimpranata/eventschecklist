<?php
/**
 * Gantt / garis waktu view for dated modules.
 *
 * @package EventChecklist
 * @var object $event
 * @var string $module
 * @var array  $def
 * @var array  $items
 * @var array  $ctx
 * @var array  $base
 */

defined( 'ABSPATH' ) || exit;

$day   = DAY_IN_SECONDS;
$today = ecl_today();
$rows  = array();
$nodue = array();
foreach ( $items as $it ) {
	if ( empty( $it->deadline ) ) {
		$nodue[] = $it;
		continue;
	}
	$start = ! empty( $it->start_date ) && $it->start_date <= $it->deadline ? $it->start_date : $it->deadline;
	$rows[] = array( 'it' => $it, 's' => $start, 'e' => $it->deadline );
}
usort(
	$rows,
	static function ( $a, $b ) {
		return array( $a['s'], $a['e'] ) <=> array( $b['s'], $b['e'] );
	}
);

if ( ! $rows ) : ?>
	<div class="ecl-card ecl-empty">
		<?php echo ecl_icon( 'calendar' ); // phpcs:ignore ?>
		<p><?php esc_html_e( 'Belum ada agenda yang punya deadline. Isi tanggal mulai dan deadline agar tampil di garis waktu.', 'eventchecklist' ); ?></p>
	</div>
	<?php
	return;
endif;

$ev_s = ! empty( $event->start_date ) ? $event->start_date : '';
$ev_e = ! empty( $event->end_date ) ? $event->end_date : $ev_s;

$min = $today;
$max = $today;
foreach ( $rows as $r ) {
	$min = min( $min, $r['s'] );
	$max = max( $max, $r['e'] );
}
if ( $ev_s ) {
	$min = min( $min, $ev_s );
	$max = max( $max, $ev_e );
}
// Pad and snap the start to a Monday so weekend shading lines up.
$t0 = strtotime( $min ) - 3 * $day;
$t0 = strtotime( 'monday this week', $t0 );
$t1 = strtotime( $max ) + 10 * $day;
$n  = (int) round( ( $t1 - $t0 ) / $day ) + 1;
$off = static function ( $date ) use ( $t0, $day ) {
	return (int) round( ( strtotime( $date ) - $t0 ) / $day );
};

$span = ( strtotime( $max ) - strtotime( $min ) ) / $day;
$zoom = $span <= 45 ? 'day' : ( $span <= 200 ? 'week' : 'month' );

// Calendar header: months and weeks.
$months = array();
$weeks  = array();
for ( $i = 0; $i < $n; $i++ ) {
	$ts  = $t0 + $i * $day;
	$key = gmdate( 'Y-m', $ts );
	if ( ! isset( $months[ $key ] ) ) {
		$months[ $key ] = array( 'start' => $i, 'len' => 0, 'ts' => $ts );
	}
	$months[ $key ]['len']++;
	if ( 0 === $i % 7 ) {
		$weeks[] = array( 'start' => $i, 'ts' => $ts );
	}
}
$any_edit = false;
foreach ( $rows as $r ) {
	if ( ECL_Access::can_edit_item( $r['it'] ) ) {
		$any_edit = true;
		break;
	}
}
$t_today = $off( $today );
$t_ev_s  = $ev_s ? $off( $ev_s ) : null;
$t_ev_e  = $ev_s ? $off( $ev_e ) : null;
?>
<div class="ecl-g" data-ecl-gantt data-zoom="<?php echo esc_attr( $zoom ); ?>" data-today="<?php echo (int) $t_today; ?>" data-t0="<?php echo esc_attr( gmdate( 'Y-m-d', $t0 ) ); ?>" data-today-date="<?php echo esc_attr( $today ); ?>" style="--n:<?php echo (int) $n; ?>">
	<div class="ecl-g__bar-top">
		<div class="ecl-g__legend">
			<?php foreach ( $def['statuses'] as $sk => $st ) : ?>
				<span style="--c:<?php echo esc_attr( $st['color'] ); ?>"><i></i><?php echo esc_html( $st['label'] ); ?></span>
			<?php endforeach; ?>
			<span class="is-late"><i></i><?php esc_html_e( 'Terlambat', 'eventchecklist' ); ?></span>
			<span class="is-ms"><i></i><?php esc_html_e( 'Milestone (1 hari)', 'eventchecklist' ); ?></span>
		</div>
		<div class="ecl-g__tools">
			<div class="ecl-seg ecl-seg--text" role="group" aria-label="<?php esc_attr_e( 'Skala', 'eventchecklist' ); ?>">
				<button type="button" data-zoom="day"><?php esc_html_e( 'Hari', 'eventchecklist' ); ?></button>
				<button type="button" data-zoom="week"><?php esc_html_e( 'Minggu', 'eventchecklist' ); ?></button>
				<button type="button" data-zoom="month"><?php esc_html_e( 'Bulan', 'eventchecklist' ); ?></button>
			</div>
			<button type="button" class="ecl-btn ecl-btn--sm" data-ecl-today><?php echo ecl_icon( 'calendar' ); // phpcs:ignore ?> <?php esc_html_e( 'Hari ini', 'eventchecklist' ); ?></button>
		</div>
	</div>

	<?php if ( $any_edit ) : ?>
		<p class="ecl-g__help" id="ecl-g-help"><?php esc_html_e( 'Geser bar untuk memindahkan jadwal, tarik ujung kiri/kanan untuk mengubah tanggal mulai atau deadline. Tarik titik kecil di sisi kanan belah ketupat untuk menjadikannya rentang tanggal. Dengan keyboard: fokus pada bar, lalu ← → memindahkan 1 hari, Shift + ← → mengubah deadline.', 'eventchecklist' ); ?></p>
	<?php endif; ?>
	<div class="ecl-g__scroll" tabindex="0" aria-label="<?php esc_attr_e( 'Garis waktu, geser ke samping untuk melihat tanggal lain', 'eventchecklist' ); ?>">
		<div class="ecl-g__grid">
			<div class="ecl-g__head">
				<div class="ecl-g__corner"><?php echo esc_html( $def['singular'] ); ?> <small><?php echo (int) count( $rows ); ?></small></div>
				<div class="ecl-g__cal">
					<div class="ecl-g__months">
						<?php foreach ( $months as $m ) : ?>
							<span style="--x:<?php echo (int) $m['start']; ?>;--w:<?php echo (int) $m['len']; ?>"><b><?php echo esc_html( date_i18n( 'F Y', $m['ts'] ) ); ?></b></span>
						<?php endforeach; ?>
					</div>
					<div class="ecl-g__weeks">
						<?php foreach ( $weeks as $w ) : ?>
							<span style="--x:<?php echo (int) $w['start']; ?>"><?php echo esc_html( gmdate( 'j', $w['ts'] ) ); ?><em> <?php echo esc_html( date_i18n( 'M', $w['ts'] ) ); ?></em></span>
						<?php endforeach; ?>
					</div>
					<div class="ecl-g__days">
						<?php
						for ( $i = 0; $i < $n; $i++ ) :
							$ts  = $t0 + $i * $day;
							$dow = (int) gmdate( 'N', $ts );
							?>
							<span class="<?php echo $dow >= 6 ? 'is-we' : ''; ?><?php echo $i === $t_today ? ' is-today' : ''; ?>"><small><?php echo esc_html( mb_substr( date_i18n( 'D', $ts ), 0, 2 ) ); ?></small><?php echo esc_html( gmdate( 'j', $ts ) ); ?></span>
						<?php endfor; ?>
					</div>
					<?php if ( null !== $t_ev_s ) : ?>
						<span class="ecl-g__flag ecl-g__flag--ev" style="--x:<?php echo (int) $t_ev_s; ?>"><?php esc_html_e( 'Hari H', 'eventchecklist' ); ?></span>
					<?php endif; ?>
					<?php if ( $t_today >= 0 && $t_today < $n ) : ?>
						<span class="ecl-g__flag ecl-g__flag--now" style="--x:<?php echo (int) $t_today; ?>"><?php esc_html_e( 'Hari ini', 'eventchecklist' ); ?></span>
					<?php endif; ?>
				</div>
			</div>

			<div class="ecl-g__body">
				<?php if ( null !== $t_ev_s ) : ?>
					<i class="ecl-g__event" style="--x:<?php echo (int) $t_ev_s; ?>;--w:<?php echo (int) ( $t_ev_e - $t_ev_s + 1 ); ?>" aria-hidden="true"></i>
				<?php endif; ?>
				<?php if ( $t_today >= 0 && $t_today < $n ) : ?>
					<i class="ecl-g__now" style="--x:<?php echo (int) $t_today; ?>" aria-hidden="true"></i>
				<?php endif; ?>

				<?php
				foreach ( $rows as $r ) :
					$it   = $r['it'];
					$st   = ECL_Modules::status( $module, $it->status );
					$p    = ECL_Modules::item_progress( $it );
					$x    = $off( $r['s'] );
					$w    = $off( $r['e'] ) - $x + 1;
					$late = ECL_Modules::is_overdue( $it );
					$ms   = 1 === $w;
					$url  = ECL_Frontend::url( array_merge( $base, array( 'ecl_item' => $it->id ) ) );
					$div  = $it->division_id && isset( $ctx['divisions'][ $it->division_id ] ) ? $ctx['divisions'][ $it->division_id ] : '';
					$rng  = $ms ? ecl_date( $r['e'], 'j M' ) : ecl_date( $r['s'], 'j M' ) . ' – ' . ecl_date( $r['e'], 'j M' );
					$tip  = $it->title . ' · ' . ( $ms ? ecl_date( $r['e'] ) : ecl_date( $r['s'] ) . ' – ' . ecl_date( $r['e'] ) ) . ' · ' . $st['label'] . ( $p >= 0 ? ' · ' . $p . '%' : '' );
					$late_days = $late ? (int) round( ( strtotime( $today ) - strtotime( $it->deadline ) ) / $day ) : 0;
					$editable  = ECL_Access::can_edit_item( $it );
					$drag      = $editable ? sprintf(
						' data-ecl-drag-date="%d" data-x="%d" data-w="%d" data-pct="%d" data-done="%d" data-has-start="%d" aria-describedby="ecl-g-help"',
						(int) $it->id,
						$x,
						$w,
						$p,
						ECL_Modules::is_done( $it ) ? 1 : 0,
						isset( $def['fields']['start_date'] ) && ! empty( $it->start_date ) ? 1 : 0
					) : '';
					?>
					<div class="ecl-g__row<?php echo $late ? ' is-late' : ''; ?>">
						<div class="ecl-g__lab">
							<a href="<?php echo esc_url( $url ); ?>" title="<?php echo esc_attr( $it->title ); ?>"><?php echo esc_html( $it->title ); ?></a>
							<small>
								<i style="--c:<?php echo esc_attr( $st['color'] ); ?>"></i><?php echo esc_html( $st['label'] ); ?>
								<?php if ( $div ) : ?> · <?php echo esc_html( $div ); ?><?php endif; ?>
							</small>
							<?php echo $it->assignee_id ? ecl_avatar( $it->assignee_id ) : ''; // phpcs:ignore ?>
						</div>
						<div class="ecl-g__lane">
							<?php if ( $ms ) : ?>
								<a class="ecl-g__ms<?php echo $editable ? ' is-edit' : ''; ?>"<?php echo $drag; // phpcs:ignore ?> href="<?php echo esc_url( $url ); ?>" style="--x:<?php echo (int) $x; ?>;--c:<?php echo esc_attr( $st['color'] ); ?>" title="<?php echo esc_attr( $tip ); ?>" aria-label="<?php echo esc_attr( $tip ); ?>"><?php if ( $editable && isset( $def['fields']['start_date'] ) ) : ?><i class="ecl-g__h ecl-g__h--ms" data-h="r" aria-hidden="true"></i><?php endif; ?></a>
							<?php else : ?>
								<a class="ecl-g__b<?php echo $editable ? ' is-edit' : ''; ?>"<?php echo $drag; // phpcs:ignore ?> href="<?php echo esc_url( $url ); ?>" style="--x:<?php echo (int) $x; ?>;--w:<?php echo (int) $w; ?>;--c:<?php echo esc_attr( $st['color'] ); ?>" title="<?php echo esc_attr( $tip ); ?>" aria-label="<?php echo esc_attr( $tip ); ?>">
									<span style="width:<?php echo (int) max( 0, $p ); ?>%"></span>
									<?php if ( $editable ) : ?>
										<?php if ( isset( $def['fields']['start_date'] ) ) : ?><i class="ecl-g__h ecl-g__h--l" data-h="l" aria-hidden="true"></i><?php endif; ?>
										<i class="ecl-g__h ecl-g__h--r" data-h="r" aria-hidden="true"></i>
									<?php endif; ?>
								</a>
							<?php endif; ?>
							<span class="ecl-g__txt" data-late-label="<?php echo esc_attr__( 'terlambat %d hari', 'eventchecklist' ); ?>" style="--x:<?php echo (int) ( $x + $w ); ?>">
								<?php echo esc_html( $rng ); ?><?php echo $p >= 0 ? ' · ' . (int) $p . '%' : ''; ?>
								<?php if ( $late ) : ?><b><?php echo esc_html( sprintf( /* translators: %d days */ _n( 'terlambat %d hari', 'terlambat %d hari', $late_days, 'eventchecklist' ), $late_days ) ); ?></b><?php endif; ?>
							</span>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>

	<?php if ( $nodue ) : ?>
		<p class="ecl-g__nodue">
			<?php echo esc_html( sprintf( /* translators: %d count */ _n( '%d item belum punya deadline:', '%d item belum punya deadline:', count( $nodue ), 'eventchecklist' ), count( $nodue ) ) ); ?>
			<?php
			$links = array();
			foreach ( $nodue as $it ) {
				$links[] = '<a href="' . esc_url( ECL_Frontend::url( array_merge( $base, array( 'ecl_item' => $it->id ) ) ) ) . '">' . esc_html( $it->title ) . '</a>';
			}
			echo implode( ', ', $links ); // phpcs:ignore
			?>
		</p>
	<?php endif; ?>
</div>
