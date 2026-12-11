<?php
/**
 * Create / edit item form.
 *
 * @package EventChecklist
 * @var object      $event
 * @var string      $module
 * @var object|null $item
 */

defined( 'ABSPATH' ) || exit;

$def    = ECL_Modules::get( $module );
$is_new = empty( $item );
$val    = static function ( $key, $f ) use ( $item ) {
	if ( ! $item ) {
		return '';
	}
	if ( ! empty( $f['col'] ) ) {
		return isset( $item->$key ) ? $item->$key : '';
	}
	return isset( $item->meta[ $key ] ) ? $item->meta[ $key ] : '';
};
$prefill = array(
	'division_id' => absint( ECL_Frontend::q( 'ecl_div' ) ),
	'assignee_id' => absint( ECL_Frontend::q( 'ecl_user' ) ),
);
$cur_status = $item ? $item->status : ECL_Modules::default_status( $module );
$back       = $item ? ECL_Frontend::url( array( 'ecl_event' => $event->id, 'ecl_module' => $module, 'ecl_item' => $item->id ) ) : ECL_Frontend::url( array( 'ecl_event' => $event->id, 'ecl_module' => $module ) );
?>
<header class="ecl-head" style="--mc:<?php echo esc_attr( $def['color'] ); ?>">
	<div>
		<p class="ecl-eyebrow"><a href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $event->id, 'ecl_module' => $module ) ) ); ?>"><?php echo esc_html( $def['label'] ); ?></a></p>
		<h1><?php echo $is_new ? esc_html( sprintf( /* translators: %s singular */ __( 'Tambah %s', 'eventchecklist' ), $def['singular'] ) ) : esc_html( $item->title ); ?></h1>
	</div>
</header>

<form class="ecl-card ecl-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="ecl_save_item">
	<input type="hidden" name="event_id" value="<?php echo (int) $event->id; ?>">
	<input type="hidden" name="module" value="<?php echo esc_attr( $module ); ?>">
	<input type="hidden" name="item_id" value="<?php echo $item ? (int) $item->id : 0; ?>">
	<?php wp_nonce_field( 'ecl_save_item', '_ecl_nonce' ); ?>

	<div class="ecl-fields">
		<?php
		foreach ( $def['fields'] as $key => $f ) {
			$v = $val( $key, $f );
			if ( $is_new && isset( $prefill[ $key ] ) && $prefill[ $key ] ) {
				$v = $prefill[ $key ];
			}
			if ( $is_new && 'priority' === $f['type'] ) {
				$v = 'medium';
			}
			ECL_Frontend::field( $key, $f, $v, $event->id );
			if ( 'title' === $key ) {
				?>
				<div class="ecl-field ecl-field--half">
					<label for="f_status"><?php esc_html_e( 'Status', 'eventchecklist' ); ?></label>
					<select name="status" id="f_status">
						<?php foreach ( $def['statuses'] as $sk => $s ) : ?>
							<?php
							$allowed = $item ? ECL_Access::can_set_status( $item, $sk ) : ( empty( $def['approval'] ) || ! in_array( $sk, $def['approval'], true ) || ECL_Access::level( $event->id ) >= ( isset( $def['approve_by'] ) && 'lead' === $def['approve_by'] ? ECL_Access::LEVEL['division_lead'] : ECL_Access::LEVEL['admin'] ) );
							?>
							<option value="<?php echo esc_attr( $sk ); ?>" <?php selected( $cur_status, $sk ); ?> <?php disabled( ! $allowed ); ?>><?php echo esc_html( $s['label'] ); ?><?php echo ! $allowed ? ' 🔒' : ''; ?></option>
						<?php endforeach; ?>
					</select>
					<?php if ( ! empty( $def['approval'] ) ) : ?>
						<small class="ecl-help"><?php echo 'lead' === ( $def['approve_by'] ?? '' ) ? esc_html__( '🔒 Status persetujuan hanya untuk Ketua Divisi / Ketua / Admin Event.', 'eventchecklist' ) : esc_html__( '🔒 Status persetujuan hanya untuk Ketua / Admin Event.', 'eventchecklist' ); ?></small>
					<?php endif; ?>
				</div>
				<?php
			}
		}
		?>
		<div class="ecl-field">
			<label for="ecl_files"><?php esc_html_e( 'Lampiran: upload file atau link', 'eventchecklist' ); ?></label>
			<div class="ecl-drop" data-ecl-dropzone>
				<?php echo ecl_icon( 'upload' ); // phpcs:ignore ?>
				<p><strong><?php esc_html_e( 'Tarik file ke sini', 'eventchecklist' ); ?></strong> <?php esc_html_e( 'atau klik untuk memilih', 'eventchecklist' ); ?></p>
				<small><?php echo esc_html( sprintf( /* translators: %s size */ __( 'Gambar, PDF, Office, ZIP, AI/PSD/CDR, MP4 · maks. %s per file', 'eventchecklist' ), size_format( ECL_Files::max_size() ) ) ); ?></small>
				<input type="file" id="ecl_files" name="ecl_files[]" multiple>
				<ul class="ecl-drop__list" data-ecl-filelist></ul>
			</div>
			<div class="ecl-linkrow">
				<span class="ecl-linkrow__or"><?php esc_html_e( 'atau tempel link', 'eventchecklist' ); ?></span>
				<input type="text" name="link_url" autocomplete="url" spellcheck="false" inputmode="url" maxlength="2000" placeholder="https://drive.google.com/… · canva.com · figma.com" aria-label="<?php esc_attr_e( 'Alamat link', 'eventchecklist' ); ?>">
				<input type="text" name="link_name" maxlength="200" placeholder="<?php esc_attr_e( 'Nama link (opsional)', 'eventchecklist' ); ?>" aria-label="<?php esc_attr_e( 'Nama link', 'eventchecklist' ); ?>">
			</div>
			<small class="ecl-help"><?php esc_html_e( 'Link Google Drive, Canva, Figma, Dropbox, OneDrive, dll. disimpan sebagai lampiran tanpa mengunggah file ke server.', 'eventchecklist' ); ?></small>
			<?php if ( 'design' === $module ) : ?>
				<select name="file_label" class="ecl-inline-select" aria-label="<?php esc_attr_e( 'Jenis file', 'eventchecklist' ); ?>">
					<option value="draft"><?php esc_html_e( 'Draft / preview', 'eventchecklist' ); ?></option>
					<option value="final"><?php esc_html_e( 'File final / siap cetak', 'eventchecklist' ); ?></option>
					<option value="reference"><?php esc_html_e( 'Referensi / aset', 'eventchecklist' ); ?></option>
				</select>
			<?php endif; ?>
		</div>
	</div>

	<?php
	if ( ! empty( $def['roster'] ) && in_array( $module, array( 'team_core', 'team_support' ), true ) ) {
		ECL_Privacy::notice( 'roster', __( 'Simpan', 'eventchecklist' ) );
	}
	?>

	<div class="ecl-actions">
		<button class="ecl-btn ecl-btn--primary" type="submit"><?php esc_html_e( 'Simpan', 'eventchecklist' ); ?></button>
		<a class="ecl-btn" href="<?php echo esc_url( $back ); ?>"><?php esc_html_e( 'Batal', 'eventchecklist' ); ?></a>
	</div>
</form>
