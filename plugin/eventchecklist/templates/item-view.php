<?php
/**
 * Item detail: fields, quick update, files, discussion & history.
 *
 * @package EventChecklist
 * @var object $event
 * @var string $module
 * @var object $item
 */

defined( 'ABSPATH' ) || exit;

$def      = ECL_Modules::get( $module );
$st       = ECL_Modules::status( $module, $item->status );
$p        = ECL_Modules::item_progress( $item );
$files    = ECL_Repo::files( array( 'item_id' => $item->id ) );
$activity = ECL_Repo::activity( array( 'item_id' => $item->id, 'limit' => 50 ) );
$ctx      = array(
	'divisions' => ECL_Repo::options( $event->id, 'division' ),
	'vendors'   => ECL_Repo::options( $event->id, 'vendor' ),
);
$can_edit = ECL_Access::can_edit_item( $item );
$can_upd  = ECL_Access::can_update_item( $item );
$can_del  = ECL_Access::can_delete_item( $item );
$left     = ecl_days_left( $item->deadline );
$skip     = array( 'title', 'description', 'status' );
$labels   = array( 'draft' => __( 'Draft', 'eventchecklist' ), 'final' => __( 'Final', 'eventchecklist' ), 'reference' => __( 'Referensi', 'eventchecklist' ) );
$self_url = ECL_Frontend::url( array( 'ecl_event' => $event->id, 'ecl_module' => $module, 'ecl_item' => $item->id ) );
?>
<header class="ecl-head" style="--mc:<?php echo esc_attr( $def['color'] ); ?>">
	<div>
		<p class="ecl-eyebrow"><a href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $event->id ) ) ); ?>"><?php echo esc_html( $event->title ); ?></a> / <a href="<?php echo esc_url( ECL_Frontend::url( array( 'ecl_event' => $event->id, 'ecl_module' => $module ) ) ); ?>"><?php echo esc_html( $def['label'] ); ?></a></p>
		<h1><?php echo esc_html( $item->title ); ?></h1>
		<p class="ecl-head__badges">
			<?php echo ecl_badge( $st['label'], $st['color'] ); // phpcs:ignore ?>
			<?php if ( isset( $def['fields']['priority'] ) ) : ?><?php echo ECL_Frontend::cell( $item, 'priority', $ctx ); // phpcs:ignore ?><?php endif; ?>
			<?php if ( ECL_Modules::is_overdue( $item ) ) : ?><?php echo ecl_badge( sprintf( /* translators: %d days */ __( 'Terlambat %d hari', 'eventchecklist' ), absint( $left ) ), '#dc2626' ); // phpcs:ignore ?><?php elseif ( null !== $left && $left >= 0 && $left <= 7 && ! ECL_Modules::is_done( $item ) ) : ?><?php echo ecl_badge( 0 === $left ? __( 'Deadline hari ini', 'eventchecklist' ) : sprintf( /* translators: %d days */ __( '%d hari lagi', 'eventchecklist' ), $left ), '#f59e0b' ); // phpcs:ignore ?><?php endif; ?>
		</p>
	</div>
	<div class="ecl-head__act">
		<?php if ( $can_edit ) : ?>
			<a class="ecl-btn" href="<?php echo esc_url( add_query_arg( 'ecl_do', 'edit', $self_url ) ); ?>"><?php echo ecl_icon( 'edit' ); // phpcs:ignore ?> <?php esc_html_e( 'Edit', 'eventchecklist' ); ?></a>
		<?php endif; ?>
		<?php if ( $can_del ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-ecl-confirm>
				<input type="hidden" name="action" value="ecl_delete_item"><input type="hidden" name="item_id" value="<?php echo (int) $item->id; ?>">
				<?php wp_nonce_field( 'ecl_delete_item', '_ecl_nonce' ); ?>
				<button class="ecl-btn ecl-btn--ghost-danger" type="submit"><?php echo ecl_icon( 'trash' ); // phpcs:ignore ?> <?php esc_html_e( 'Hapus', 'eventchecklist' ); ?></button>
			</form>
		<?php endif; ?>
	</div>
</header>

<div class="ecl-grid ecl-grid--detail">
	<div class="ecl-stack">
		<?php if ( $item->description ) : ?>
			<section class="ecl-card">
				<h2 class="ecl-card__t"><?php echo esc_html( isset( $def['fields']['description']['label'] ) ? $def['fields']['description']['label'] : __( 'Catatan', 'eventchecklist' ) ); ?></h2>
				<div class="ecl-prose"><?php echo nl2br( esc_html( $item->description ) ); ?></div>
			</section>
		<?php endif; ?>

		<section class="ecl-card">
			<div class="ecl-card__h"><h2><?php echo ecl_icon( 'file' ); // phpcs:ignore ?> <?php esc_html_e( 'File & Lampiran', 'eventchecklist' ); ?> <span class="ecl-muted"><?php echo (int) count( $files ); ?></span></h2></div>
			<?php if ( $files ) : ?>
				<div class="ecl-files">
					<?php
					foreach ( $files as $f ) :
						if ( ECL_Files::is_link( $f ) ) :
							$pv = ECL_Files::provider( $f->url );
							?>
						<div class="ecl-file ecl-file--link">
							<a class="ecl-file__thumb ecl-file__thumb--link" href="<?php echo esc_url( ECL_Files::url( $f ) ); ?>" target="_blank" rel="noopener noreferrer" style="--pc:<?php echo esc_attr( $pv['color'] ); ?>" title="<?php echo esc_attr( $pv['label'] ); ?>"><span><?php echo esc_html( $pv['short'] ); ?></span></a>
							<div class="ecl-file__b">
								<a href="<?php echo esc_url( ECL_Files::url( $f ) ); ?>" class="ecl-file__n" target="_blank" rel="noopener noreferrer" title="<?php echo esc_attr( $f->url ); ?>"><?php echo esc_html( $f->name ); ?> <?php echo ecl_icon( 'link' ); // phpcs:ignore ?></a>
								<small><?php echo isset( $labels[ $f->label ] ) ? ecl_badge( $labels[ $f->label ], 'final' === $f->label ? '#16a34a' : '#64748b' ) . ' ' : ''; // phpcs:ignore ?><?php echo esc_html( $pv['label'] . ' · ' . ecl_user_name( $f->user_id ) . ' · ' . mysql2date( 'j M H:i', $f->created_at ) ); ?></small>
							</div>
							<?php if ( $can_edit || ( (int) $f->user_id === get_current_user_id() && $can_upd ) ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-ecl-confirm>
									<input type="hidden" name="action" value="ecl_delete_file"><input type="hidden" name="file_id" value="<?php echo (int) $f->id; ?>">
									<?php wp_nonce_field( 'ecl_delete_file', '_ecl_nonce' ); ?>
									<button class="ecl-iconbtn" type="submit" title="<?php esc_attr_e( 'Hapus link', 'eventchecklist' ); ?>"><?php echo ecl_icon( 'trash' ); // phpcs:ignore ?></button>
								</form>
							<?php endif; ?>
						</div>
							<?php
							continue;
						endif;
						?>
						<div class="ecl-file">
							<a class="ecl-file__thumb" href="<?php echo esc_url( ECL_Files::url( $f, ECL_Files::is_image( $f ) ) ); ?>" <?php echo ECL_Files::is_image( $f ) ? 'target="_blank" rel="noopener"' : ''; ?>>
								<?php if ( ECL_Files::is_image( $f ) ) : ?>
									<img src="<?php echo esc_url( ECL_Files::url( $f, true ) ); ?>" alt="<?php echo esc_attr( $f->name ); ?>" loading="lazy">
								<?php else : ?>
									<span class="ecl-file__ext"><?php echo esc_html( strtoupper( pathinfo( $f->name, PATHINFO_EXTENSION ) ) ); ?></span>
								<?php endif; ?>
							</a>
							<div class="ecl-file__b">
								<a href="<?php echo esc_url( ECL_Files::url( $f ) ); ?>" class="ecl-file__n" title="<?php echo esc_attr( $f->name ); ?>"><?php echo esc_html( $f->name ); ?></a>
								<small><?php echo isset( $labels[ $f->label ] ) ? ecl_badge( $labels[ $f->label ], 'final' === $f->label ? '#16a34a' : '#64748b' ) . ' ' : ''; // phpcs:ignore ?><?php echo esc_html( ECL_Files::size( $f->size ) . ' · ' . ecl_user_name( $f->user_id ) . ' · ' . mysql2date( 'j M H:i', $f->created_at ) ); ?></small>
							</div>
							<?php if ( $can_edit || ( (int) $f->user_id === get_current_user_id() && $can_upd ) ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-ecl-confirm>
									<input type="hidden" name="action" value="ecl_delete_file"><input type="hidden" name="file_id" value="<?php echo (int) $f->id; ?>">
									<?php wp_nonce_field( 'ecl_delete_file', '_ecl_nonce' ); ?>
									<button class="ecl-iconbtn" type="submit" title="<?php esc_attr_e( 'Hapus file', 'eventchecklist' ); ?>"><?php echo ecl_icon( 'trash' ); // phpcs:ignore ?></button>
								</form>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<p class="ecl-muted"><?php esc_html_e( 'Belum ada file atau link.', 'eventchecklist' ); ?></p>
			<?php endif; ?>

			<?php if ( $can_upd ) : ?>
				<form class="ecl-upload" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="ecl_upload"><input type="hidden" name="item_id" value="<?php echo (int) $item->id; ?>">
					<?php wp_nonce_field( 'ecl_upload', '_ecl_nonce' ); ?>
					<div class="ecl-srcsw" role="radiogroup" aria-label="<?php esc_attr_e( 'Sumber lampiran', 'eventchecklist' ); ?>" data-ecl-srcsw>
						<label><input type="radio" name="ecl_src" value="file" checked> <?php echo ecl_icon( 'upload' ); // phpcs:ignore ?> <?php esc_html_e( 'Upload file', 'eventchecklist' ); ?></label>
						<label><input type="radio" name="ecl_src" value="link"> <?php echo ecl_icon( 'link' ); // phpcs:ignore ?> <?php esc_html_e( 'Tempel link', 'eventchecklist' ); ?></label>
					</div>
					<div class="ecl-src" data-ecl-src="file">
						<div class="ecl-drop ecl-drop--sm" data-ecl-dropzone>
							<?php echo ecl_icon( 'upload' ); // phpcs:ignore ?>
							<p><strong><?php esc_html_e( 'Upload file', 'eventchecklist' ); ?></strong> — <?php esc_html_e( 'tarik ke sini atau klik', 'eventchecklist' ); ?> <small>(<?php echo esc_html( size_format( ECL_Files::max_size() ) ); ?>)</small></p>
							<input type="file" name="ecl_files[]" multiple aria-label="<?php esc_attr_e( 'Pilih file', 'eventchecklist' ); ?>">
							<ul class="ecl-drop__list" data-ecl-filelist></ul>
						</div>
					</div>
					<div class="ecl-src ecl-linkin" data-ecl-src="link">
						<div class="ecl-field"><label for="lnk-url"><?php esc_html_e( 'Alamat link', 'eventchecklist' ); ?></label><input type="text" id="lnk-url" autocomplete="url" spellcheck="false" name="link_url" inputmode="url" placeholder="https://drive.google.com/…" maxlength="2000"></div>
						<div class="ecl-field"><label for="lnk-name"><?php esc_html_e( 'Nama (opsional)', 'eventchecklist' ); ?></label><input type="text" id="lnk-name" name="link_name" maxlength="200" placeholder="<?php esc_attr_e( 'Poster utama v3', 'eventchecklist' ); ?>"></div>
						<p class="ecl-help"><?php esc_html_e( 'Cocok untuk file besar atau yang dikerjakan di Google Drive, Canva, Figma, Dropbox, OneDrive, WeTransfer, dan lainnya. Atur izin berbagi link hanya untuk anggota tim, bukan "siapa saja yang memiliki link", bila isinya rahasia.', 'eventchecklist' ); ?></p>
					</div>
					<div class="ecl-upload__row">
						<?php if ( 'design' === $module ) : ?>
							<select name="file_label" aria-label="<?php esc_attr_e( 'Jenis file', 'eventchecklist' ); ?>">
								<option value="draft"><?php esc_html_e( 'Draft / preview', 'eventchecklist' ); ?></option>
								<option value="final"><?php esc_html_e( 'File final / siap cetak', 'eventchecklist' ); ?></option>
								<option value="reference"><?php esc_html_e( 'Referensi / aset', 'eventchecklist' ); ?></option>
							</select>
						<?php endif; ?>
						<button class="ecl-btn ecl-btn--primary" type="submit" data-ecl-src-btn data-file="<?php esc_attr_e( 'Unggah', 'eventchecklist' ); ?>" data-link="<?php esc_attr_e( 'Simpan link', 'eventchecklist' ); ?>"><?php esc_html_e( 'Unggah', 'eventchecklist' ); ?></button>
					</div>
					<?php
					ECL_Privacy::info(
						__( 'File tersimpan privat; link hanya terlihat oleh tim.', 'eventchecklist' ),
						'<p>' . esc_html__( 'File yang diunggah disimpan privat di server situs ini dan hanya dapat dibuka anggota tim yang berwenang. Setiap unduhan dan pembukaan link tercatat di riwayat akses.', 'eventchecklist' ) . '</p>'
						. '<p>' . esc_html__( 'Link hanya terlihat oleh anggota tim, tetapi isinya tetap diatur oleh layanan tujuan (Google Drive, Canva, Figma, dll., yang bisa berada di luar negeri, Pasal 56). Atur izin berbagi link hanya untuk anggota tim.', 'eventchecklist' ) . '</p>'
						. '<p>' . esc_html__( 'Hindari mengunggah KTP/NIK atau data pribadi yang tidak diperlukan (Pasal 16 ayat 2 huruf a).', 'eventchecklist' ) . '</p>',
						__( 'File & link', 'eventchecklist' )
					);
					?>
				</form>
			<?php endif; ?>
		</section>

		<section class="ecl-card" id="ecl-activity">
			<h2 class="ecl-card__t"><?php esc_html_e( 'Diskusi & Riwayat', 'eventchecklist' ); ?></h2>
			<form class="ecl-comment" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="ecl_comment"><input type="hidden" name="item_id" value="<?php echo (int) $item->id; ?>">
				<?php wp_nonce_field( 'ecl_comment', '_ecl_nonce' ); ?>
				<?php echo ecl_avatar( get_current_user_id() ); // phpcs:ignore ?>
				<textarea name="message" rows="2" required placeholder="<?php esc_attr_e( 'Tulis komentar, catatan revisi, atau update…', 'eventchecklist' ); ?>" aria-label="<?php esc_attr_e( 'Komentar', 'eventchecklist' ); ?>"></textarea>
				<button class="ecl-btn ecl-btn--primary" type="submit"><?php esc_html_e( 'Kirim', 'eventchecklist' ); ?></button>
			</form>
			<?php ecl_template( 'part-activity', array( 'activity' => $activity, 'show_item' => false, 'event' => $event ) ); ?>
		</section>
	</div>

	<aside class="ecl-stack">
		<?php if ( $can_upd ) : ?>
			<form class="ecl-card ecl-quick" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="ecl_save_item"><input type="hidden" name="item_id" value="<?php echo (int) $item->id; ?>">
				<?php wp_nonce_field( 'ecl_save_item', '_ecl_nonce' ); ?>
				<h2 class="ecl-card__t"><?php esc_html_e( 'Update cepat', 'eventchecklist' ); ?></h2>
				<label for="q-status"><?php esc_html_e( 'Status', 'eventchecklist' ); ?></label>
				<select name="status" id="q-status">
					<?php foreach ( $def['statuses'] as $sk => $s ) : ?>
						<option value="<?php echo esc_attr( $sk ); ?>" <?php selected( $item->status, $sk ); ?> <?php disabled( ! ECL_Access::can_set_status( $item, $sk ) ); ?>><?php echo esc_html( $s['label'] ); ?><?php echo ! ECL_Access::can_set_status( $item, $sk ) ? ' 🔒' : ''; ?></option>
					<?php endforeach; ?>
				</select>
				<?php if ( isset( $def['fields']['progress'] ) ) : ?>
					<label for="q-progress"><?php esc_html_e( 'Progress', 'eventchecklist' ); ?></label>
					<div class="ecl-range"><input type="range" min="0" max="100" step="5" id="q-progress" name="f_progress" value="<?php echo (int) $item->progress; ?>" data-ecl-range><output><?php echo (int) $item->progress; ?>%</output></div>
				<?php endif; ?>
				<?php
				if ( $can_edit ) {
					// Re-send current values so the full-edit handler keeps them.
					foreach ( $def['fields'] as $k => $f ) {
						if ( 'progress' === $k ) {
							continue;
						}
						$v = ! empty( $f['col'] ) ? $item->$k : ( isset( $item->meta[ $k ] ) ? $item->meta[ $k ] : '' );
						if ( 'money' === $f['type'] ) {
							$v = (float) $v ? number_format( (float) $v, 0, ',', '.' ) : '';
						}
						echo '<input type="hidden" name="f_' . esc_attr( $k ) . '" value="' . esc_attr( (string) $v ) . '">';
					}
				}
				?>
				<button class="ecl-btn ecl-btn--primary ecl-btn--block" type="submit"><?php esc_html_e( 'Simpan update', 'eventchecklist' ); ?></button>
			</form>
		<?php endif; ?>

		<section class="ecl-card">
			<h2 class="ecl-card__t"><?php esc_html_e( 'Detail', 'eventchecklist' ); ?></h2>
			<?php if ( null !== $p && ECL_Modules::counts_progress( $module ) ) : ?>
				<div class="ecl-detail-prog"><?php echo ecl_bar( $p, $def['color'] ); // phpcs:ignore ?><b><?php echo (int) $p; ?>%</b></div>
			<?php endif; ?>
			<dl class="ecl-dl">
				<?php
				foreach ( $def['fields'] as $k => $f ) :
					if ( in_array( $k, $skip, true ) || 'progress' === $f['type'] ) {
						continue;
					}
					$col  = ! empty( $f['col'] ) ? $k : 'meta:' . $k;
					$html = ECL_Frontend::cell( $item, $col, $ctx );
					if ( '—' === $html ) {
						continue;
					}
					?>
					<dt><?php echo esc_html( $f['label'] ); ?></dt>
					<dd><?php echo $html; // phpcs:ignore ?></dd>
				<?php endforeach; ?>
				<dt><?php esc_html_e( 'Dibuat oleh', 'eventchecklist' ); ?></dt><dd><?php echo esc_html( ecl_user_name( $item->created_by ) . ' · ' . mysql2date( 'j M Y', $item->created_at ) ); ?></dd>
				<dt><?php esc_html_e( 'Terakhir diperbarui', 'eventchecklist' ); ?></dt><dd><?php echo esc_html( mysql2date( 'j M Y H:i', $item->updated_at ) ); ?></dd>
			</dl>
		</section>
	</aside>
</div>
