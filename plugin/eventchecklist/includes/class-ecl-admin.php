<?php
/**
 * wp-admin screens: settings, social login, privacy, users & roles, consent log.
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin.
 */
class ECL_Admin {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_post_ecl_set_role', array( __CLASS__, 'set_role' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ECL_FILE ), array( __CLASS__, 'links' ) );
	}

	/**
	 * Plugin links.
	 *
	 * @param array $l Links.
	 * @return array
	 */
	public static function links( $l ) {
		array_unshift( $l, '<a href="' . esc_url( admin_url( 'admin.php?page=ecl-settings' ) ) . '">' . esc_html__( 'Pengaturan', 'eventchecklist' ) . '</a>' );
		return $l;
	}

	/**
	 * Menu.
	 */
	public static function menu() {
		add_menu_page( __( 'Event Checklist', 'eventchecklist' ), __( 'Event Checklist', 'eventchecklist' ), 'ecl_manage_all', 'ecl-settings', array( __CLASS__, 'page' ), 'dashicons-yes-alt', 26 );
		add_submenu_page( 'ecl-settings', __( 'Pengaturan', 'eventchecklist' ), __( 'Pengaturan', 'eventchecklist' ), 'ecl_manage_all', 'ecl-settings', array( __CLASS__, 'page' ) );
		add_submenu_page( 'ecl-settings', __( 'Pengguna & Peran', 'eventchecklist' ), __( 'Pengguna & Peran', 'eventchecklist' ), 'ecl_manage_all', 'ecl-users', array( __CLASS__, 'users_page' ) );
		add_submenu_page( 'ecl-settings', __( 'Log Persetujuan (PDP)', 'eventchecklist' ), __( 'Log Persetujuan (PDP)', 'eventchecklist' ), 'ecl_manage_all', 'ecl-consents', array( __CLASS__, 'consents_page' ) );
		add_submenu_page( 'ecl-settings', __( 'Buka Dashboard', 'eventchecklist' ), __( 'Buka Dashboard ↗', 'eventchecklist' ), 'ecl_access_app', 'ecl-open-app', '__return_null' );
		global $submenu;
		if ( isset( $submenu['ecl-settings'] ) ) {
			foreach ( $submenu['ecl-settings'] as $i => $s ) {
				if ( 'ecl-open-app' === $s[2] ) {
					$submenu['ecl-settings'][ $i ][2] = ECL_Auth::page_url( 'app' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
				}
			}
		}
	}

	/**
	 * Register setting.
	 */
	public static function register() {
		register_setting(
			'ecl_settings',
			'ecl_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	/**
	 * Sanitize settings.
	 *
	 * @param array $in Input.
	 * @return array
	 */
	public static function sanitize( $in ) {
		$in  = (array) $in;
		$old = (array) get_option( 'ecl_settings', array() );
		$out = array(
			'allow_register'       => empty( $in['allow_register'] ) ? 0 : 1,
			'default_role'         => in_array( $in['default_role'] ?? '', array( 'ecl_user', 'ecl_event_team', 'subscriber' ), true ) ? $in['default_role'] : 'ecl_user',
			'max_upload_mb'        => max( 1, min( 512, (int) ( $in['max_upload_mb'] ?? 25 ) ) ),
			'notify'               => empty( $in['notify'] ) ? 0 : 1,
			'reminder_days'        => max( 1, min( 30, (int) ( $in['reminder_days'] ?? 3 ) ) ),
			'retention_months'     => max( 1, min( 120, (int) ( $in['retention_months'] ?? 12 ) ) ),
			'google_client_id'     => sanitize_text_field( $in['google_client_id'] ?? '' ),
			'facebook_app_id'      => sanitize_text_field( $in['facebook_app_id'] ?? '' ),
			'controller_name'      => sanitize_text_field( $in['controller_name'] ?? '' ),
			'controller_contact'   => sanitize_text_field( $in['controller_contact'] ?? '' ),
			'notice_version'       => sanitize_text_field( $in['notice_version'] ?? '2026-12-v1' ),
			'brand_color'          => sanitize_hex_color( $in['brand_color'] ?? '#4f46e5' ) ? sanitize_hex_color( $in['brand_color'] ) : '#4f46e5',
		);
		// Keep secrets when the field is left blank.
		foreach ( array( 'google_client_secret', 'facebook_app_secret' ) as $k ) {
			$v         = sanitize_text_field( $in[ $k ] ?? '' );
			$out[ $k ] = '' === $v ? ( $old[ $k ] ?? '' ) : $v;
			if ( '__clear__' === $v ) {
				$out[ $k ] = '';
			}
		}
		return $out;
	}

	/**
	 * Settings page.
	 */
	public static function page() {
		$o   = (array) get_option( 'ecl_settings', array() );
		$get = static function ( $k, $d = '' ) use ( $o ) {
			return isset( $o[ $k ] ) && '' !== $o[ $k ] ? $o[ $k ] : $d;
		};
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Event Checklist Pro — Pengaturan', 'eventchecklist' ); ?></h1>
			<p><?php esc_html_e( 'Dashboard aplikasi:', 'eventchecklist' ); ?> <a href="<?php echo esc_url( ECL_Auth::page_url( 'app' ) ); ?>" target="_blank"><?php echo esc_html( ECL_Auth::page_url( 'app' ) ); ?></a> · <?php esc_html_e( 'Halaman masuk:', 'eventchecklist' ); ?> <a href="<?php echo esc_url( ECL_Auth::page_url( 'login' ) ); ?>" target="_blank"><?php echo esc_html( ECL_Auth::page_url( 'login' ) ); ?></a></p>
			<form method="post" action="options.php">
				<?php settings_fields( 'ecl_settings' ); ?>
				<h2 class="title"><?php esc_html_e( 'Umum', 'eventchecklist' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Pendaftaran publik', 'eventchecklist' ); ?></th><td><label><input type="checkbox" name="ecl_settings[allow_register]" value="1" <?php checked( $get( 'allow_register', 1 ) ); ?>> <?php esc_html_e( 'Izinkan pengunjung mendaftar (email / Google / Facebook)', 'eventchecklist' ); ?></label></td></tr>
					<tr><th><?php esc_html_e( 'Peran default pendaftar', 'eventchecklist' ); ?></th><td>
						<select name="ecl_settings[default_role]">
							<option value="ecl_user" <?php selected( $get( 'default_role', 'ecl_user' ), 'ecl_user' ); ?>><?php esc_html_e( 'User Biasa', 'eventchecklist' ); ?></option>
							<option value="ecl_event_team" <?php selected( $get( 'default_role' ), 'ecl_event_team' ); ?>><?php esc_html_e( 'Team Event', 'eventchecklist' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Admin Event hanya dapat diberikan oleh Administrator di menu Pengguna & Peran.', 'eventchecklist' ); ?></p>
					</td></tr>
					<tr><th><?php esc_html_e( 'Batas ukuran upload (MB)', 'eventchecklist' ); ?></th><td><input type="number" min="1" max="512" name="ecl_settings[max_upload_mb]" value="<?php echo esc_attr( $get( 'max_upload_mb', 25 ) ); ?>" class="small-text"> <span class="description"><?php /* translators: %s size */ printf( esc_html__( 'Batas server: %s', 'eventchecklist' ), esc_html( size_format( wp_max_upload_size() ) ) ); ?></span></td></tr>
					<tr><th><?php esc_html_e( 'Notifikasi email', 'eventchecklist' ); ?></th><td><label><input type="checkbox" name="ecl_settings[notify]" value="1" <?php checked( $get( 'notify', 1 ) ); ?>> <?php esc_html_e( 'Kirim email penugasan, komentar, undangan & pengingat harian', 'eventchecklist' ); ?></label><br>
						<label><?php esc_html_e( 'Ingatkan', 'eventchecklist' ); ?> <input type="number" min="1" max="30" class="small-text" name="ecl_settings[reminder_days]" value="<?php echo esc_attr( $get( 'reminder_days', 3 ) ); ?>"> <?php esc_html_e( 'hari sebelum deadline', 'eventchecklist' ); ?></label></td></tr>
					<tr><th><?php esc_html_e( 'Warna brand aplikasi', 'eventchecklist' ); ?></th><td><input type="color" name="ecl_settings[brand_color]" value="<?php echo esc_attr( $get( 'brand_color', '#4f46e5' ) ); ?>"></td></tr>
				</table>

				<h2 class="title"><?php esc_html_e( 'Login Google', 'eventchecklist' ); ?></h2>
				<p><?php esc_html_e( 'Buat OAuth Client ID (Web application) di Google Cloud Console → APIs & Services → Credentials. Authorized redirect URI:', 'eventchecklist' ); ?> <code><?php echo esc_html( ECL_Auth::callback_url( 'google' ) ); ?></code></p>
				<table class="form-table" role="presentation">
					<tr><th>Client ID</th><td><input type="text" class="regular-text" name="ecl_settings[google_client_id]" value="<?php echo esc_attr( $get( 'google_client_id' ) ); ?>"></td></tr>
					<tr><th>Client Secret</th><td><input type="password" class="regular-text" name="ecl_settings[google_client_secret]" value="" placeholder="<?php echo $get( 'google_client_secret' ) ? esc_attr__( '•••• tersimpan (kosongkan untuk mempertahankan)', 'eventchecklist' ) : ''; ?>" autocomplete="new-password"></td></tr>
				</table>

				<h2 class="title"><?php esc_html_e( 'Login Facebook', 'eventchecklist' ); ?></h2>
				<p><?php esc_html_e( 'Buat aplikasi di Meta for Developers → Facebook Login → Settings. Valid OAuth Redirect URI:', 'eventchecklist' ); ?> <code><?php echo esc_html( ECL_Auth::callback_url( 'facebook' ) ); ?></code></p>
				<table class="form-table" role="presentation">
					<tr><th>App ID</th><td><input type="text" class="regular-text" name="ecl_settings[facebook_app_id]" value="<?php echo esc_attr( $get( 'facebook_app_id' ) ); ?>"></td></tr>
					<tr><th>App Secret</th><td><input type="password" class="regular-text" name="ecl_settings[facebook_app_secret]" value="" placeholder="<?php echo $get( 'facebook_app_secret' ) ? esc_attr__( '•••• tersimpan (kosongkan untuk mempertahankan)', 'eventchecklist' ) : ''; ?>" autocomplete="new-password"></td></tr>
				</table>
				<p class="description"><?php esc_html_e( 'Ketik __clear__ pada kolom secret untuk menghapusnya.', 'eventchecklist' ); ?></p>

				<h2 class="title"><?php esc_html_e( 'Pelindungan Data Pribadi (UU 27/2022)', 'eventchecklist' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Nama Pengendali Data', 'eventchecklist' ); ?></th><td><input type="text" class="regular-text" name="ecl_settings[controller_name]" value="<?php echo esc_attr( $get( 'controller_name', get_bloginfo( 'name' ) ) ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Kontak Pengendali / DPO', 'eventchecklist' ); ?></th><td><input type="text" class="regular-text" name="ecl_settings[controller_contact]" value="<?php echo esc_attr( $get( 'controller_contact', get_option( 'admin_email' ) ) ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Retensi data event (bulan)', 'eventchecklist' ); ?></th><td><input type="number" min="1" max="120" class="small-text" name="ecl_settings[retention_months]" value="<?php echo esc_attr( $get( 'retention_months', 12 ) ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Versi teks pemberitahuan', 'eventchecklist' ); ?></th><td><input type="text" name="ecl_settings[notice_version]" value="<?php echo esc_attr( $get( 'notice_version', '2026-12-v1' ) ); ?>"> <p class="description"><?php esc_html_e( 'Ubah setiap kali teks pemberitahuan/kebijakan privasi berubah; tercatat di log persetujuan.', 'eventchecklist' ); ?></p></td></tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Users & roles page.
	 */
	public static function users_page() {
		$roles = array(
			'administrator'   => __( 'Administrator', 'eventchecklist' ),
			'ecl_event_admin' => __( 'Admin Event', 'eventchecklist' ),
			'ecl_event_team'  => __( 'Team Event', 'eventchecklist' ),
			'ecl_user'        => __( 'User Biasa', 'eventchecklist' ),
		);
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$users  = get_users(
			array(
				'number'   => 200,
				'search'   => $search ? '*' . $search . '*' : '',
				'orderby'  => 'registered',
				'order'    => 'DESC',
			)
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Pengguna & Peran', 'eventchecklist' ); ?></h1>
			<table class="widefat striped" style="max-width:900px;margin:12px 0">
				<thead><tr><th><?php esc_html_e( 'Peran', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Hak akses', 'eventchecklist' ); ?></th></tr></thead>
				<tbody>
					<tr><td><strong>Administrator</strong></td><td><?php esc_html_e( 'Semua event, pengaturan plugin, login sosial, peran pengguna, log PDP.', 'eventchecklist' ); ?></td></tr>
					<tr><td><strong>Admin Event</strong></td><td><?php esc_html_e( 'Membuat event baru; mengelola event yang ia buat/ditunjuk (anggota, persetujuan RAB & vendor, hapus).', 'eventchecklist' ); ?></td></tr>
					<tr><td><strong>Team Event</strong></td><td><?php esc_html_e( 'Dapat ditunjuk sebagai Ketua Event, Ketua Divisi, atau Team; mengerjakan & memperbarui tugas sesuai divisi.', 'eventchecklist' ); ?></td></tr>
					<tr><td><strong>User Biasa</strong></td><td><?php esc_html_e( 'Melihat event yang mengundangnya sebagai Viewer, atau portal Vendor (hanya item vendornya).', 'eventchecklist' ); ?></td></tr>
				</tbody>
			</table>
			<form method="get"><input type="hidden" name="page" value="ecl-users"><p class="search-box"><input type="search" name="s" value="<?php echo esc_attr( $search ); ?>"> <button class="button"><?php esc_html_e( 'Cari', 'eventchecklist' ); ?></button></p></form>
			<table class="widefat striped">
				<thead><tr><th><?php esc_html_e( 'Nama', 'eventchecklist' ); ?></th><th>Email</th><th><?php esc_html_e( 'Login', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Terdaftar', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Peran', 'eventchecklist' ); ?></th></tr></thead>
				<tbody>
				<?php
				foreach ( $users as $u ) :
					$current = '';
					foreach ( array_keys( $roles ) as $r ) {
						if ( in_array( $r, $u->roles, true ) ) {
							$current = $r;
							break;
						}
					}
					$via = array();
					foreach ( array( 'google', 'facebook' ) as $p ) {
						if ( get_user_meta( $u->ID, 'ecl_' . $p . '_id', true ) ) {
							$via[] = ucfirst( $p );
						}
					}
					?>
					<tr>
						<td><?php echo esc_html( $u->display_name ); ?></td>
						<td><?php echo esc_html( $u->user_email ); ?></td>
						<td><?php echo esc_html( $via ? implode( ', ', $via ) : 'Email' ); ?></td>
						<td><?php echo esc_html( mysql2date( 'j M Y', $u->user_registered ) ); ?></td>
						<td>
							<?php if ( get_current_user_id() === $u->ID ) : ?>
								<?php echo esc_html( $roles[ $current ] ?? implode( ', ', $u->roles ) ); ?>
							<?php else : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:6px">
								<input type="hidden" name="action" value="ecl_set_role">
								<input type="hidden" name="user_id" value="<?php echo (int) $u->ID; ?>">
								<?php wp_nonce_field( 'ecl_set_role_' . $u->ID ); ?>
								<select name="role">
									<?php foreach ( $roles as $k => $l ) : ?>
										<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $current, $k ); ?>><?php echo esc_html( $l ); ?></option>
									<?php endforeach; ?>
									<?php if ( ! $current ) : ?>
										<option value="" selected><?php echo esc_html( implode( ', ', $u->roles ) ); ?></option>
									<?php endif; ?>
								</select>
								<button class="button"><?php esc_html_e( 'Simpan', 'eventchecklist' ); ?></button>
							</form>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Set role handler.
	 */
	public static function set_role() {
		$uid = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		check_admin_referer( 'ecl_set_role_' . $uid );
		if ( ! current_user_can( 'ecl_manage_all' ) || ! current_user_can( 'promote_users' ) || get_current_user_id() === $uid ) {
			wp_die( esc_html__( 'Tidak diizinkan.', 'eventchecklist' ), 403 );
		}
		$role = isset( $_POST['role'] ) ? sanitize_key( $_POST['role'] ) : '';
		if ( in_array( $role, array( 'administrator', 'ecl_event_admin', 'ecl_event_team', 'ecl_user' ), true ) ) {
			$u = get_userdata( $uid );
			if ( $u ) {
				$u->set_role( $role );
			}
		}
		wp_safe_redirect( admin_url( 'admin.php?page=ecl-users&updated=1' ) );
		exit;
	}

	/**
	 * Consent log page.
	 */
	public static function consents_page() {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . ECL_Install::table( 'consents' ) . ' ORDER BY id DESC LIMIT 200' ); // phpcs:ignore WordPress.DB
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Log Persetujuan & Pemberitahuan (UU PDP Pasal 24)', 'eventchecklist' ); ?></h1>
			<p><?php esc_html_e( 'Bukti pemberitahuan/persetujuan per pengguna: waktu, konteks, tujuan, versi teks. IP disimpan dalam bentuk hash.', 'eventchecklist' ); ?> <a href="<?php echo esc_url( admin_url( 'export-personal-data.php' ) ); ?>"><?php esc_html_e( 'Ekspor Data Pribadi', 'eventchecklist' ); ?></a> · <a href="<?php echo esc_url( admin_url( 'erase-personal-data.php' ) ); ?>"><?php esc_html_e( 'Hapus Data Pribadi', 'eventchecklist' ); ?></a></p>
			<table class="widefat striped">
				<thead><tr><th>#</th><th><?php esc_html_e( 'Waktu', 'eventchecklist' ); ?></th><th>Email</th><th><?php esc_html_e( 'Konteks', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Tujuan', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Status', 'eventchecklist' ); ?></th><th><?php esc_html_e( 'Versi', 'eventchecklist' ); ?></th></tr></thead>
				<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="7"><?php esc_html_e( 'Belum ada catatan.', 'eventchecklist' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $rows as $r ) : ?>
					<tr><td><?php echo (int) $r->id; ?></td><td><?php echo esc_html( $r->created_at ); ?></td><td><?php echo esc_html( $r->email ); ?></td><td><?php echo esc_html( $r->context ); ?></td><td><?php echo esc_html( $r->purpose ); ?></td><td><?php echo $r->granted ? '✔' : '✖'; ?></td><td><?php echo esc_html( $r->notice_version ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
