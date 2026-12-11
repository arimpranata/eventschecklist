<?php
/**
 * Module list (table / board).
 *
 * @package EventChecklist
 * @var object $event
 * @var string $module
 */

defined( 'ABSPATH' ) || exit;

$def      = ECL_Modules::get( $module );
$f_status = sanitize_key( ECL_Frontend::q( 'ecl_status' ) );
$f_div    = absint( ECL_Frontend::q( 'ecl_div' ) );
$f_user   = absint( ECL_Frontend::q( 'ecl_user' ) );
$f_search = ECL_Frontend::q( 'ecl_s' );
$f_late   = '1' === ECL_Frontend::q( 'ecl_late' );
$layout   = ECL_Frontend::q( 'ecl_layout' );
$can_gantt = isset( $def['fields']['deadline'] ) && empty( $def['roster'] );
$layouts   = $can_gantt ? array( 'list', 'board', 'gantt' ) : array( 'list', 'board' );
$layout    = in_array( $layout, $layouts, true ) ? $layout : ( 'timeline' === $module ? 'gantt' : ( ! empty( $def['board'] ) ? 'board' : 'list' ) );

$args = ECL_Access::scope_query(
	$event->id,
	$module,
	array(
		'event_id'    => $event->id,
		'module'      => $module,
		'status'      => $f_status,
		'division_id' => $f_div ? $f_div : '',
		'assignee_id' => $f_user ? $f_user : '',
		'search'      => $f_search,
	)
);
$items = ECL_Repo::items( $args );
if ( $f_late ) {
	$items = array_values( array_filter( $items, array( 'ECL_Modules', 'is_overdue' ) ) );
}
$all_items = ( $f_status || $f_div || $f_user || $f_search || $f_late ) ? ECL_Repo::items( ECL_Access::scope_query( $event->id, $module, array( 'event_id' => $event->id, 'module' => $module ) ) ) : $items;

$ctx = array(
	'divisions' => ECL_Repo::options( $event->id, 'division' ),
	'vendors'   => ECL_Repo::options( $event->id, 'vendor' ),
);
$users      = ECL_Repo::member_users( $event->id );
$can_create = ECL_Access::can_create( $event->id, $module );
$fcounts    = ECL_Repo::file_counts( $event->id );
$by_status  = array();
foreach ( $all_items as $it ) {
	$by_status[ $it->status ] = isset( $by_status[ $it->status ] ) ? $by_status[ $it->status ] + 1 : 1;
}
$thumbs = array();
if ( 'design' === $module && 'board' === $layout ) {
	foreach ( ECL_Repo::files( array( 'event_id' => $event->id ) ) as $f ) {
		if ( ! isset( $thumbs[ (int) $f->item_id ] ) && ECL_Files::is_image( $f ) ) {
			$thumbs[ (int) $f->item_id ] = $f;
		}
	}
}
$base   = array( 'ecl_event' => $event->id, 'ecl_module' => $module );
$filter = array_filter( array( 'ecl_status' => $f_status, 'ecl_div' => $f_div, 'ecl_user' => $f_user, 'ecl_s' => $f_search, 'ecl_late' => $f_late ? 1 : '' ) );
$total_plan   = 0;
$total_actual = 0;
foreach ( $items as $it ) {
	$total_plan   += (float) $it->amount_plan;
	$total_actual += (float) $it->amount_actual;
}
$has_money = isset( $def['fields']['amount_plan'] );
$export    = wp_nonce_url( admin_url( 'admin-post.php?action=ecl_export_csv&event_id=' . $event->id . '&module=' . $module ), 'ecl_export', '_ecl_nonce' );
?>
<header class="ecl-head" style="--mc:<?php echo esc_attr( $def['color'] ); ?>">
	<div class="ecl-head__mod">
		<span class="ecl-mod__i"><?php echo ecl_icon( 'team_support' === $module ? 'support' : ( 'team_core' === $module ? 'team' : $def['icon'] ) ); // phpcs:ignore ?></span>
		<div>
			<p class="ecl-eyebrow"><a href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $event->id ) ) ); ?>"><?php echo esc_html( $event->title ); ?></a></p>
			<h1><?php echo esc_html( $def['label'] ); ?></h1>
			<p class="ecl-sub"><?php echo esc_html( $def['desc'] ); ?></p>
		</div>
	</div>
	<div class="ecl-head__act">
		<div class="ecl-seg" role="group" aria-label="<?php esc_attr_e( 'Tampilan', 'eventchecklist' ); ?>">
			<a class="<?php echo 'list' === $layout ? 'is-on' : ''; ?>" href="<?php echo esc_url( ECL_Frontend::url( array_merge( $base, $filter, array( 'ecl_layout' => 'list' ) ) ) ); ?>" title="<?php esc_attr_e( 'Tabel', 'eventchecklist' ); ?>"><?php echo ecl_icon( 'list' ); // phpcs:ignore ?><span><?php esc_html_e( 'Tabel', 'eventchecklist' ); ?></span></a>
			<a class="<?php echo 'board' === $layout ? 'is-on' : ''; ?>" href="<?php echo esc_url( ECL_Frontend::url( array_merge( $base, $filter, array( 'ecl_layout' => 'board' ) ) ) ); ?>" title="<?php esc_attr_e( 'Board', 'eventchecklist' ); ?>"><?php echo ecl_icon( 'board' ); // phpcs:ignore ?><span><?php esc_html_e( 'Board', 'eventchecklist' ); ?></span></a>
			<?php if ( $can_gantt ) : ?>
				<a class="<?php echo 'gantt' === $layout ? 'is-on' : ''; ?>" href="<?php echo esc_url( ECL_Frontend::url( array_merge( $base, $filter, array( 'ecl_layout' => 'gantt' ) ) ) ); ?>" title="<?php esc_attr_e( 'Garis waktu', 'eventchecklist' ); ?>"><?php echo ecl_icon( 'gantt' ); // phpcs:ignore ?><span><?php esc_html_e( 'Garis waktu', 'eventchecklist' ); ?></span></a>
			<?php endif; ?>
		</div>
		<a class="ecl-btn" href="<?php echo esc_url( $export ); ?>"><?php echo ecl_icon( 'download' ); // phpcs:ignore ?> CSV</a>
		<?php if ( $can_create ) : ?>
			<a class="ecl-btn ecl-btn--primary" href="<?php echo esc_url( ECL_Frontend::url( array_merge( $base, array( 'ecl_do' => 'new' ) ) ) ); ?>"><?php echo ecl_icon( 'plus' ); // phpcs:ignore ?> <?php echo esc_html( sprintf( /* translators: %s singular */ __( 'Tambah %s', 'eventchecklist' ), $def['singular'] ) ); ?></a>
		<?php endif; ?>
	</div>
</header>

<nav class="ecl-chips" aria-label="<?php esc_attr_e( 'Filter status', 'eventchecklist' ); ?>">
	<a class="ecl-chip<?php echo ! $f_status && ! $f_late ? ' is-on' : ''; ?>" href="<?php echo esc_url( ECL_Frontend::url( array_merge( $base, array( 'ecl_layout' => $layout ) ) ) ); ?>"><?php esc_html_e( 'Semua', 'eventchecklist' ); ?> <b><?php echo (int) count( $all_items ); ?></b></a>
	<?php foreach ( $def['statuses'] as $sk => $s ) : ?>
		<a class="ecl-chip<?php echo $f_status === $sk ? ' is-on' : ''; ?>" style="--c:<?php echo esc_attr( $s['color'] ); ?>" href="<?php echo esc_url( ECL_Frontend::url( array_merge( $base, array( 'ecl_status' => $sk, 'ecl_layout' => $layout ) ) ) ); ?>"><i></i><?php echo esc_html( $s['label'] ); ?> <b><?php echo (int) ( isset( $by_status[ $sk ] ) ? $by_status[ $sk ] : 0 ); ?></b></a>
	<?php endforeach; ?>
	<?php if ( empty( $def['roster'] ) ) : ?>
		<a class="ecl-chip ecl-chip--late<?php echo $f_late ? ' is-on' : ''; ?>" href="<?php echo esc_url( ECL_Frontend::url( array_merge( $base, array( 'ecl_late' => 1, 'ecl_layout' => $layout ) ) ) ); ?>"><?php esc_html_e( 'Terlambat', 'eventchecklist' ); ?></a>
	<?php endif; ?>
</nav>

<form class="ecl-filters" method="get" action="<?php echo esc_url( ECL_Auth::page_url( 'app' ) ); ?>">
	<?php
	foreach ( $base as $k => $v ) {
		echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
	}
	$pages = (array) get_option( 'ecl_pages', array() );
	if ( ! get_option( 'permalink_structure' ) && ! empty( $pages['app'] ) ) {
		echo '<input type="hidden" name="page_id" value="' . (int) $pages['app'] . '">';
	}
	?>
	<input type="hidden" name="ecl_layout" value="<?php echo esc_attr( $layout ); ?>">
	<?php if ( $f_status ) : ?><input type="hidden" name="ecl_status" value="<?php echo esc_attr( $f_status ); ?>"><?php endif; ?>
	<label class="ecl-search"><?php echo ecl_icon( 'search' ); // phpcs:ignore ?><input type="search" name="ecl_s" value="<?php echo esc_attr( $f_search ); ?>" placeholder="<?php esc_attr_e( 'Cari judul, catatan…', 'eventchecklist' ); ?>"></label>
	<?php if ( isset( $def['fields']['division_id'] ) && $ctx['divisions'] ) : ?>
		<select name="ecl_div" data-ecl-autosubmit><option value=""><?php esc_html_e( 'Semua divisi', 'eventchecklist' ); ?></option>
			<?php foreach ( $ctx['divisions'] as $k => $l ) : ?><option value="<?php echo (int) $k; ?>" <?php selected( $f_div, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?>
		</select>
	<?php endif; ?>
	<?php if ( isset( $def['fields']['assignee_id'] ) && $users ) : ?>
		<select name="ecl_user" data-ecl-autosubmit><option value=""><?php esc_html_e( 'Semua PIC', 'eventchecklist' ); ?></option>
			<?php foreach ( $users as $k => $l ) : ?><option value="<?php echo (int) $k; ?>" <?php selected( $f_user, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?>
		</select>
	<?php endif; ?>
	<button class="ecl-btn" type="submit"><?php esc_html_e( 'Filter', 'eventchecklist' ); ?></button>
	<?php if ( $filter ) : ?><a class="ecl-link" href="<?php echo esc_url( ECL_Frontend::url( array_merge( $base, array( 'ecl_layout' => $layout ) ) ) ); ?>"><?php esc_html_e( 'Reset', 'eventchecklist' ); ?></a><?php endif; ?>
</form>

<?php if ( ! $items ) : ?>
	<div class="ecl-card ecl-empty">
		<?php echo ecl_icon( $def['icon'] ); // phpcs:ignore ?>
		<p><?php echo $filter ? esc_html__( 'Tidak ada data yang cocok dengan filter.', 'eventchecklist' ) : esc_html__( 'Belum ada data di modul ini.', 'eventchecklist' ); ?></p>
		<?php if ( $can_create && ! $filter ) : ?>
			<a class="ecl-btn ecl-btn--primary" href="<?php echo esc_url( ECL_Frontend::url( array_merge( $base, array( 'ecl_do' => 'new' ) ) ) ); ?>"><?php echo ecl_icon( 'plus' ); // phpcs:ignore ?> <?php echo esc_html( sprintf( /* translators: %s singular */ __( 'Tambah %s', 'eventchecklist' ), $def['singular'] ) ); ?></a>
		<?php endif; ?>
	</div>
<?php elseif ( 'gantt' === $layout ) : ?>
	<?php ecl_template( 'part-gantt', array( 'event' => $event, 'module' => $module, 'def' => $def, 'items' => $items, 'ctx' => $ctx, 'base' => $base, 'filter' => $filter ) ); ?>
<?php elseif ( 'board' === $layout ) : ?>
	<div class="ecl-board">
		<?php foreach ( $def['statuses'] as $sk => $s ) : ?>
			<?php
			$col = array_filter(
				$items,
				static function ( $i ) use ( $sk ) {
					return $i->status === $sk;
				}
			);
			if ( $f_status && $f_status !== $sk ) {
				continue;
			}
			?>
			<section class="ecl-col" data-status="<?php echo esc_attr( $sk ); ?>" style="--c:<?php echo esc_attr( $s['color'] ); ?>">
				<h3><i></i><?php echo esc_html( $s['label'] ); ?> <b><?php echo (int) count( $col ); ?></b></h3>
				<div class="ecl-col__list" data-ecl-drop="<?php echo esc_attr( $sk ); ?>">
					<?php
					foreach ( $col as $it ) :
						$can_upd = ECL_Access::can_update_item( $it );
						$p       = ECL_Modules::item_progress( $it );
						?>
						<a class="ecl-kcard<?php echo ECL_Modules::is_overdue( $it ) ? ' is-late' : ''; ?>" href="<?php echo esc_url( ECL_Frontend::url( array_merge( $base, array( 'ecl_item' => $it->id ) ) ) ); ?>" <?php echo $can_upd ? 'draggable="true" data-ecl-drag="' . (int) $it->id . '"' : ''; ?>>
							<?php if ( isset( $thumbs[ (int) $it->id ] ) ) : ?>
								<img class="ecl-kcard__img" src="<?php echo esc_url( ECL_Files::url( $thumbs[ (int) $it->id ], true ) ); ?>" alt="" loading="lazy">
							<?php endif; ?>
							<strong><?php echo esc_html( $it->title ); ?></strong>
							<span class="ecl-kcard__meta">
								<?php
								if ( 'design' === $module ) {
									echo ECL_Frontend::cell( $it, 'meta:design_type', $ctx ); // phpcs:ignore
									echo ! empty( $it->meta['dimension'] ) ? ' · ' . esc_html( $it->meta['dimension'] ) : '';
								} elseif ( $has_money ) {
									echo esc_html( ecl_money( $it->amount_plan ) );
								} elseif ( $it->division_id && isset( $ctx['divisions'][ $it->division_id ] ) ) {
									echo esc_html( $ctx['divisions'][ $it->division_id ] );
								}
								?>
							</span>
							<span class="ecl-kcard__foot">
								<?php echo $it->assignee_id ? ecl_avatar( $it->assignee_id ) : '<span></span>'; // phpcs:ignore ?>
								<?php if ( ! empty( $fcounts[ (int) $it->id ] ) ) : ?><small><?php echo ecl_icon( 'file' ); // phpcs:ignore ?><?php echo (int) $fcounts[ (int) $it->id ]; ?></small><?php endif; ?>
								<?php if ( ! empty( $it->meta['revision'] ) ) : ?><small>Rev <?php echo (int) $it->meta['revision']; ?></small><?php endif; ?>
								<?php if ( $it->deadline ) : ?><small class="ecl-kcard__due"><?php echo ecl_icon( 'clock' ); // phpcs:ignore ?><?php echo esc_html( ecl_date( $it->deadline, 'j M' ) ); ?></small><?php endif; ?>
							</span>
						</a>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endforeach; ?>
	</div>
<?php else : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ecl-card ecl-card--flush">
		<input type="hidden" name="action" value="ecl_bulk_status">
		<?php wp_nonce_field( 'ecl_bulk_status', '_ecl_nonce' ); ?>
		<div class="ecl-table-wrap">
			<table class="ecl-table">
				<thead>
					<tr>
						<th class="ecl-table__cb"><input type="checkbox" data-ecl-checkall aria-label="<?php esc_attr_e( 'Pilih semua', 'eventchecklist' ); ?>"></th>
						<?php
						foreach ( $def['columns'] as $col ) :
							$k = 0 === strpos( $col, 'meta:' ) ? substr( $col, 5 ) : $col;
							$l = 'status' === $k ? __( 'Status', 'eventchecklist' ) : ( isset( $def['fields'][ $k ]['label'] ) ? $def['fields'][ $k ]['label'] : $k );
							?>
							<th class="ecl-col-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $l ); ?></th>
						<?php endforeach; ?>
						<th><span class="screen-reader-text"><?php esc_html_e( 'File', 'eventchecklist' ); ?></span></th>
					</tr>
				</thead>
				<tbody>
					<?php
					foreach ( $items as $it ) :
						$url     = ECL_Frontend::url( array_merge( $base, array( 'ecl_item' => $it->id ) ) );
						$can_upd = ECL_Access::can_update_item( $it );
						?>
						<tr class="<?php echo ECL_Modules::is_overdue( $it ) ? 'is-late' : ''; ?>" data-ecl-row="<?php echo esc_url( $url ); ?>">
							<td class="ecl-table__cb"><?php if ( $can_upd ) : ?><input type="checkbox" name="ids[]" value="<?php echo (int) $it->id; ?>" aria-label="<?php esc_attr_e( 'Pilih', 'eventchecklist' ); ?>"><?php endif; ?></td>
							<?php foreach ( $def['columns'] as $col ) : ?>
								<td class="ecl-col-<?php echo esc_attr( str_replace( 'meta:', '', $col ) ); ?>">
									<?php if ( 'status' === $col && $can_upd ) : ?>
										<select class="ecl-qstatus" data-ecl-status="<?php echo (int) $it->id; ?>" style="--c:<?php echo esc_attr( ECL_Modules::status( $module, $it->status )['color'] ); ?>" aria-label="<?php esc_attr_e( 'Ubah status', 'eventchecklist' ); ?>">
											<?php foreach ( $def['statuses'] as $sk => $s ) : ?>
												<option value="<?php echo esc_attr( $sk ); ?>" data-color="<?php echo esc_attr( $s['color'] ); ?>" <?php selected( $it->status, $sk ); ?> <?php disabled( ! ECL_Access::can_set_status( $it, $sk ) ); ?>><?php echo esc_html( $s['label'] ); ?></option>
											<?php endforeach; ?>
										</select>
									<?php elseif ( 'title' === $col ) : ?>
										<a href="<?php echo esc_url( $url ); ?>"><?php echo ECL_Frontend::cell( $it, $col, $ctx ); // phpcs:ignore ?></a>
										<?php if ( 'medium' !== $it->priority && isset( $def['fields']['priority'] ) ) : ?> <?php echo ECL_Frontend::cell( $it, 'priority', $ctx ); // phpcs:ignore ?><?php endif; ?>
									<?php else : ?>
										<?php echo ECL_Frontend::cell( $it, $col, $ctx ); // phpcs:ignore ?>
									<?php endif; ?>
								</td>
							<?php endforeach; ?>
							<td class="ecl-muted"><?php echo ! empty( $fcounts[ (int) $it->id ] ) ? ecl_icon( 'file' ) . (int) $fcounts[ (int) $it->id ] : ''; // phpcs:ignore ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
				<?php if ( $has_money ) : ?>
					<tfoot>
						<tr>
							<td></td>
							<?php foreach ( $def['columns'] as $i => $col ) : ?>
								<td>
									<?php
									if ( 0 === $i ) {
										echo '<strong>' . esc_html__( 'Total', 'eventchecklist' ) . '</strong>';
									} elseif ( 'amount_plan' === $col ) {
										echo '<strong>' . esc_html( ecl_money( $total_plan ) ) . '</strong>';
									} elseif ( 'amount_actual' === $col ) {
										echo '<strong>' . esc_html( ecl_money( $total_actual ) ) . '</strong>';
									}
									?>
								</td>
							<?php endforeach; ?>
							<td></td>
						</tr>
					</tfoot>
				<?php endif; ?>
			</table>
		</div>
		<div class="ecl-bulk">
			<label><?php esc_html_e( 'Ubah status terpilih:', 'eventchecklist' ); ?>
				<select name="bulk_status">
					<?php foreach ( $def['statuses'] as $sk => $s ) : ?><option value="<?php echo esc_attr( $sk ); ?>"><?php echo esc_html( $s['label'] ); ?></option><?php endforeach; ?>
				</select>
			</label>
			<button class="ecl-btn" type="submit"><?php esc_html_e( 'Terapkan', 'eventchecklist' ); ?></button>
		</div>
	</form>
<?php endif; ?>
