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
$invites   = $manage ? ECL_Join::invites( $event->id ) : array();
$requests  = $manage ? ECL_Join::requests( array( 'event_id' => $event->id, 'status' => 'pending' ) ) : array();
$lroles    = ECL_Join::link_roles();
$role_desc = array(
	'chair'         => __( 'Melihat & mengelola semua modul, menyetujui RAB/vendor/desain, laporan lengkap.', 'eventchecklist' ),
	'admin'         => __( 'Sama seperti Ketua: kelola anggota, data, dan persetujuan.', 'eventchecklist' ),
	'division_lead' => __( 'Kelola item divisinya, setujui desain, lihat laporan divisi.', 'eventchecklist' ),
	'team'          => __( 'Tambah & kerjakan item; edit item miliknya / divisinya.', 'eventchecklist' ),
	'team_design'    => __( 'Team bagian Desain: menu bawaan Timeline, Desain, Files, Vendor.', 'eventchecklist' ),
	'team_marketing' => __( 'Team bagian Marketing: menu bawaan Timeline, Desain, Sponsor, Vendor.', 'eventchecklist' ),
	'team_finance'   => __( 'Team bagian Akunting: menu bawaan Timeline, RAB, Vendor, Sponsor, Surat.', 'eventchecklist' ),
	'team_sponsor'   => __( 'Team bagian Sponsorship: menu bawaan Timeline, Proposal Sponsor, Surat, Desain.', 'eventchecklist' ),
	'team_admin'     => __( 'Team bagian Administrasi: menu bawaan Timeline, Surat, Files, Vendor.', 'eventchecklist' ),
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

<?php if ( $requests ) : ?>
<section class="ecl-card ecl-requests" id="requests">
	<div class="ecl-card__h"><h2><?php esc_html_e( 'Permintaan bergabung', 'eventchecklist' ); ?> <span class="ecl-pillcount"><?php echo (int) count( $requests ); ?></span></h2><span class="ecl-muted"><?php esc_html_e( 'Tetapkan peran & divisi lalu setujui.', 'eventchecklist' ); ?></span></div>
	<ul class="ecl-reqs">
		<?php
		foreach ( $requests as $r ) :
			$ru  = get_userdata( $r->user_id );
			$rn  = $ru ? $ru->display_name : '#' . $r->user_id;
			$fid = 'rq' . (int) $r->id;
			?>
			<li class="ecl-jreq">
				<span class="ecl-person"><?php echo ecl_avatar( $r->user_id, $rn ); // phpcs:ignore ?><span><strong><?php echo esc_html( $rn ); ?></strong><small><?php echo esc_html( $ru ? $ru->user_email : '' ); ?> · <?php echo esc_html( human_time_diff( strtotime( $r->created_at ), current_time( 'timestamp' ) ) ); ?> <?php esc_html_e( 'lalu', 'eventchecklist' ); ?></small></span></span>
				<?php if ( $r->message ) : ?><blockquote class="ecl-jreq__msg"><?php echo esc_html( $r->message ); ?></blockquote><?php endif; ?>
				<form id="<?php echo esc_attr( $fid ); ?>" class="ecl-jreq__form ecl-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="ecl_request_decide"><input type="hidden" name="event_id" value="<?php echo (int) $event->id; ?>"><input type="hidden" name="request_id" value="<?php echo (int) $r->id; ?>">
					<?php wp_nonce_field( 'ecl_request_decide', '_ecl_nonce' ); ?>
					<select name="role" aria-label="<?php esc_attr_e( 'Peran', 'eventchecklist' ); ?>"><?php foreach ( $lroles as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $r->role, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
					<select name="division_id" aria-label="<?php esc_attr_e( 'Divisi', 'eventchecklist' ); ?>"><option value="0">— <?php esc_html_e( 'Divisi', 'eventchecklist' ); ?> —</option><?php foreach ( $divisions as $k => $l ) : ?><option value="<?php echo (int) $k; ?>"><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
					<button class="ecl-btn ecl-btn--sm ecl-btn--primary" type="submit" name="decision" value="approve"><?php echo ecl_icon( 'check' ); // phpcs:ignore ?> <?php esc_html_e( 'Setujui', 'eventchecklist' ); ?></button>
					<button class="ecl-btn ecl-btn--sm ecl-btn--ghost-danger" type="submit" name="decision" value="reject"><?php esc_html_e( 'Tolak', 'eventchecklist' ); ?></button>
				</form>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
<?php endif; ?>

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
							<td><?php echo ecl_badge( isset( $roles[ $m->role ] ) ? $roles[ $m->role ] : $m->role, 'chair' === $m->role ? '#6029fc' : '#64748b' ); // phpcs:ignore ?></td>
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
					<div class="ecl-field"><label for="inv-email"><?php esc_html_e( 'Email', 'eventchecklist' ); ?> <span class="ecl-req">*</span></label><input type="email" id="inv-email" name="email" required placeholder="nama@gmail.com"><small class="ecl-help"><?php esc_html_e( 'Belum punya akun? Undangan otomatis aktif saat ia mendaftar/masuk dengan Google memakai email ini.', 'eventchecklist' ); ?></small></div>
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
			<section class="ecl-card ecl-links" id="links">
				<h2 class="ecl-card__t"><?php esc_html_e( 'Link undangan', 'eventchecklist' ); ?></h2>
				<p class="ecl-muted ecl-small"><?php esc_html_e( 'Bagikan link ke grup panitia. Siapa pun yang mendaftar atau masuk lewat link ini langsung menjadi anggota dengan peran yang Anda pilih.', 'eventchecklist' ); ?></p>
				<?php if ( $invites ) : ?>
					<ul class="ecl-linklist">
						<?php
						foreach ( $invites as $iv ) :
							$url     = ECL_Join::link( $iv->token );
							$expired = $iv->expires_at && strtotime( $iv->expires_at . ' UTC' ) < time();
							$full    = $iv->max_uses && $iv->uses >= $iv->max_uses;
							?>
							<li class="<?php echo ( $expired || $full ) ? 'is-off' : ''; ?>">
								<div class="ecl-linklist__h">
									<?php echo ecl_badge( $lroles[ $iv->role ] ?? $iv->role, '#6029fc' ); // phpcs:ignore ?>
									<?php if ( $iv->division_id && isset( $divisions[ $iv->division_id ] ) ) : ?><small><?php echo esc_html( $divisions[ $iv->division_id ] ); ?></small><?php endif; ?>
									<?php if ( $iv->label ) : ?><small>· <?php echo esc_html( $iv->label ); ?></small><?php endif; ?>
								</div>
								<div class="ecl-copy">
									<input type="text" readonly value="<?php echo esc_url( $url ); ?>" aria-label="<?php esc_attr_e( 'Link undangan', 'eventchecklist' ); ?>" onfocus="this.select()">
									<button class="ecl-btn ecl-btn--sm" type="button" data-ecl-copy="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Salin', 'eventchecklist' ); ?></button>
								</div>
								<div class="ecl-linklist__m">
									<span>
										<?php
										echo esc_html( $iv->max_uses ? sprintf( /* translators: 1 used 2 max */ __( '%1$d/%2$d dipakai', 'eventchecklist' ), $iv->uses, $iv->max_uses ) : sprintf( /* translators: %d used */ __( '%d kali dipakai', 'eventchecklist' ), $iv->uses ) );
										echo ' · ';
										if ( $expired ) {
											esc_html_e( 'kedaluwarsa', 'eventchecklist' );
										} elseif ( $iv->expires_at ) {
											/* translators: %s date */
											printf( esc_html__( 'berlaku s.d. %s', 'eventchecklist' ), esc_html( ecl_date( get_date_from_gmt( $iv->expires_at, 'Y-m-d' ) ) ) );
										} else {
											esc_html_e( 'tanpa batas waktu', 'eventchecklist' );
										}
										?>
									</span>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ecl-inline" data-ecl-confirm>
										<input type="hidden" name="action" value="ecl_invite_revoke"><input type="hidden" name="event_id" value="<?php echo (int) $event->id; ?>"><input type="hidden" name="invite_id" value="<?php echo (int) $iv->id; ?>">
										<?php wp_nonce_field( 'ecl_invite_revoke', '_ecl_nonce' ); ?>
										<button class="ecl-linkbtn" type="submit"><?php esc_html_e( 'Cabut', 'eventchecklist' ); ?></button>
									</form>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<details class="ecl-links__new" <?php echo $invites ? '' : 'open'; ?>>
					<summary class="ecl-btn ecl-btn--block"><?php echo ecl_icon( 'plus' ); // phpcs:ignore ?> <?php esc_html_e( 'Buat link undangan', 'eventchecklist' ); ?></summary>
					<form class="ecl-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="ecl_invite_create"><input type="hidden" name="event_id" value="<?php echo (int) $event->id; ?>">
						<?php wp_nonce_field( 'ecl_invite_create', '_ecl_nonce' ); ?>
						<div class="ecl-fields">
							<div class="ecl-field ecl-field--half"><label for="lk-role"><?php esc_html_e( 'Peran', 'eventchecklist' ); ?></label>
								<select id="lk-role" name="role"><?php foreach ( $lroles as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( 'team', $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></div>
							<div class="ecl-field ecl-field--half"><label for="lk-div"><?php esc_html_e( 'Divisi', 'eventchecklist' ); ?></label>
								<select id="lk-div" name="division_id"><option value="0">—</option><?php foreach ( $divisions as $k => $l ) : ?><option value="<?php echo (int) $k; ?>"><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></div>
							<?php if ( $vendors ) : ?>
							<div class="ecl-field"><label for="lk-ven"><?php esc_html_e( 'Vendor (untuk peran Vendor)', 'eventchecklist' ); ?></label>
								<select id="lk-ven" name="vendor_id"><option value="0">—</option><?php foreach ( $vendors as $k => $l ) : ?><option value="<?php echo (int) $k; ?>"><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></div>
							<?php endif; ?>
							<div class="ecl-field ecl-field--half"><label for="lk-exp"><?php esc_html_e( 'Berlaku', 'eventchecklist' ); ?></label>
								<select id="lk-exp" name="expires">
									<option value="1"><?php esc_html_e( '1 hari', 'eventchecklist' ); ?></option>
									<option value="7"><?php esc_html_e( '7 hari', 'eventchecklist' ); ?></option>
									<option value="30" selected><?php esc_html_e( '30 hari', 'eventchecklist' ); ?></option>
									<option value="90"><?php esc_html_e( '90 hari', 'eventchecklist' ); ?></option>
									<option value="0"><?php esc_html_e( 'Tanpa batas', 'eventchecklist' ); ?></option>
								</select></div>
							<div class="ecl-field ecl-field--half"><label for="lk-max"><?php esc_html_e( 'Maks. pemakaian', 'eventchecklist' ); ?></label><input type="number" id="lk-max" name="max_uses" min="0" max="500" value="0"><small class="ecl-help"><?php esc_html_e( '0 = tidak dibatasi', 'eventchecklist' ); ?></small></div>
							<div class="ecl-field"><label for="lk-lbl"><?php esc_html_e( 'Catatan (opsional)', 'eventchecklist' ); ?></label><input id="lk-lbl" name="label" maxlength="120" placeholder="<?php esc_attr_e( 'Grup WA relawan', 'eventchecklist' ); ?>"></div>
						</div>
						<button class="ecl-btn ecl-btn--primary ecl-btn--block" type="submit"><?php esc_html_e( 'Buat link', 'eventchecklist' ); ?></button>
					</form>
				</details>
			</section>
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
