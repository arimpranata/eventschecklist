<?php
/**
 * Create / edit event.
 *
 * @package EventChecklist
 * @var object|null $event
 */

defined( 'ABSPATH' ) || exit;

$is_new = empty( $event );
$e      = $is_new ? (object) array( 'id' => 0, 'title' => '', 'description' => '', 'venue' => '', 'start_date' => '', 'end_date' => '', 'status' => 'planning', 'color' => '#6029fc', 'owner_id' => get_current_user_id() ) : $event;
?>
<header class="ecl-head">
	<div>
		<p class="ecl-eyebrow"><?php echo $is_new ? esc_html__( 'Event baru', 'eventchecklist' ) : esc_html__( 'Pengaturan event', 'eventchecklist' ); ?></p>
		<h1><?php echo $is_new ? esc_html__( 'Buat Event', 'eventchecklist' ) : esc_html( $e->title ); ?></h1>
	</div>
</header>

<form class="ecl-card ecl-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="ecl_save_event">
	<input type="hidden" name="event_id" value="<?php echo (int) $e->id; ?>">
	<?php wp_nonce_field( 'ecl_save_event', '_ecl_nonce' ); ?>
	<div class="ecl-fields">
		<div class="ecl-field"><label for="ev-title"><?php esc_html_e( 'Nama Event', 'eventchecklist' ); ?> <span class="ecl-req">*</span></label><input id="ev-title" name="title" required maxlength="200" value="<?php echo esc_attr( $e->title ); ?>" placeholder="<?php esc_attr_e( 'Contoh: Festival Budaya Nusantara 2027', 'eventchecklist' ); ?>"></div>
		<div class="ecl-field ecl-field--half"><label for="ev-start"><?php esc_html_e( 'Tanggal Mulai (Hari H)', 'eventchecklist' ); ?></label><input type="date" id="ev-start" name="start_date" value="<?php echo esc_attr( $e->start_date ); ?>"></div>
		<div class="ecl-field ecl-field--half"><label for="ev-end"><?php esc_html_e( 'Tanggal Selesai', 'eventchecklist' ); ?></label><input type="date" id="ev-end" name="end_date" value="<?php echo esc_attr( $e->end_date ); ?>"></div>
		<div class="ecl-field ecl-field--half"><label for="ev-venue"><?php esc_html_e( 'Venue / Lokasi', 'eventchecklist' ); ?></label><input id="ev-venue" name="venue" value="<?php echo esc_attr( $e->venue ); ?>"></div>
		<div class="ecl-field ecl-field--half"><label for="ev-status"><?php esc_html_e( 'Status', 'eventchecklist' ); ?></label>
			<select id="ev-status" name="status">
				<?php foreach ( ECL_Modules::event_statuses() as $k => $s ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $e->status, $k ); ?>><?php echo esc_html( $s[0] ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="ecl-field ecl-field--half"><label for="ev-color"><?php esc_html_e( 'Warna Event', 'eventchecklist' ); ?></label><input type="color" id="ev-color" name="color" value="<?php echo esc_attr( $e->color ); ?>"></div>
		<div class="ecl-field"><label for="ev-desc"><?php esc_html_e( 'Deskripsi / Tujuan Event', 'eventchecklist' ); ?></label><textarea id="ev-desc" name="description" rows="4"><?php echo esc_textarea( wp_strip_all_tags( $e->description ) ); ?></textarea></div>
		<label class="ecl-check ecl-field">
			<input type="checkbox" name="allow_requests" value="1" <?php checked( ! empty( $e->allow_requests ) ); ?>>
			<span><strong><?php esc_html_e( 'Terima permintaan bergabung', 'eventchecklist' ); ?></strong><br>
			<small><?php esc_html_e( 'Nama event muncul di formulir pendaftaran dan dashboard pengguna, sehingga calon anggota bisa meminta bergabung. Admin event menyetujui atau menolak di halaman Anggota.', 'eventchecklist' ); ?></small></span>
		</label>
		<?php if ( $is_new ) : ?>
			<label class="ecl-check ecl-field">
				<input type="checkbox" name="template" value="1" checked>
				<span><strong><?php esc_html_e( 'Gunakan template checklist standar', 'eventchecklist' ); ?></strong><br>
				<small><?php esc_html_e( '7 divisi, 16 milestone timeline (H-60 s.d. H+14), 15 item daftar desain, 5 surat, kerangka RAB & susunan team inti. Deadline dihitung otomatis dari tanggal Hari H.', 'eventchecklist' ); ?></small></span>
			</label>
		<?php endif; ?>
	</div>
	<div class="ecl-actions">
		<button class="ecl-btn ecl-btn--primary" type="submit"><?php echo $is_new ? esc_html__( 'Buat Event', 'eventchecklist' ) : esc_html__( 'Simpan Perubahan', 'eventchecklist' ); ?></button>
		<a class="ecl-btn" href="<?php echo esc_url( $is_new ? ECL_Frontend::url() : ECL_Frontend::url( array( 'ecl_event' => $e->id ) ) ); ?>"><?php esc_html_e( 'Batal', 'eventchecklist' ); ?></a>
	</div>
</form>

<?php if ( ! $is_new && ( current_user_can( 'ecl_manage_all' ) || (int) $e->owner_id === get_current_user_id() ) ) : ?>
	<form class="ecl-card ecl-danger" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-ecl-confirm>
		<input type="hidden" name="action" value="ecl_delete_event">
		<input type="hidden" name="event_id" value="<?php echo (int) $e->id; ?>">
		<?php wp_nonce_field( 'ecl_delete_event', '_ecl_nonce' ); ?>
		<div><strong><?php esc_html_e( 'Hapus event', 'eventchecklist' ); ?></strong><p class="ecl-muted"><?php esc_html_e( 'Semua data, file, dan anggota event ini akan dihapus permanen.', 'eventchecklist' ); ?></p></div>
		<button class="ecl-btn ecl-btn--danger" type="submit"><?php echo ecl_icon( 'trash' ); // phpcs:ignore ?> <?php esc_html_e( 'Hapus Event', 'eventchecklist' ); ?></button>
	</form>
<?php endif; ?>
