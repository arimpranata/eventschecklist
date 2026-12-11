<?php
/**
 * Members & access control of an event.
 *
 * @package EventChecklist
 * @var object $event
 */

defined( 'ABSPATH' ) || exit;

$members   = ECL_Repo::members( $event->id );
$roles     = ECL_Modules::event_roles();
$grantable = ECL_Access::grantable_roles( $event->id );
$manage    = ECL_Access::can_manage_event( $event->id );
$divisions = ECL_Repo::options( $event->id, 'division' );
$vendors   = ECL_Repo::options( $event->id, 'vendor' );
$role_desc = array(
	'chair'         => __( 'Melihat & mengelola semua modul, menyetujui RAB/vendor/desain, laporan lengkap.', 'eventchecklist' ),
	'admin'         => __( 'Sama seperti Ketua: kelola anggota, data, dan persetujuan.', 'eventchecklist' ),
	'division_lead' => __( 'Kelola item divisinya, setujui desain, lihat laporan divisi.', 'eventchecklist' ),
	'team'          => __( 'Tambah & kerjakan item; edit item miliknya / divisinya.', 'eventchecklist' ),
	'vendor'        => __( 'Hanya item yang terhubung ke vendornya + timeline; update status & upload file.', 'eventchecklist' ),
	'viewer'        => __( 'Hanya melihat (tanpa RAB, sponsor, vendor).', 'eventchecklist' ),
);
?>
<header class="ecl-head">
	<div>
		<p class="ecl-eyebrow"><a href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $event->id ) ) ); ?>"><?php echo esc_html( $event->title ); ?></a></p>
		<h1><?php esc_html_e( 'Anggota & Hak Akses', 'eventchecklist' ); ?></h1>
		<p class="ecl-sub"><?php esc_html_e( 'Atur siapa yang dapat melihat, mengerjakan, dan menyetujui pekerjaan di event ini.', 'eventchecklist' ); ?></p>
	</div>
</header>

<div class="ecl-grid ecl-grid--detail">
	<section class="ecl-card ecl-card--flush">
		<div class="ecl-table-wrap">
			<table class="ecl-table">
				<thead><tr><th><?php esc_html_e( 'Anggota', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Peran', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Divisi / Vendor', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Jabatan', 'eventchecklist' ); ?></th><?php if ( $manage ) : ?><th></th><?php endif; ?></tr></thead>
				<tbody>
				<?php
				foreach ( $members as $m ) :
					$name = $m->user_id ? ecl_user_name( $m->user_id ) : $m->email;
					$fid  = 'm' . (int) $m->id;
					?>
					<tr>
						<td>
							<span class="ecl-person"><?php echo ecl_avatar( $m->user_id, $name ); // phpcs:ignore ?><span><strong><?php echo esc_html( $name ); ?></strong><small><?php echo $manage ? esc_html( $m->email ) : ''; ?><?php echo ! $m->user_id ? ' · ' . esc_html__( 'undangan tertunda', 'eventchecklist' ) : ''; ?></small></span></span>
						</td>
						<?php if ( $manage && ( isset( $grantable[ $m->role ] ) ) ) : ?>
							<td>
								<select name="role" form="<?php echo esc_attr( $fid ); ?>" aria-label="<?php esc_attr_e( 'Peran', 'eventchecklist' ); ?>">
									<?php foreach ( $grantable as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $m->role, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?>
								</select>
							</td>
							<td>
								<select name="division_id" form="<?php echo esc_attr( $fid ); ?>" aria-label="<?php esc_attr_e( 'Divisi', 'eventchecklist' ); ?>"><option value="0">— <?php esc_html_e( 'Divisi', 'eventchecklist' ); ?> —</option>
									<?php foreach ( $divisions as $k => $l ) : ?><option value="<?php echo (int) $k; ?>" <?php selected( (int) $m->division_id, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?>
								</select>
								<?php if ( $vendors ) : ?>
								<select name="vendor_id" form="<?php echo esc_attr( $fid ); ?>" aria-label="<?php esc_attr_e( 'Vendor', 'eventchecklist' ); ?>"><option value="0">— <?php esc_html_e( 'Vendor', 'eventchecklist' ); ?> —</option>
									<?php foreach ( $vendors as $k => $l ) : ?><option value="<?php echo (int) $k; ?>" <?php selected( (int) $m->vendor_id, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?>
								</select>
								<?php endif; ?>
							</td>
							<td><input type="text" name="position" form="<?php echo esc_attr( $fid ); ?>" value="<?php echo esc_attr( $m->position ); ?>" aria-label="<?php esc_attr_e( 'Jabatan', 'eventchecklist' ); ?>"></td>
							<td class="ecl-nowrap">
								<form id="<?php echo esc_attr( $fid ); ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ecl-inline">
									<input type="hidden" name="action" value="ecl_save_member"><input type="hidden" name="event_id" value="<?php echo (int) $event->id; ?>"><input type="hidden" name="member_id" value="<?php echo (int) $m->id; ?>">
									<?php wp_nonce_field( 'ecl_save_member', '_ecl_nonce' ); ?>
									<button class="ecl-btn ecl-btn--sm" type="submit"><?php esc_html_e( 'Simpan', 'eventchecklist' ); ?></button>
								</form>
								<?php if ( (int) $m->user_id !== (int) $event->owner_id ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ecl-inline" data-ecl-confirm>
									<input type="hidden" name="action" value="ecl_delete_member"><input type="hidden" name="member_id" value="<?php echo (int) $m->id; ?>">
									<?php wp_nonce_field( 'ecl_delete_member', '_ecl_nonce' ); ?>
									<button class="ecl-iconbtn" type="submit" title="<?php esc_attr_e( 'Keluarkan', 'eventchecklist' ); ?>"><?php echo ecl_icon( 'trash' ); // phpcs:ignore ?></button>
								</form>
								<?php endif; ?>
							</td>
						<?php else : ?>
							<td><?php echo ecl_badge( isset( $roles[ $m->role ] ) ? $roles[ $m->role ] : $m->role, 'chair' === $m->role ? '#4f46e5' : '#64748b' ); // phpcs:ignore ?></td>
							<td><?php echo esc_html( 'vendor' === $m->role ? ( $vendors[ $m->vendor_id ] ?? '—' ) : ( $divisions[ $m->division_id ] ?? '—' ) ); ?></td>
							<td><?php echo esc_html( $m->position ? $m->position : '—' ); ?></td>
							<?php if ( $manage ) : ?><td></td><?php endif; ?>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</section>

	<aside class="ecl-stack">
		<?php if ( $manage ) : ?>
			<form class="ecl-card ecl-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<h2 class="ecl-card__t"><?php esc_html_e( 'Undang anggota', 'eventchecklist' ); ?></h2>
				<input type="hidden" name="action" value="ecl_save_member"><input type="hidden" name="event_id" value="<?php echo (int) $event->id; ?>">
				<?php wp_nonce_field( 'ecl_save_member', '_ecl_nonce' ); ?>
				<div class="ecl-fields">
					<div class="ecl-field"><label for="inv-email"><?php esc_html_e( 'Email', 'eventchecklist' ); ?> <span class="ecl-req">*</span></label><input type="email" id="inv-email" name="email" required placeholder="nama@gmail.com"><small class="ecl-help"><?php esc_html_e( 'Belum punya akun? Undangan otomatis aktif saat ia mendaftar/login Google/Facebook dengan email ini.', 'eventchecklist' ); ?></small></div>
					<div class="ecl-field"><label for="inv-role"><?php esc_html_e( 'Peran', 'eventchecklist' ); ?></label>
						<select id="inv-role" name="role">
							<?php foreach ( $grantable as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( 'team', $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?>
						</select>
					</div>
					<div class="ecl-field"><label for="inv-div"><?php esc_html_e( 'Divisi', 'eventchecklist' ); ?></label>
						<select id="inv-div" name="division_id"><option value="0">—</option><?php foreach ( $divisions as $k => $l ) : ?><option value="<?php echo (int) $k; ?>"><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
					</div>
					<?php if ( $vendors ) : ?>
					<div class="ecl-field"><label for="inv-ven"><?php esc_html_e( 'Vendor (untuk peran Vendor)', 'eventchecklist' ); ?></label>
						<select id="inv-ven" name="vendor_id"><option value="0">—</option><?php foreach ( $vendors as $k => $l ) : ?><option value="<?php echo (int) $k; ?>"><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
					</div>
					<?php endif; ?>
					<div class="ecl-field"><label for="inv-pos"><?php esc_html_e( 'Jabatan', 'eventchecklist' ); ?></label><input id="inv-pos" name="position" placeholder="<?php esc_attr_e( 'Koordinator Desain', 'eventchecklist' ); ?>"></div>
				</div>
				<?php ECL_Privacy::notice( 'member_invite', __( 'Undang', 'eventchecklist' ) ); ?>
				<button class="ecl-btn ecl-btn--primary ecl-btn--block" type="submit"><?php esc_html_e( 'Undang', 'eventchecklist' ); ?></button>
			</form>
		<?php endif; ?>
		<section class="ecl-card">
			<h2 class="ecl-card__t"><?php esc_html_e( 'Matriks peran', 'eventchecklist' ); ?></h2>
			<dl class="ecl-roles">
				<?php foreach ( $roles as $k => $l ) : ?>
					<dt><?php echo esc_html( $l ); ?></dt><dd><?php echo esc_html( $role_desc[ $k ] ); ?></dd>
				<?php endforeach; ?>
			</dl>
		</section>
	</aside>
</div>
