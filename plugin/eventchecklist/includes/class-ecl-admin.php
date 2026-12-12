<?php
/**
 * wp-admin screens: settings, users & roles, consent log.
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin.
 */
class ECL_Admin {

	/**
	 * Plugin admin pages.
	 *
	 * @var array
	 */
	private static $pages = array( 'ecl-settings', 'ecl-users', 'ecl-menus', 'ecl-logs', 'ecl-consents' );

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_ecl_set_role', array( __CLASS__, 'set_role' ) );
		add_action( 'admin_post_ecl_consents_csv', array( __CLASS__, 'consents_csv' ) );
		add_action( 'admin_post_ecl_admin_assign', array( __CLASS__, 'admin_assign' ) );
		add_action( 'admin_post_ecl_admin_unassign', array( __CLASS__, 'admin_unassign' ) );
		add_action( 'admin_post_ecl_save_menus', array( __CLASS__, 'save_menus' ) );
		add_action( 'admin_post_ecl_logs_csv', array( __CLASS__, 'logs_csv' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ECL_FILE ), array( __CLASS__, 'links' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
	}

	/**
	 * Current plugin page slug or ''.
	 *
	 * @return string
	 */
	private static function current() {
		$p = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return in_array( $p, self::$pages, true ) ? $p : '';
	}

	/**
	 * Body class.
	 *
	 * @param string $c Classes.
	 * @return string
	 */
	public static function body_class( $c ) {
		return self::current() ? $c . ' ecla-screen' : $c;
	}

	/**
	 * Styles only on our screens.
	 */
	public static function assets() {
		if ( ! self::current() ) {
			return;
		}
		wp_enqueue_style( 'ecl-admin', ECL_URL . 'assets/css/admin.css', array(), ECL_VERSION );
		wp_enqueue_script( 'ecl-admin', ECL_URL . 'assets/js/admin.js', array(), ECL_VERSION, true );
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
		$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#a7aaad" d="M4 2h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2zm1.6 8.3-1.1 1.1 3.3 3.3 7.7-7.7-1.1-1.1-6.6 6.6z"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		add_menu_page( __( 'Event Checklist', 'eventchecklist' ), __( 'Event Checklist', 'eventchecklist' ), 'ecl_manage_all', 'ecl-settings', array( __CLASS__, 'page' ), $icon, 26 );
		add_submenu_page( 'ecl-settings', __( 'Pengaturan', 'eventchecklist' ), __( 'Pengaturan', 'eventchecklist' ), 'ecl_manage_all', 'ecl-settings', array( __CLASS__, 'page' ) );
		$fresh = self::unassigned_count();
		add_submenu_page( 'ecl-settings', __( 'Pengguna & Peran', 'eventchecklist' ), __( 'Pengguna & Peran', 'eventchecklist' ) . ( $fresh ? ' <span class="awaiting-mod">' . (int) $fresh . '</span>' : '' ), 'ecl_manage_all', 'ecl-users', array( __CLASS__, 'users_page' ) );
		add_submenu_page( 'ecl-settings', __( 'Akses Menu per Peran', 'eventchecklist' ), __( 'Akses Menu', 'eventchecklist' ), 'ecl_manage_all', 'ecl-menus', array( __CLASS__, 'menus_page' ) );
		add_submenu_page( 'ecl-settings', __( 'Riwayat Akses & Aktivitas', 'eventchecklist' ), __( 'Riwayat & Log', 'eventchecklist' ), 'ecl_manage_all', 'ecl-logs', array( __CLASS__, 'logs_page' ) );
		add_submenu_page( 'ecl-settings', __( 'Log Persetujuan (PDP)', 'eventchecklist' ), __( 'Log PDP', 'eventchecklist' ), 'ecl_manage_all', 'ecl-consents', array( __CLASS__, 'consents_page' ) );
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
			'allow_register'     => empty( $in['allow_register'] ) ? 0 : 1,
			'default_role'       => in_array( $in['default_role'] ?? '', array( 'ecl_user', 'ecl_event_team', 'subscriber' ), true ) ? $in['default_role'] : 'ecl_user',
			'max_upload_mb'      => max( 1, min( 512, (int) ( $in['max_upload_mb'] ?? 25 ) ) ),
			'notify'             => empty( $in['notify'] ) ? 0 : 1,
			'reminder_days'      => max( 1, min( 30, (int) ( $in['reminder_days'] ?? 3 ) ) ),
			'retention_months'   => max( 1, min( 120, (int) ( $in['retention_months'] ?? 12 ) ) ),
			'log_retention_days' => max( 7, min( 730, (int) ( $in['log_retention_days'] ?? 180 ) ) ),
			'log_full_ip'        => empty( $in['log_full_ip'] ) ? 0 : 1,
			'google_client_id'   => sanitize_text_field( $in['google_client_id'] ?? '' ),
			'controller_name'    => sanitize_text_field( $in['controller_name'] ?? '' ),
			'controller_contact' => sanitize_text_field( $in['controller_contact'] ?? '' ),
			'notice_version'     => sanitize_text_field( $in['notice_version'] ?? '2026-12-v2' ),
			'brand_color'        => sanitize_hex_color( $in['brand_color'] ?? '#6029fc' ) ? sanitize_hex_color( $in['brand_color'] ) : '#6029fc',
			'demo_public'        => empty( $in['demo_public'] ) ? 0 : 1,
			'gh_repo'            => preg_match( '#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', trim( (string) ( $in['gh_repo'] ?? '' ) ) ) ? trim( $in['gh_repo'] ) : ECL_Updater::DEFAULT_REPO,
		);
		$t               = sanitize_text_field( $in['gh_token'] ?? '' );
		$out['gh_token'] = '' === $t ? ( $old['gh_token'] ?? '' ) : $t;
		if ( ! empty( $in['ecl_clear_gh_token'] ) ) {
			$out['gh_token'] = '';
		}
		if ( ( $old['gh_repo'] ?? '' ) !== $out['gh_repo'] || ( $old['gh_token'] ?? '' ) !== $out['gh_token'] ) {
			ECL_Updater::flush();
		}
		// Keep the secret when the field is left blank.
		$v                           = sanitize_text_field( $in['google_client_secret'] ?? '' );
		$out['google_client_secret'] = '' === $v ? ( $old['google_client_secret'] ?? '' ) : ( '__clear__' === $v ? '' : $v );
		if ( ! empty( $in['ecl_clear_google_secret'] ) ) {
			$out['google_client_secret'] = '';
		}
		return $out;
	}

	/* --------------------------------------------------------------- Layout */

	/**
	 * Branded header + tabs.
	 *
	 * @param string $title    Page title.
	 * @param string $subtitle Subtitle.
	 */
	private static function header( $title, $subtitle ) {
		$cur  = self::current();
		$tabs = array(
			'ecl-settings' => array( __( 'Pengaturan', 'eventchecklist' ), 'dashicons-admin-generic' ),
			'ecl-users'    => array( __( 'Pengguna & Peran', 'eventchecklist' ), 'dashicons-groups' ),
			'ecl-menus'    => array( __( 'Akses Menu', 'eventchecklist' ), 'dashicons-lock' ),
			'ecl-logs'     => array( __( 'Riwayat & Log', 'eventchecklist' ), 'dashicons-backup' ),
			'ecl-consents' => array( __( 'Log PDP', 'eventchecklist' ), 'dashicons-shield' ),
		);
		?>
		<div class="ecla-hero">
			<div class="ecla-hero__in">
				<div class="ecla-hero__brand">
					<?php echo ecl_logo( 'white', 40 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span class="ecla-hero__ver">v<?php echo esc_html( ECL_VERSION ); ?></span>
				</div>
				<div class="ecla-hero__actions">
					<a class="ecla-btn ecla-btn--light" href="<?php echo esc_url( ECL_Auth::page_url( 'app' ) ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-external"></span> <?php esc_html_e( 'Buka Dashboard', 'eventchecklist' ); ?></a>
				</div>
			</div>
			<nav class="ecla-tabs" aria-label="<?php esc_attr_e( 'Menu Event Checklist', 'eventchecklist' ); ?>">
				<?php foreach ( $tabs as $slug => $t ) : ?>
					<a class="ecla-tab<?php echo $slug === $cur ? ' is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $slug ) ); ?>" <?php echo $slug === $cur ? 'aria-current="page"' : ''; ?>><span class="dashicons <?php echo esc_attr( $t[1] ); ?>"></span> <?php echo esc_html( $t[0] ); ?></a>
				<?php endforeach; ?>
			</nav>
		</div>
		<div class="ecla-head">
			<h1><?php echo esc_html( $title ); ?></h1>
			<p><?php echo esc_html( $subtitle ); ?></p>
		</div>
		<hr class="wp-header-end">
		<?php
	}

	/**
	 * Toggle switch.
	 *
	 * @param string $name    Field name.
	 * @param bool   $checked Checked.
	 * @param string $label   Accessible label.
	 */
	private static function toggle( $name, $checked, $label ) {
		?>
		<label class="ecla-switch">
			<input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $checked ); ?>>
			<span class="ecla-switch__ui" aria-hidden="true"></span>
			<span class="screen-reader-text"><?php echo esc_html( $label ); ?></span>
		</label>
		<?php
	}

	/**
	 * Setting row.
	 *
	 * @param string   $label Label.
	 * @param string   $desc  Description.
	 * @param callable $ctrl  Control renderer.
	 * @param string   $for   Input id.
	 */
	private static function row( $label, $desc, $ctrl, $for = '' ) {
		?>
		<div class="ecla-row">
			<div class="ecla-row__l">
				<?php if ( $for ) : ?>
					<label for="<?php echo esc_attr( $for ); ?>"><?php echo esc_html( $label ); ?></label>
				<?php else : ?>
					<strong><?php echo esc_html( $label ); ?></strong>
				<?php endif; ?>
				<?php if ( $desc ) : ?><p><?php echo wp_kses( $desc, array( 'code' => array(), 'a' => array( 'href' => array() ), 'strong' => array() ) ); ?></p><?php endif; ?>
			</div>
			<div class="ecla-row__c"><?php $ctrl(); ?></div>
		</div>
		<?php
	}

	/* ------------------------------------------------------------- Settings */

	/**
	 * Settings page.
	 */
	public static function page() {
		$o   = (array) get_option( 'ecl_settings', array() );
		$get = static function ( $k, $d = '' ) use ( $o ) {
			return isset( $o[ $k ] ) && '' !== $o[ $k ] ? $o[ $k ] : $d;
		};
		$g_on     = (bool) ECL_Auth::enabled_providers();
		$reg_on   = (bool) $get( 'allow_register', 1 );
		$mail_on  = (bool) $get( 'notify', 1 );
		$callback = ECL_Auth::callback_url( 'google' );
		$sections = array(
			'umum'    => array( __( 'Umum', 'eventchecklist' ), 'dashicons-admin-settings' ),
			'google'  => array( __( 'Login Google', 'eventchecklist' ), 'dashicons-google' ),
			'notif'   => array( __( 'Notifikasi', 'eventchecklist' ), 'dashicons-email-alt' ),
			'pdp'     => array( __( 'Privasi (UU PDP)', 'eventchecklist' ), 'dashicons-shield' ),
			'tampil'  => array( __( 'Tampilan', 'eventchecklist' ), 'dashicons-admin-appearance' ),
			'update'  => array( __( 'Pembaruan', 'eventchecklist' ), 'dashicons-update' ),
			'demo'    => array( __( 'Demo Publik', 'eventchecklist' ), 'dashicons-visibility' ),
			'halaman' => array( __( 'Halaman', 'eventchecklist' ), 'dashicons-admin-page' ),
		);
		?>
		<div class="wrap ecla">
			<?php self::header( __( 'Pengaturan', 'eventchecklist' ), __( 'Atur pendaftaran, login Google, notifikasi, dan kepatuhan pelindungan data pribadi.', 'eventchecklist' ) ); ?>
			<?php settings_errors( 'ecl_settings' ); ?>
			<?php if ( isset( $_GET['checked'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Pengecekan pembaruan selesai.', 'eventchecklist' ); ?></p></div>
			<?php endif; ?>

			<div class="ecla-stats">
				<div class="ecla-stat"><span class="ecla-dot <?php echo $reg_on ? 'is-on' : 'is-off'; ?>"></span><div><small><?php esc_html_e( 'Pendaftaran', 'eventchecklist' ); ?></small><strong><?php echo $reg_on ? esc_html__( 'Terbuka', 'eventchecklist' ) : esc_html__( 'Ditutup', 'eventchecklist' ); ?></strong></div></div>
				<div class="ecla-stat"><span class="ecla-dot <?php echo $g_on ? 'is-on' : 'is-warn'; ?>"></span><div><small><?php esc_html_e( 'Login Google', 'eventchecklist' ); ?></small><strong><?php echo $g_on ? esc_html__( 'Aktif', 'eventchecklist' ) : esc_html__( 'Belum dikonfigurasi', 'eventchecklist' ); ?></strong></div></div>
				<div class="ecla-stat"><span class="ecla-dot <?php echo $mail_on ? 'is-on' : 'is-off'; ?>"></span><div><small><?php esc_html_e( 'Email notifikasi', 'eventchecklist' ); ?></small><strong><?php echo $mail_on ? esc_html__( 'Aktif', 'eventchecklist' ) : esc_html__( 'Nonaktif', 'eventchecklist' ); ?></strong></div></div>
				<div class="ecla-stat"><span class="ecla-dot is-on"></span><div><small><?php esc_html_e( 'Versi pemberitahuan', 'eventchecklist' ); ?></small><strong><?php echo esc_html( ecl_notice_version() ); ?></strong></div></div>
			</div>

			<div class="ecla-layout">
				<nav class="ecla-side" aria-label="<?php esc_attr_e( 'Bagian pengaturan', 'eventchecklist' ); ?>">
					<?php foreach ( $sections as $id => $s ) : ?>
						<a href="#ecla-<?php echo esc_attr( $id ); ?>"><span class="dashicons <?php echo esc_attr( $s[1] ); ?>"></span> <?php echo esc_html( $s[0] ); ?></a>
					<?php endforeach; ?>
				</nav>

				<form method="post" action="options.php" class="ecla-main">
					<?php settings_fields( 'ecl_settings' ); ?>

					<section class="ecla-card" id="ecla-umum">
						<header class="ecla-card__h"><h2><?php esc_html_e( 'Umum', 'eventchecklist' ); ?></h2><p><?php esc_html_e( 'Siapa yang boleh mendaftar dan peran awalnya.', 'eventchecklist' ); ?></p></header>
						<?php
						self::row(
							__( 'Pendaftaran publik', 'eventchecklist' ),
							__( 'Izinkan pengunjung membuat akun dengan email atau Google. Bila ditutup, anggota baru hanya bisa masuk lewat undangan.', 'eventchecklist' ),
							static function () use ( $reg_on ) {
								self::toggle( 'ecl_settings[allow_register]', $reg_on, __( 'Pendaftaran publik', 'eventchecklist' ) );
							}
						);
						self::row(
							__( 'Peran default pendaftar', 'eventchecklist' ),
							__( 'Admin Event hanya dapat diberikan oleh Administrator di menu Pengguna & Peran.', 'eventchecklist' ),
							static function () use ( $get ) {
								?>
								<select id="ecla-role" name="ecl_settings[default_role]">
									<option value="ecl_user" <?php selected( $get( 'default_role', 'ecl_user' ), 'ecl_user' ); ?>><?php esc_html_e( 'User Biasa', 'eventchecklist' ); ?></option>
									<option value="ecl_event_team" <?php selected( $get( 'default_role' ), 'ecl_event_team' ); ?>><?php esc_html_e( 'Team Event', 'eventchecklist' ); ?></option>
								</select>
								<?php
							},
							'ecla-role'
						);
						self::row(
							__( 'Batas ukuran upload', 'eventchecklist' ),
							/* translators: %s size */
							sprintf( __( 'Per file, dalam MB. Batas server saat ini: <strong>%s</strong>.', 'eventchecklist' ), esc_html( size_format( wp_max_upload_size() ) ) ),
							static function () use ( $get ) {
								?>
								<div class="ecla-input-suffix"><input id="ecla-mb" type="number" min="1" max="512" name="ecl_settings[max_upload_mb]" value="<?php echo esc_attr( $get( 'max_upload_mb', 25 ) ); ?>"><span>MB</span></div>
								<?php
							},
							'ecla-mb'
						);
						?>
					</section>

					<section class="ecla-card" id="ecla-google">
						<header class="ecla-card__h">
							<h2><?php esc_html_e( 'Login Google', 'eventchecklist' ); ?> <span class="ecla-pill <?php echo $g_on ? 'is-on' : 'is-warn'; ?>"><?php echo $g_on ? esc_html__( 'Aktif', 'eventchecklist' ) : esc_html__( 'Belum aktif', 'eventchecklist' ); ?></span></h2>
							<p><?php esc_html_e( 'Pengguna masuk atau mendaftar dengan satu klik memakai akun Google (Gmail).', 'eventchecklist' ); ?></p>
						</header>
						<ol class="ecla-steps">
							<li><?php echo wp_kses( __( 'Buka <strong>Google Cloud Console → APIs &amp; Services → Credentials</strong>, buat <strong>OAuth client ID</strong> jenis <em>Web application</em>.', 'eventchecklist' ), array( 'strong' => array(), 'em' => array() ) ); ?></li>
							<li><?php esc_html_e( 'Tambahkan Authorized redirect URI berikut:', 'eventchecklist' ); ?>
								<div class="ecla-copy"><code><?php echo esc_html( $callback ); ?></code><button type="button" class="button button-small" data-ecla-copy="<?php echo esc_attr( $callback ); ?>"><?php esc_html_e( 'Salin', 'eventchecklist' ); ?></button></div>
							</li>
							<li><?php esc_html_e( 'Di OAuth consent screen, isi nama aplikasi, logo, dan tautan Kebijakan Privasi situs ini, lalu publikasikan (Production).', 'eventchecklist' ); ?></li>
							<li><?php esc_html_e( 'Tempel Client ID dan Client Secret di bawah, lalu simpan.', 'eventchecklist' ); ?></li>
						</ol>
						<?php
						self::row(
							'Client ID',
							'',
							static function () use ( $get ) {
								?>
								<input id="ecla-gid" type="text" class="ecla-wide" name="ecl_settings[google_client_id]" value="<?php echo esc_attr( $get( 'google_client_id' ) ); ?>" placeholder="1234567890-xxxx.apps.googleusercontent.com" spellcheck="false">
								<?php
							},
							'ecla-gid'
						);
						self::row(
							'Client Secret',
							__( 'Disimpan di database dan tidak ditampilkan lagi. Kosongkan untuk mempertahankan nilai lama.', 'eventchecklist' ),
							static function () use ( $get ) {
								$has = (bool) $get( 'google_client_secret' );
								?>
								<input id="ecla-gsec" type="password" class="ecla-wide" name="ecl_settings[google_client_secret]" value="" placeholder="<?php echo $has ? esc_attr__( '•••••••• tersimpan', 'eventchecklist' ) : 'GOCSPX-…'; ?>" autocomplete="new-password" spellcheck="false">
								<?php if ( $has ) : ?>
									<label class="ecla-inline-check"><input type="checkbox" name="ecl_settings[ecl_clear_google_secret]" value="1"> <?php esc_html_e( 'Hapus secret tersimpan', 'eventchecklist' ); ?></label>
								<?php endif; ?>
								<?php
							},
							'ecla-gsec'
						);
						?>
					</section>

					<section class="ecla-card" id="ecla-notif">
						<header class="ecla-card__h"><h2><?php esc_html_e( 'Notifikasi', 'eventchecklist' ); ?></h2><p><?php esc_html_e( 'Email penugasan, komentar, undangan, permintaan bergabung, dan pengingat deadline.', 'eventchecklist' ); ?></p></header>
						<?php
						self::row(
							__( 'Email notifikasi', 'eventchecklist' ),
							__( 'Gunakan plugin SMTP agar email tidak masuk spam.', 'eventchecklist' ),
							static function () use ( $mail_on ) {
								self::toggle( 'ecl_settings[notify]', $mail_on, __( 'Email notifikasi', 'eventchecklist' ) );
							}
						);
						self::row(
							__( 'Pengingat deadline', 'eventchecklist' ),
							__( 'Ringkasan harian dikirim ke penanggung jawab item yang mendekati atau melewati deadline.', 'eventchecklist' ),
							static function () use ( $get ) {
								?>
								<div class="ecla-input-suffix"><input id="ecla-rem" type="number" min="1" max="30" name="ecl_settings[reminder_days]" value="<?php echo esc_attr( $get( 'reminder_days', 3 ) ); ?>"><span><?php esc_html_e( 'hari sebelum', 'eventchecklist' ); ?></span></div>
								<?php
							},
							'ecla-rem'
						);
						?>
					</section>

					<section class="ecla-card" id="ecla-pdp">
						<header class="ecla-card__h"><h2><?php esc_html_e( 'Privasi (UU 27/2022)', 'eventchecklist' ); ?></h2><p><?php esc_html_e( 'Identitas pengendali dan masa retensi yang tampil di setiap pemberitahuan data pribadi (Pasal 21).', 'eventchecklist' ); ?></p></header>
						<?php
						self::row(
							__( 'Nama Pengendali Data', 'eventchecklist' ),
							__( 'Organisasi atau penyelenggara yang menentukan tujuan pemrosesan.', 'eventchecklist' ),
							static function () use ( $get ) {
								?>
								<input id="ecla-cn" type="text" class="ecla-wide" name="ecl_settings[controller_name]" value="<?php echo esc_attr( $get( 'controller_name', get_bloginfo( 'name' ) ) ); ?>">
								<?php
							},
							'ecla-cn'
						);
						self::row(
							__( 'Kontak Pengendali / DPO', 'eventchecklist' ),
							__( 'Email atau nomor yang menerima permintaan hak subjek data (wajib dijawab ≤ 3 × 24 jam).', 'eventchecklist' ),
							static function () use ( $get ) {
								?>
								<input id="ecla-cc" type="text" class="ecla-wide" name="ecl_settings[controller_contact]" value="<?php echo esc_attr( $get( 'controller_contact', get_option( 'admin_email' ) ) ); ?>">
								<?php
							},
							'ecla-cc'
						);
						self::row(
							__( 'Retensi data event', 'eventchecklist' ),
							__( 'Lama data disimpan setelah event selesai.', 'eventchecklist' ),
							static function () use ( $get ) {
								?>
								<div class="ecla-input-suffix"><input id="ecla-ret" type="number" min="1" max="120" name="ecl_settings[retention_months]" value="<?php echo esc_attr( $get( 'retention_months', 12 ) ); ?>"><span><?php esc_html_e( 'bulan', 'eventchecklist' ); ?></span></div>
								<?php
							},
							'ecla-ret'
						);
						self::row(
							__( 'Simpan riwayat akses', 'eventchecklist' ),
							__( 'Log masuk/keluar, halaman yang dibuka, dan aksi pengguna dihapus otomatis setelah jangka ini.', 'eventchecklist' ),
							static function () use ( $get ) {
								?>
								<div class="ecla-input-suffix"><input id="ecla-logret" type="number" min="7" max="730" name="ecl_settings[log_retention_days]" value="<?php echo esc_attr( $get( 'log_retention_days', 180 ) ); ?>"><span><?php esc_html_e( 'hari', 'eventchecklist' ); ?></span></div>
								<?php
							},
							'ecla-logret'
						);
						self::row(
							__( 'Simpan alamat IP lengkap', 'eventchecklist' ),
							__( 'Nyala (bawaan): IP lengkap disimpan untuk menelusuri insiden keamanan dan dihapus bersama riwayat setelah masa simpan. Matikan untuk menyamarkan IP, misalnya <code>103.20.14.0</code>. Ubah juga versi teks pemberitahuan bila diganti.', 'eventchecklist' ),
							static function () use ( $get ) {
								self::toggle( 'ecl_settings[log_full_ip]', (bool) $get( 'log_full_ip', 1 ), __( 'Simpan alamat IP lengkap', 'eventchecklist' ) );
							}
						);
						self::row(
							__( 'Versi teks pemberitahuan', 'eventchecklist' ),
							__( 'Ubah setiap kali teks pemberitahuan atau kebijakan privasi berubah. Versi ini tercatat di Log PDP sebagai bukti (Pasal 24).', 'eventchecklist' ),
							static function () use ( $get ) {
								?>
								<input id="ecla-nv" type="text" name="ecl_settings[notice_version]" value="<?php echo esc_attr( $get( 'notice_version', '2026-12-v2' ) ); ?>">
								<?php
							},
							'ecla-nv'
						);
						?>
					</section>

					<section class="ecla-card" id="ecla-tampil">
						<header class="ecla-card__h"><h2><?php esc_html_e( 'Tampilan', 'eventchecklist' ); ?></h2><p><?php esc_html_e( 'Warna aksen dashboard aplikasi.', 'eventchecklist' ); ?></p></header>
						<?php
						self::row(
							__( 'Warna brand', 'eventchecklist' ),
							__( 'Default mengikuti logo: ungu #6029FC.', 'eventchecklist' ),
							static function () use ( $get ) {
								?>
								<input id="ecla-bc" type="color" name="ecl_settings[brand_color]" value="<?php echo esc_attr( $get( 'brand_color', '#6029fc' ) ); ?>">
								<?php
							},
							'ecla-bc'
						);
						?>
					</section>

					<?php
					$st      = ECL_Updater::status();
					$latest  = $st['version'] ?? '';
					$tver    = ECL_Updater::theme_version();
					$pending = ( $latest && version_compare( $latest, ECL_VERSION, '>' ) ) || ( $latest && $tver && version_compare( $latest, $tver, '>' ) );
					?>
					<section class="ecla-card" id="ecla-update">
						<header class="ecla-card__h">
							<h2><?php esc_html_e( 'Pembaruan dari GitHub', 'eventchecklist' ); ?>
								<?php if ( $latest ) : ?><span class="ecla-pill <?php echo $pending ? 'is-warn' : 'is-on'; ?>"><?php echo $pending ? esc_html__( 'Ada versi baru', 'eventchecklist' ) : esc_html__( 'Terbaru', 'eventchecklist' ); ?></span><?php endif; ?>
							</h2>
							<p><?php esc_html_e( 'Plugin dan tema dicek ke GitHub Releases setiap 6 jam. Versi baru muncul di Dasbor → Pembaruan dan bisa dipasang dengan satu klik, seperti plugin biasa.', 'eventchecklist' ); ?></p>
						</header>
						<div class="ecla-verlist">
							<div><small><?php esc_html_e( 'Plugin terpasang', 'eventchecklist' ); ?></small><strong><?php echo esc_html( ECL_VERSION ); ?></strong></div>
							<div><small><?php esc_html_e( 'Tema terpasang', 'eventchecklist' ); ?></small><strong><?php echo esc_html( $tver ? $tver : '—' ); ?></strong></div>
							<div><small><?php esc_html_e( 'Rilis terbaru di GitHub', 'eventchecklist' ); ?></small><strong><?php echo esc_html( $latest ? $latest : ( ! empty( $st['error'] ) ? __( 'Belum ada rilis', 'eventchecklist' ) : '—' ) ); ?></strong></div>
							<div><small><?php esc_html_e( 'Terakhir dicek', 'eventchecklist' ); ?></small><strong><?php echo ! empty( $st['checked'] ) ? esc_html( human_time_diff( $st['checked'] ) . ' ' . __( 'lalu', 'eventchecklist' ) ) : '—'; ?></strong></div>
						</div>
						<?php if ( ! empty( $st['error'] ) && ! $latest ) : ?>
							<p class="ecla-warnline">
								<?php
								/* translators: %s error */
								printf( esc_html__( 'GitHub menjawab: %s. Pastikan repositori benar dan sudah punya rilis (tag vX.Y.Z) berisi eventchecklist-plugin.zip dan eventchecklist-theme.zip.', 'eventchecklist' ), esc_html( $st['error'] ) );
								?>
							</p>
						<?php endif; ?>
						<div class="ecla-btnrow">
							<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ecl_check_updates' ), 'ecl_check_updates' ) ); ?>"><span class="dashicons dashicons-update"></span> <?php esc_html_e( 'Cek pembaruan sekarang', 'eventchecklist' ); ?></a>
							<?php if ( $pending ) : ?><a class="button button-primary" href="<?php echo esc_url( admin_url( 'update-core.php' ) ); ?>"><?php esc_html_e( 'Buka halaman Pembaruan', 'eventchecklist' ); ?></a><?php endif; ?>
							<?php if ( ! empty( $st['url'] ) ) : ?><a class="button" href="<?php echo esc_url( $st['url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Catatan rilis', 'eventchecklist' ); ?></a><?php endif; ?>
						</div>
						<?php
						self::row(
							__( 'Repositori', 'eventchecklist' ),
							__( 'Format <code>pemilik/nama-repo</code>.', 'eventchecklist' ),
							static function () use ( $get ) {
								?>
								<input id="ecla-repo" type="text" class="ecla-wide" name="ecl_settings[gh_repo]" value="<?php echo esc_attr( $get( 'gh_repo', ECL_Updater::DEFAULT_REPO ) ); ?>" spellcheck="false">
								<?php
							},
							'ecla-repo'
						);
						self::row(
							__( 'Token GitHub (opsional)', 'eventchecklist' ),
							__( 'Hanya perlu bila repositori dibuat privat. Pakai fine-grained token dengan akses <strong>Contents: Read-only</strong> untuk repositori ini saja. Token hanya dikirim ke api.github.com.', 'eventchecklist' ),
							static function () use ( $get ) {
								$has = (bool) $get( 'gh_token' );
								?>
								<input id="ecla-ght" type="password" class="ecla-wide" name="ecl_settings[gh_token]" value="" placeholder="<?php echo $has ? esc_attr__( '•••••••• tersimpan', 'eventchecklist' ) : 'github_pat_…'; ?>" autocomplete="new-password" spellcheck="false">
								<?php if ( $has ) : ?>
									<label class="ecla-inline-check"><input type="checkbox" name="ecl_settings[ecl_clear_gh_token]" value="1"> <?php esc_html_e( 'Hapus token tersimpan', 'eventchecklist' ); ?></label>
								<?php endif; ?>
								<?php
							},
							'ecla-ght'
						);
						?>
					</section>

					<section class="ecla-card" id="ecla-demo">
						<header class="ecla-card__h"><h2><?php esc_html_e( 'Demo publik', 'eventchecklist' ); ?></h2><p><?php esc_html_e( 'Dua event contoh yang bisa dibuka pengunjung tanpa akun, hanya-baca, dan ditampilkan di halaman depan tema. Hanya event yang dibuat dari tombol di bawah yang bisa menjadi demo, jadi event sungguhan tidak pernah terbuka untuk umum.', 'eventchecklist' ); ?></p></header>
						<?php
						$ecl_msg = isset( $_GET['ecl_msg'] ) ? sanitize_key( $_GET['ecl_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
						if ( 'demo-created' === $ecl_msg ) :
							?>
							<div class="notice notice-success inline"><p><?php esc_html_e( 'Event demo dibuat ulang dengan data contoh.', 'eventchecklist' ); ?></p></div>
						<?php elseif ( 'demo-removed' === $ecl_msg ) : ?>
							<div class="notice notice-success inline"><p><?php esc_html_e( 'Event demo dihapus.', 'eventchecklist' ); ?></p></div>
						<?php endif; ?>
						<?php
						self::row(
							__( 'Tampilkan demo', 'eventchecklist' ),
							__( 'Matikan untuk menyembunyikan demo dari pengunjung tanpa menghapus datanya.', 'eventchecklist' ),
							static function () use ( $get ) {
								self::toggle( 'ecl_settings[demo_public]', (bool) $get( 'demo_public', 1 ), __( 'Tampilkan demo publik', 'eventchecklist' ) );
							}
						);
						$demo_ids = ECL_Demo::ids();
						?>
						<ul class="ecla-pages">
							<?php
							foreach ( $demo_ids as $did ) :
								$de = ECL_Repo::event( $did );
								if ( ! $de ) {
									continue;
								}
								$du = ECL_Frontend::url( array( 'ecl_event' => $did ) );
								?>
								<li><span><?php echo esc_html( $de->title ); ?></span><a href="<?php echo esc_url( $du ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Buka demo ↗', 'eventchecklist' ); ?></a></li>
							<?php endforeach; ?>
							<?php if ( ! $demo_ids ) : ?>
								<li><span><?php esc_html_e( 'Belum ada event demo.', 'eventchecklist' ); ?></span></li>
							<?php endif; ?>
						</ul>
						<p class="ecla-demo-actions">
							<button class="button button-primary" form="ecl-demo-form" name="do" value="create"<?php echo $demo_ids ? ' data-ecla-confirm="' . esc_attr__( 'Buat ulang event demo? Perubahan pada event demo akan hilang.', 'eventchecklist' ) . '"' : ''; ?>><?php echo $demo_ids ? esc_html__( 'Buat ulang data demo', 'eventchecklist' ) : esc_html__( 'Buat event demo', 'eventchecklist' ); ?></button>
							<?php if ( $demo_ids ) : ?>
								<button class="button" form="ecl-demo-form" name="do" value="remove" data-ecla-confirm="<?php esc_attr_e( 'Hapus kedua event demo beserta datanya?', 'eventchecklist' ); ?>"><?php esc_html_e( 'Hapus event demo', 'eventchecklist' ); ?></button>
							<?php endif; ?>
						</p>
					</section>

					<section class="ecla-card" id="ecla-halaman">
						<header class="ecla-card__h"><h2><?php esc_html_e( 'Halaman aplikasi', 'eventchecklist' ); ?></h2><p><?php esc_html_e( 'Dibuat otomatis saat aktivasi dan ditandai noindex untuk mesin pencari.', 'eventchecklist' ); ?></p></header>
						<ul class="ecla-pages">
							<?php
							foreach ( array( 'app' => __( 'Dashboard', 'eventchecklist' ), 'login' => __( 'Masuk', 'eventchecklist' ), 'register' => __( 'Daftar', 'eventchecklist' ) ) as $k => $l ) :
								$u = ECL_Auth::page_url( $k );
								?>
								<li><span><?php echo esc_html( $l ); ?></span><a href="<?php echo esc_url( $u ); ?>" target="_blank" rel="noopener"><?php echo esc_html( preg_replace( '#^https?://#', '', $u ) ); ?></a></li>
							<?php endforeach; ?>
							<?php $pu = ECL_Privacy::policy_url(); ?>
							<li><span><?php esc_html_e( 'Kebijakan Privasi', 'eventchecklist' ); ?></span><a href="<?php echo esc_url( $pu ); ?>" target="_blank" rel="noopener"><?php echo esc_html( preg_replace( '#^https?://#', '', $pu ) ); ?></a></li>
						</ul>
					</section>

					<div class="ecla-savebar">
						<span><?php esc_html_e( 'Perubahan berlaku segera setelah disimpan.', 'eventchecklist' ); ?></span>
						<?php submit_button( __( 'Simpan Pengaturan', 'eventchecklist' ), 'primary ecla-save', 'submit', false ); ?>
					</div>
				</form>
				<form id="ecl-demo-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" hidden>
					<input type="hidden" name="action" value="ecl_demo">
					<?php wp_nonce_field( 'ecl_demo' ); ?>
				</form>
			</div>
		</div>
		<?php
	}

	/* ---------------------------------------------------------------- Users */

	/**
	 * Global roles.
	 *
	 * @return array slug => [label, description, color]
	 */
	private static function roles() {
		return array(
			'administrator'   => array( __( 'Administrator', 'eventchecklist' ), __( 'Semua event, pengaturan plugin, login Google, peran pengguna, dan Log PDP.', 'eventchecklist' ), '#011e5a' ),
			'ecl_event_admin' => array( __( 'Admin Event', 'eventchecklist' ), __( 'Membuat event baru dan mengelola event yang ia buat atau tempat ia ditunjuk.', 'eventchecklist' ), '#6029fc' ),
			'ecl_event_team'  => array( __( 'Team Event', 'eventchecklist' ), __( 'Dapat ditunjuk sebagai Ketua Event, Ketua Divisi, atau Team, dan mengerjakan tugas divisinya.', 'eventchecklist' ), '#0e9f6e' ),
			'ecl_user'        => array( __( 'User Biasa', 'eventchecklist' ), __( 'Melihat event sebagai Viewer, atau portal Vendor (hanya item vendornya).', 'eventchecklist' ), '#64748b' ),
		);
	}

	/**
	 * Users & roles page.
	 */
	public static function users_page() {
		global $wpdb;
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$roles  = self::roles();
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$filter = isset( $_GET['role'] ) ? sanitize_key( $_GET['role'] ) : '';
		$paged  = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 );
		$notice = isset( $_GET['updated'] ) ? sanitize_key( $_GET['updated'] ) : '';
		// phpcs:enable
		$noevent = 'noevent' === $filter;
		$filter  = isset( $roles[ $filter ] ) ? $filter : '';
		$per     = 20;
		$member_ids = array_map( 'intval', $wpdb->get_col( 'SELECT DISTINCT user_id FROM ' . ECL_Install::table( 'members' ) . ' WHERE user_id > 0' ) ); // phpcs:ignore WordPress.DB
		$qargs   = array(
			'number'         => $per,
			'paged'          => $paged,
			'search'         => $search ? '*' . $search . '*' : '',
			'search_columns' => array( 'user_login', 'user_email', 'display_name' ),
			'role__in'       => $filter ? array( $filter ) : array(),
			'orderby'        => 'registered',
			'order'          => 'DESC',
			'count_total'    => true,
		);
		if ( $noevent ) {
			$qargs['exclude']      = $member_ids;
			$qargs['role__not_in'] = array( 'administrator' );
		}
		$q = new WP_User_Query( $qargs );
		$users  = $q->get_results();
		$total  = (int) $q->get_total();
		$pages  = max( 1, (int) ceil( $total / $per ) );
		$counts = count_users();
		$ids    = wp_list_pluck( $users, 'ID' );
		$mships = array();
		if ( $ids ) {
			$in   = implode( ',', array_map( 'intval', $ids ) );
			$rows = $wpdb->get_results( 'SELECT m.id, m.user_id, m.event_id, m.role, m.division_id, e.title FROM ' . ECL_Install::table( 'members' ) . ' m JOIN ' . ECL_Install::table( 'events' ) . " e ON e.id = m.event_id WHERE m.user_id IN ($in) ORDER BY e.start_date DESC" ); // phpcs:ignore WordPress.DB
			foreach ( $rows as $r ) {
				$mships[ (int) $r->user_id ][] = $r;
			}
		}
		$all_events = $wpdb->get_results( 'SELECT id, title FROM ' . ECL_Install::table( 'events' ) . " WHERE status NOT IN ('cancelled') ORDER BY start_date IS NULL, start_date DESC, id DESC" ); // phpcs:ignore WordPress.DB
		$divs       = array();
		foreach ( $all_events as $e ) {
			foreach ( ECL_Repo::options( $e->id, 'division' ) as $did => $dname ) {
				$divs[ (int) $e->id ][] = array( (int) $did, $dname );
			}
		}
		$ev_roles    = ECL_Modules::event_roles();
		$noevent_n   = max( 0, (int) $counts['total_users'] - count( $member_ids ) - (int) ( $counts['avail_roles']['administrator'] ?? 0 ) );
		$base        = admin_url( 'admin.php?page=ecl-users' );
		?>
		<div class="wrap ecla">
			<?php self::header( __( 'Pengguna & Peran', 'eventchecklist' ), __( 'Peran global menentukan apa yang boleh dilakukan pengguna di seluruh situs. Peran di tiap event diatur oleh Admin Event di halaman Anggota.', 'eventchecklist' ) ); ?>

			<?php if ( 'role' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Peran pengguna diperbarui.', 'eventchecklist' ); ?></p></div>
			<?php elseif ( 'assigned' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Pengguna ditambahkan ke event. Email pemberitahuan dikirim bila notifikasi aktif.', 'eventchecklist' ); ?></p></div>
			<?php elseif ( 'reassigned' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Peran pengguna di event diperbarui.', 'eventchecklist' ); ?></p></div>
			<?php elseif ( 'unassigned' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Pengguna dikeluarkan dari event.', 'eventchecklist' ); ?></p></div>
			<?php elseif ( 'assign_error' === $notice ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Pilih event dan peran yang valid.', 'eventchecklist' ); ?></p></div>
			<?php endif; ?>
			<script type="application/json" id="ecla-divs"><?php echo wp_json_encode( (object) $divs ); ?></script>

			<div class="ecla-rolecards">
				<?php foreach ( $roles as $k => $r ) : ?>
					<a class="ecla-rolecard<?php echo $filter === $k ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'role', $k, $base ) ); ?>" style="--rc:<?php echo esc_attr( $r[2] ); ?>">
						<span class="ecla-rolecard__n"><?php echo (int) ( $counts['avail_roles'][ $k ] ?? 0 ); ?></span>
						<strong><?php echo esc_html( $r[0] ); ?></strong>
						<small><?php echo esc_html( $r[1] ); ?></small>
					</a>
				<?php endforeach; ?>
			</div>

			<div class="ecla-card ecla-card--flush">
				<div class="ecla-toolbar">
					<div class="ecla-filters">
						<a class="<?php echo '' === $filter ? 'is-active' : ''; ?>" href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'Semua', 'eventchecklist' ); ?> <span><?php echo (int) $counts['total_users']; ?></span></a>
						<?php foreach ( $roles as $k => $r ) : ?>
							<a class="<?php echo $filter === $k ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'role', $k, $base ) ); ?>"><?php echo esc_html( $r[0] ); ?> <span><?php echo (int) ( $counts['avail_roles'][ $k ] ?? 0 ); ?></span></a>
						<?php endforeach; ?>
						<a class="ecla-filters__warn<?php echo $noevent ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'role', 'noevent', $base ) ); ?>"><?php esc_html_e( 'Belum di event', 'eventchecklist' ); ?> <span><?php echo (int) $noevent_n; ?></span></a>
					</div>
					<form method="get" class="ecla-search" role="search">
						<input type="hidden" name="page" value="ecl-users">
						<?php if ( $filter || $noevent ) : ?><input type="hidden" name="role" value="<?php echo esc_attr( $noevent ? 'noevent' : $filter ); ?>"><?php endif; ?>
						<span class="dashicons dashicons-search" aria-hidden="true"></span>
						<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Cari nama atau email…', 'eventchecklist' ); ?>" aria-label="<?php esc_attr_e( 'Cari pengguna', 'eventchecklist' ); ?>">
					</form>
				</div>

				<table class="ecla-table">
					<thead><tr>
						<th><?php esc_html_e( 'Pengguna', 'eventchecklist' ); ?></th>
						<th><?php esc_html_e( 'Metode masuk', 'eventchecklist' ); ?></th>
						<th><?php esc_html_e( 'Event & peran di event', 'eventchecklist' ); ?></th>
						<th><?php esc_html_e( 'Terdaftar', 'eventchecklist' ); ?></th>
						<th><?php esc_html_e( 'Peran global', 'eventchecklist' ); ?></th>
					</tr></thead>
					<tbody>
					<?php if ( ! $users ) : ?>
						<tr><td colspan="5" class="ecla-empty"><?php esc_html_e( 'Tidak ada pengguna yang cocok.', 'eventchecklist' ); ?></td></tr>
					<?php endif; ?>
					<?php
					foreach ( $users as $u ) :
						$current = '';
						foreach ( array_keys( $roles ) as $r ) {
							if ( in_array( $r, $u->roles, true ) ) {
								$current = $r;
								break;
							}
						}
						$google = (bool) get_user_meta( $u->ID, 'ecl_google_id', true );
						$ini    = strtoupper( mb_substr( $u->display_name ? $u->display_name : $u->user_login, 0, 1 ) );
						$color  = $current ? $roles[ $current ][2] : '#94a3b8';
						?>
						<tr>
							<td>
								<div class="ecla-user">
									<span class="ecla-avatar" style="--rc:<?php echo esc_attr( $color ); ?>"><?php echo esc_html( $ini ); ?></span>
									<span><strong><?php echo esc_html( $u->display_name ); ?><?php echo get_current_user_id() === $u->ID ? ' <em>(' . esc_html__( 'Anda', 'eventchecklist' ) . ')</em>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></strong><small><?php echo esc_html( $u->user_email ); ?></small>
									<a class="ecla-mini" href="<?php echo esc_url( admin_url( 'admin.php?page=ecl-logs&user_id=' . (int) $u->ID ) ); ?>"><span class="dashicons dashicons-backup" aria-hidden="true"></span><?php esc_html_e( 'Riwayat', 'eventchecklist' ); ?></a></span>
								</div>
							</td>
							<td><?php echo $google ? '<span class="ecla-badge ecla-badge--g">Google</span>' : '<span class="ecla-badge">Email</span>'; // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
							<td class="ecla-evcell" data-label="<?php esc_attr_e( 'Event', 'eventchecklist' ); ?>">
								<?php
								$mine  = $mships[ $u->ID ] ?? array();
								$fresh = ! $mine && ! in_array( 'administrator', $u->roles, true ) && strtotime( $u->user_registered ) > time() - 14 * DAY_IN_SECONDS;
								if ( $fresh ) :
									?>
									<span class="ecla-pill is-warn"><?php esc_html_e( 'Baru · belum di event', 'eventchecklist' ); ?></span>
								<?php endif; ?>
								<?php if ( in_array( 'administrator', $u->roles, true ) ) : ?>
									<span class="ecla-muted"><?php esc_html_e( 'Semua event (Administrator)', 'eventchecklist' ); ?></span>
								<?php else : ?>
									<?php foreach ( $mine as $m ) : ?>
										<span class="ecla-chip">
											<span><?php echo esc_html( $m->title ); ?> · <b><?php echo esc_html( $ev_roles[ $m->role ] ?? $m->role ); ?></b></span>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-ecla-confirm="<?php echo esc_attr( sprintf( /* translators: 1 user 2 event */ __( 'Keluarkan %1$s dari %2$s?', 'eventchecklist' ), $u->display_name, $m->title ) ); ?>">
												<input type="hidden" name="action" value="ecl_admin_unassign"><input type="hidden" name="member_id" value="<?php echo (int) $m->id; ?>">
												<?php wp_nonce_field( 'ecl_admin_unassign_' . $m->id ); ?>
												<button type="submit" class="ecla-chip__x" aria-label="<?php echo esc_attr( sprintf( /* translators: %s event */ __( 'Keluarkan dari %s', 'eventchecklist' ), $m->title ) ); ?>">×</button>
											</form>
										</span>
									<?php endforeach; ?>
									<?php if ( $all_events ) : ?>
									<details class="ecla-assign"<?php echo $fresh ? ' open' : ''; ?>>
										<summary><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e( 'Tambah ke event', 'eventchecklist' ); ?></summary>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ecla-assign__f">
											<input type="hidden" name="action" value="ecl_admin_assign"><input type="hidden" name="user_id" value="<?php echo (int) $u->ID; ?>">
											<?php wp_nonce_field( 'ecl_admin_assign_' . $u->ID ); ?>
											<select name="event_id" required data-ecla-event aria-label="<?php esc_attr_e( 'Event', 'eventchecklist' ); ?>">
												<option value=""><?php esc_html_e( 'Pilih event…', 'eventchecklist' ); ?></option>
												<?php foreach ( $all_events as $e ) : ?><option value="<?php echo (int) $e->id; ?>"><?php echo esc_html( $e->title ); ?></option><?php endforeach; ?>
											</select>
											<select name="event_role" aria-label="<?php esc_attr_e( 'Peran di event', 'eventchecklist' ); ?>">
												<?php foreach ( $ev_roles as $rk => $rl ) : ?><option value="<?php echo esc_attr( $rk ); ?>" <?php selected( 'team', $rk ); ?>><?php echo esc_html( $rl ); ?></option><?php endforeach; ?>
											</select>
											<select name="division_id" data-ecla-div aria-label="<?php esc_attr_e( 'Divisi', 'eventchecklist' ); ?>" hidden><option value="0"><?php esc_html_e( 'Tanpa divisi', 'eventchecklist' ); ?></option></select>
											<button class="button button-primary button-small"><?php esc_html_e( 'Tambahkan', 'eventchecklist' ); ?></button>
										</form>
									</details>
									<?php endif; ?>
								<?php endif; ?>
							</td>
							<td data-label="<?php esc_attr_e( 'Terdaftar', 'eventchecklist' ); ?>"><?php echo esc_html( mysql2date( 'j M Y', $u->user_registered ) ); ?></td>
							<td>
								<?php if ( get_current_user_id() === $u->ID ) : ?>
									<span class="ecla-role" style="--rc:<?php echo esc_attr( $color ); ?>"><?php echo esc_html( $current ? $roles[ $current ][0] : implode( ', ', $u->roles ) ); ?></span>
								<?php else : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ecla-roleform">
										<input type="hidden" name="action" value="ecl_set_role">
										<input type="hidden" name="user_id" value="<?php echo (int) $u->ID; ?>">
										<?php wp_nonce_field( 'ecl_set_role_' . $u->ID ); ?>
										<select name="role" aria-label="<?php echo esc_attr( sprintf( /* translators: %s name */ __( 'Peran %s', 'eventchecklist' ), $u->display_name ) ); ?>" data-ecla-autosubmit>
											<?php foreach ( $roles as $k => $l ) : ?>
												<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $current, $k ); ?>><?php echo esc_html( $l[0] ); ?></option>
											<?php endforeach; ?>
											<?php if ( ! $current ) : ?>
												<option value="" selected><?php echo esc_html( implode( ', ', $u->roles ) ? implode( ', ', $u->roles ) : '—' ); ?></option>
											<?php endif; ?>
										</select>
										<button class="button button-small"><?php esc_html_e( 'Simpan', 'eventchecklist' ); ?></button>
									</form>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>

				<?php if ( $pages > 1 ) : ?>
					<div class="ecla-pager">
						<span>
							<?php
							/* translators: 1 from 2 to 3 total */
							printf( esc_html__( '%1$d–%2$d dari %3$d pengguna', 'eventchecklist' ), (int) ( ( $paged - 1 ) * $per + 1 ), (int) min( $total, $paged * $per ), (int) $total );
							?>
						</span>
						<?php
						echo wp_kses_post(
							paginate_links(
								array(
									'base'      => add_query_arg( 'paged', '%#%' ),
									'format'    => '',
									'current'   => $paged,
									'total'     => $pages,
									'prev_text' => '‹',
									'next_text' => '›',
								)
							)
						);
						?>
					</div>
				<?php endif; ?>
			</div>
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
		$back = wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=ecl-users' );
		wp_safe_redirect( add_query_arg( 'updated', 'role', remove_query_arg( 'updated', $back ) ) );
		exit;
	}

	/**
	 * Users registered in the last 30 days who are in no event yet (menu bubble).
	 *
	 * @return int
	 */
	private static function unassigned_count() {
		global $wpdb;
		$since = gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS );
		$ids   = get_users(
			array(
				'fields'       => 'ID',
				'role__not_in' => array( 'administrator' ),
				'date_query'   => array( array( 'after' => $since, 'column' => 'user_registered' ) ),
				'number'       => 200,
			)
		);
		if ( ! $ids ) {
			return 0;
		}
		$in  = implode( ',', array_map( 'intval', $ids ) );
		$has = (int) $wpdb->get_var( 'SELECT COUNT(DISTINCT user_id) FROM ' . ECL_Install::table( 'members' ) . " WHERE user_id IN ($in)" ); // phpcs:ignore WordPress.DB
		return max( 0, count( $ids ) - $has );
	}

	/**
	 * Back to the users screen with a notice.
	 *
	 * @param string $notice Notice key.
	 */
	private static function users_back( $notice ) {
		$back = wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=ecl-users' );
		wp_safe_redirect( add_query_arg( 'updated', $notice, remove_query_arg( 'updated', $back ) ) );
		exit;
	}

	/**
	 * Administrator adds a user to an event with a role (or changes it).
	 */
	public static function admin_assign() {
		$uid = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		check_admin_referer( 'ecl_admin_assign_' . $uid );
		if ( ! current_user_can( 'ecl_manage_all' ) ) {
			wp_die( esc_html__( 'Tidak diizinkan.', 'eventchecklist' ), 403 );
		}
		$event_id = isset( $_POST['event_id'] ) ? absint( $_POST['event_id'] ) : 0;
		$role     = isset( $_POST['event_role'] ) ? sanitize_key( $_POST['event_role'] ) : '';
		$division = isset( $_POST['division_id'] ) ? absint( $_POST['division_id'] ) : 0;
		$user     = get_userdata( $uid );
		$roles    = ECL_Modules::event_roles();
		if ( ! $user || ! ECL_Repo::event( $event_id ) || ! isset( $roles[ $role ] ) ) {
			self::users_back( 'assign_error' );
		}
		if ( $division && ! isset( ECL_Repo::options( $event_id, 'division' )[ $division ] ) ) {
			$division = 0;
		}
		$existing = ECL_Repo::member( $event_id, $uid );
		if ( $existing ) {
			ECL_Repo::save_member( array( 'role' => $role, 'division_id' => $division ), $existing->id );
			ECL_Join::ensure_global_role( $uid, $role );
			ECL_Access::flush();
			$notice = 'reassigned';
		} else {
			ECL_Join::add_member( $event_id, $uid, $role, $division );
			ECL_Notify::invited( $event_id, $user->user_email, $role, true );
			$notice = 'assigned';
		}
		/* translators: 1 user 2 role */
		ECL_Repo::log( $event_id, 0, sprintf( __( 'Administrator menetapkan %1$s sebagai %2$s', 'eventchecklist' ), $user->display_name, $roles[ $role ] ) );
		self::users_back( $notice );
	}

	/**
	 * Administrator removes a user from an event.
	 */
	public static function admin_unassign() {
		$mid = isset( $_POST['member_id'] ) ? absint( $_POST['member_id'] ) : 0;
		check_admin_referer( 'ecl_admin_unassign_' . $mid );
		if ( ! current_user_can( 'ecl_manage_all' ) ) {
			wp_die( esc_html__( 'Tidak diizinkan.', 'eventchecklist' ), 403 );
		}
		$m = ECL_Repo::member_by_id( $mid );
		if ( $m ) {
			$u = get_userdata( $m->user_id );
			ECL_Repo::delete_member( $m->id );
			ECL_Access::flush();
			/* translators: %s user */
			ECL_Repo::log( $m->event_id, 0, sprintf( __( 'Administrator mengeluarkan %s dari event', 'eventchecklist' ), $u ? $u->display_name : $m->email ) );
		}
		self::users_back( 'unassigned' );
	}

	/* ----------------------------------------------------------- Menu access */

	/**
	 * Menu access matrix page.
	 */
	public static function menus_page() {
		$roles     = ECL_Modules::event_roles();
		$positions = ECL_Modules::team_positions();
		$menus     = ECL_Access::menus();
		$mx     = ECL_Access::menu_matrix();
		$saved  = isset( $_GET['updated'] ) ? sanitize_key( $_GET['updated'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$groups = array(
			__( 'Halaman event', 'eventchecklist' ) => array( 'overview' ),
			__( 'Modul checklist', 'eventchecklist' ) => array_keys( ECL_Modules::all() ),
			__( 'Kontrol', 'eventchecklist' )       => array( 'report', 'members' ),
		);
		?>
		<div class="wrap ecla">
			<?php self::header( __( 'Akses Menu per Peran', 'eventchecklist' ), __( 'Tentukan menu dashboard event yang boleh dibuka tiap peran dan tiap jabatan Team (Desain, Marketing, Akunting, Sponsorship, Administrasi). Menu yang tidak dicentang disembunyikan dan diblokir, termasuk bila alamatnya dibuka langsung.', 'eventchecklist' ) ); ?>
			<?php if ( 'menus' === $saved ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Akses menu disimpan.', 'eventchecklist' ); ?></p></div>
			<?php elseif ( 'reset' === $saved ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Akses menu dikembalikan ke bawaan.', 'eventchecklist' ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="ecl_save_menus">
				<?php wp_nonce_field( 'ecl_save_menus' ); ?>
				<div class="ecla-card ecla-card--flush">
					<div class="ecla-matrix-wrap">
					<table class="ecla-table ecla-matrix">
						<thead><tr>
							<th scope="col"><?php esc_html_e( 'Menu', 'eventchecklist' ); ?></th>
							<th scope="col" class="c"><?php esc_html_e( 'Administrator', 'eventchecklist' ); ?></th>
							<?php foreach ( $roles as $rk => $rl ) : ?>
								<th scope="col" class="c<?php echo isset( $positions[ $rk ] ) ? ' ecla-matrix__pos' : ''; ?>"><?php if ( isset( $positions[ $rk ] ) ) : ?><small><?php esc_html_e( 'Team', 'eventchecklist' ); ?></small><?php echo esc_html( $positions[ $rk ] ); ?><?php else : ?><?php echo esc_html( $rl ); ?><?php endif; ?></th>
							<?php endforeach; ?>
						</tr></thead>
						<tbody>
						<?php foreach ( $groups as $gl => $keys ) : ?>
							<tr class="ecla-matrix__g"><th colspan="<?php echo (int) count( $roles ) + 2; ?>"><?php echo esc_html( $gl ); ?></th></tr>
							<?php foreach ( $keys as $mk ) : ?>
								<tr>
									<th scope="row"><?php echo esc_html( $menus[ $mk ] ); ?></th>
									<td class="c"><span class="dashicons dashicons-yes-alt ecla-on" title="<?php esc_attr_e( 'Administrator selalu bisa membuka semua menu', 'eventchecklist' ); ?>"></span></td>
									<?php foreach ( $roles as $rk => $rl ) : ?>
										<td class="c">
											<?php if ( ECL_Access::menu_locked( $rk, $mk ) ) : ?>
												<span class="ecla-muted" title="<?php esc_attr_e( 'Vendor hanya bisa melihat Timeline, Desain, Files, dan data vendornya sendiri', 'eventchecklist' ); ?>">—</span>
											<?php else : ?>
												<label class="ecla-check"><input type="checkbox" name="menu[<?php echo esc_attr( $rk ); ?>][<?php echo esc_attr( $mk ); ?>]" value="1" <?php checked( ! empty( $mx[ $rk ][ $mk ] ) ); ?>><span class="screen-reader-text"><?php echo esc_html( $rl . ': ' . $menus[ $mk ] ); ?></span></label>
											<?php endif; ?>
										</td>
									<?php endforeach; ?>
								</tr>
							<?php endforeach; ?>
						<?php endforeach; ?>
						</tbody>
					</table>
					</div>
				</div>
				<p class="ecla-note"><?php esc_html_e( 'Catatan: hak mengubah data tetap mengikuti peran (mis. Viewer hanya melihat). Ketua Event dan Admin tetap bisa membuka Pengaturan Event. Bila Ringkasan ditutup, anggota langsung diarahkan ke menu pertama yang dibuka.', 'eventchecklist' ); ?></p>
				<div class="ecla-savebar">
					<button class="button button-primary button-hero" name="do" value="save"><?php esc_html_e( 'Simpan akses menu', 'eventchecklist' ); ?></button>
					<button class="button" name="do" value="reset" data-ecla-confirm="<?php esc_attr_e( 'Kembalikan semua akses menu ke bawaan?', 'eventchecklist' ); ?>"><?php esc_html_e( 'Kembalikan bawaan', 'eventchecklist' ); ?></button>
				</div>
			</form>
		</div>
		<?php
	}

	/**
	 * Save menu matrix.
	 */
	public static function save_menus() {
		check_admin_referer( 'ecl_save_menus' );
		if ( ! current_user_can( 'ecl_manage_all' ) ) {
			wp_die( esc_html__( 'Tidak diizinkan.', 'eventchecklist' ), 403 );
		}
		$back = admin_url( 'admin.php?page=ecl-menus' );
		if ( isset( $_POST['do'] ) && 'reset' === $_POST['do'] ) {
			delete_option( 'ecl_menu_access' );
			wp_safe_redirect( add_query_arg( 'updated', 'reset', $back ) );
			exit;
		}
		$in  = isset( $_POST['menu'] ) && is_array( $_POST['menu'] ) ? wp_unslash( $_POST['menu'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- keys checked below.
		$out = array();
		foreach ( array_keys( ECL_Modules::event_roles() ) as $rk ) {
			foreach ( array_keys( ECL_Access::menus() ) as $mk ) {
				$out[ $rk ][ $mk ] = ( ! ECL_Access::menu_locked( $rk, $mk ) && ! empty( $in[ $rk ][ $mk ] ) ) ? 1 : 0;
			}
		}
		update_option( 'ecl_menu_access', $out, false );
		ECL_Access::flush();
		wp_safe_redirect( add_query_arg( 'updated', 'menus', $back ) );
		exit;
	}

	/* ------------------------------------------------------------- Logs */

	/**
	 * Log filters from the request.
	 *
	 * @return array
	 */
	private static function log_filter() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$f = array(
			'type'     => isset( $_GET['type'] ) ? sanitize_key( $_GET['type'] ) : '',
			'user_id'  => isset( $_GET['user_id'] ) ? absint( $_GET['user_id'] ) : 0,
			'event_id' => isset( $_GET['event_id'] ) ? absint( $_GET['event_id'] ) : 0,
			'from'     => isset( $_GET['from'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', sanitize_text_field( wp_unslash( $_GET['from'] ) ) ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '',
			'to'       => isset( $_GET['to'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', sanitize_text_field( wp_unslash( $_GET['to'] ) ) ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '',
			'q'        => isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '',
		);
		// phpcs:enable
		if ( ! isset( ECL_Log::types()[ $f['type'] ] ) ) {
			$f['type'] = '';
		}
		return $f;
	}

	/**
	 * Access & activity log page.
	 */
	public static function logs_page() {
		global $wpdb;
		$f      = self::log_filter();
		$types  = ECL_Log::types();
		$paged  = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification
		$per    = 50;
		$total  = ECL_Log::count( $f );
		$rows   = ECL_Log::rows( $f, $per, ( $paged - 1 ) * $per );
		$pages  = max( 1, (int) ceil( $total / $per ) );
		$events = $wpdb->get_results( 'SELECT id, title FROM ' . ECL_Install::table( 'events' ) . ' ORDER BY id DESC' ); // phpcs:ignore WordPress.DB
		$etitle = wp_list_pluck( $events, 'title', 'id' );
		$fuser  = $f['user_id'] ? get_userdata( $f['user_id'] ) : null;
		$since  = gmdate( 'Y-m-d H:i:s', strtotime( current_time( 'mysql' ) ) - DAY_IN_SECONDS );
		$stats  = $wpdb->get_results( $wpdb->prepare( 'SELECT type, COUNT(*) n FROM ' . ECL_Install::table( 'access_log' ) . ' WHERE created_at >= %s GROUP BY type', $since ), OBJECT_K ); // phpcs:ignore WordPress.DB
		$active = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT user_id) FROM ' . ECL_Install::table( 'access_log' ) . ' WHERE created_at >= %s AND user_id > 0', $since ) ); // phpcs:ignore WordPress.DB
		$base   = admin_url( 'admin.php?page=ecl-logs' );
		$csv    = wp_nonce_url( add_query_arg( array_filter( $f ) + array( 'action' => 'ecl_logs_csv' ), admin_url( 'admin-post.php' ) ), 'ecl_logs_csv' );
		?>
		<div class="wrap ecla">
			<?php self::header( __( 'Riwayat Akses & Aktivitas', 'eventchecklist' ), __( 'Siapa masuk, kapan, membuka apa, dan melakukan apa. Termasuk percobaan masuk yang gagal dan akses yang ditolak.', 'eventchecklist' ) ); ?>

			<div class="ecla-stats">
				<div><b><?php echo (int) $active; ?></b><span><?php esc_html_e( 'pengguna aktif 24 jam', 'eventchecklist' ); ?></span></div>
				<div><b><?php echo (int) ( $stats['login']->n ?? 0 ); ?></b><span><?php esc_html_e( 'masuk 24 jam', 'eventchecklist' ); ?></span></div>
				<div class="<?php echo ! empty( $stats['login_failed']->n ) ? 'is-bad' : ''; ?>"><b><?php echo (int) ( $stats['login_failed']->n ?? 0 ); ?></b><span><?php esc_html_e( 'gagal masuk 24 jam', 'eventchecklist' ); ?></span></div>
				<div class="<?php echo ! empty( $stats['denied']->n ) ? 'is-warn' : ''; ?>"><b><?php echo (int) ( $stats['denied']->n ?? 0 ); ?></b><span><?php esc_html_e( 'akses ditolak 24 jam', 'eventchecklist' ); ?></span></div>
				<div><b><?php echo (int) ( ( $stats['action']->n ?? 0 ) + ( $stats['api']->n ?? 0 ) ); ?></b><span><?php esc_html_e( 'aksi 24 jam', 'eventchecklist' ); ?></span></div>
			</div>

			<div class="ecla-card ecla-card--flush">
				<form method="get" class="ecla-logfilter">
					<input type="hidden" name="page" value="ecl-logs">
					<?php if ( $f['user_id'] ) : ?><input type="hidden" name="user_id" value="<?php echo (int) $f['user_id']; ?>"><?php endif; ?>
					<select name="type" aria-label="<?php esc_attr_e( 'Jenis', 'eventchecklist' ); ?>">
						<option value=""><?php esc_html_e( 'Semua jenis', 'eventchecklist' ); ?></option>
						<?php foreach ( $types as $k => $t ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $f['type'], $k ); ?>><?php echo esc_html( $t[0] ); ?></option><?php endforeach; ?>
					</select>
					<select name="event_id" aria-label="<?php esc_attr_e( 'Event', 'eventchecklist' ); ?>">
						<option value="0"><?php esc_html_e( 'Semua event', 'eventchecklist' ); ?></option>
						<?php foreach ( $events as $e ) : ?><option value="<?php echo (int) $e->id; ?>" <?php selected( $f['event_id'], (int) $e->id ); ?>><?php echo esc_html( $e->title ); ?></option><?php endforeach; ?>
					</select>
					<input type="date" name="from" value="<?php echo esc_attr( $f['from'] ); ?>" aria-label="<?php esc_attr_e( 'Dari tanggal', 'eventchecklist' ); ?>">
					<input type="date" name="to" value="<?php echo esc_attr( $f['to'] ); ?>" aria-label="<?php esc_attr_e( 'Sampai tanggal', 'eventchecklist' ); ?>">
					<input type="search" name="q" value="<?php echo esc_attr( $f['q'] ); ?>" placeholder="<?php esc_attr_e( 'Cari nama, email, halaman…', 'eventchecklist' ); ?>">
					<button class="button"><?php esc_html_e( 'Terapkan', 'eventchecklist' ); ?></button>
					<a class="button" href="<?php echo esc_url( $csv ); ?>"><span class="dashicons dashicons-download" aria-hidden="true"></span> CSV</a>
				</form>
				<?php if ( $fuser ) : ?>
					<p class="ecla-filterchip"><?php /* translators: %s user */ printf( esc_html__( 'Hanya riwayat %s', 'eventchecklist' ), '<strong>' . esc_html( $fuser->display_name . ' (' . $fuser->user_email . ')' ) . '</strong>' ); ?> <a href="<?php echo esc_url( remove_query_arg( array( 'user_id', 'paged' ) ) ); ?>"><?php esc_html_e( 'tampilkan semua', 'eventchecklist' ); ?></a></p>
				<?php endif; ?>
				<table class="ecla-table ecla-logs">
					<thead><tr>
						<th><?php esc_html_e( 'Waktu', 'eventchecklist' ); ?></th>
						<th><?php esc_html_e( 'Pengguna', 'eventchecklist' ); ?></th>
						<th><?php esc_html_e( 'Jenis', 'eventchecklist' ); ?></th>
						<th><?php esc_html_e( 'Event', 'eventchecklist' ); ?></th>
						<th><?php esc_html_e( 'Detail', 'eventchecklist' ); ?></th>
						<th><?php esc_html_e( 'IP · Perangkat', 'eventchecklist' ); ?></th>
					</tr></thead>
					<tbody>
					<?php if ( ! $rows ) : ?>
						<tr><td colspan="6" class="ecla-empty"><?php esc_html_e( 'Belum ada riwayat yang cocok.', 'eventchecklist' ); ?></td></tr>
					<?php endif; ?>
					<?php
					foreach ( $rows as $r ) :
						$t = $types[ $r->type ] ?? array( $r->type, '#64748b' );
						?>
						<tr>
							<td data-label="<?php esc_attr_e( 'Waktu', 'eventchecklist' ); ?>"><span class="ecla-nowrap"><?php echo esc_html( mysql2date( 'j M Y', $r->created_at ) ); ?></span> <small><?php echo esc_html( mysql2date( 'H:i:s', $r->created_at ) ); ?></small></td>
							<td>
								<?php if ( $r->user_id && $r->display_name ) : ?>
									<a href="<?php echo esc_url( add_query_arg( 'user_id', (int) $r->user_id, $base ) ); ?>"><strong><?php echo esc_html( $r->display_name ); ?></strong></a><small class="ecla-block"><?php echo esc_html( $r->user_email ); ?></small>
								<?php elseif ( $r->user_id ) : ?>
									<em><?php esc_html_e( 'Pengguna dihapus', 'eventchecklist' ); ?></em>
								<?php else : ?>
									<em><?php esc_html_e( 'Tamu / tidak dikenal', 'eventchecklist' ); ?></em>
								<?php endif; ?>
							</td>
							<td><span class="ecla-badge" style="--bc:<?php echo esc_attr( $t[1] ); ?>"><?php echo esc_html( $t[0] ); ?></span></td>
							<td data-label="<?php esc_attr_e( 'Event', 'eventchecklist' ); ?>"><?php echo $r->event_id ? esc_html( $etitle[ $r->event_id ] ?? '#' . $r->event_id ) : '—'; ?></td>
							<td class="ecla-logdetail"><?php echo esc_html( $r->object ); ?><?php if ( $r->detail ) : ?><small class="ecla-block"><?php echo esc_html( $r->detail ); ?></small><?php endif; ?></td>
							<td data-label="<?php esc_attr_e( 'IP', 'eventchecklist' ); ?>"><code><?php echo esc_html( $r->ip ); ?></code><small class="ecla-block"><?php echo esc_html( $r->device ); ?></small></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<?php if ( $pages > 1 ) : ?>
					<div class="ecla-pager">
						<span><?php /* translators: 1 from 2 to 3 total */ printf( esc_html__( '%1$d–%2$d dari %3$d catatan', 'eventchecklist' ), (int) ( ( $paged - 1 ) * $per + 1 ), (int) min( $total, $paged * $per ), (int) $total ); ?></span>
						<?php echo wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $paged, 'total' => $pages, 'prev_text' => '‹', 'next_text' => '›' ) ) ); ?>
					</div>
				<?php endif; ?>
			</div>
			<p class="ecla-note">
				<?php
				/* translators: %d days */
				printf( esc_html__( 'Riwayat disimpan %d hari lalu dihapus otomatis. Alamat IP dan perangkat adalah data pribadi (UU 27/2022); gunakan riwayat ini hanya untuk keamanan dan audit. Ubah di Pengaturan → Privasi.', 'eventchecklist' ), (int) ecl_opt( 'log_retention_days', 180 ) );
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Export filtered log as CSV.
	 */
	public static function logs_csv() {
		check_admin_referer( 'ecl_logs_csv' );
		if ( ! current_user_can( 'ecl_manage_all' ) ) {
			wp_die( esc_html__( 'Tidak diizinkan.', 'eventchecklist' ), 403 );
		}
		$f     = self::log_filter();
		$types = ECL_Log::types();
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="riwayat-akses-' . gmdate( 'Ymd-His' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fputcsv( $out, array( 'waktu', 'pengguna', 'email', 'jenis', 'event_id', 'objek', 'detail', 'ip', 'perangkat' ) );
		$offset = 0;
		do {
			$rows = ECL_Log::rows( $f, 1000, $offset );
			foreach ( $rows as $r ) {
				fputcsv( $out, array_map( array( __CLASS__, 'csv_cell' ), array( $r->created_at, (string) $r->display_name, (string) $r->user_email, $types[ $r->type ][0] ?? $r->type, $r->event_id, $r->object, $r->detail, $r->ip, $r->device ) ) );
			}
			$offset += 1000;
		} while ( count( $rows ) === 1000 );
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	/**
	 * Neutralise spreadsheet formulas in CSV cells.
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	public static function csv_cell( $v ) {
		$v = (string) $v;
		return ( '' !== $v && in_array( $v[0], array( '=', '+', '-', '@' ), true ) ) ? "'" . $v : $v;
	}

	/* -------------------------------------------------------------- Consents */

	/**
	 * Labels for consent contexts / purposes.
	 *
	 * @return array
	 */
	private static function labels() {
		return array(
			'register'         => array( __( 'Daftar via email', 'eventchecklist' ), '#6029fc' ),
			'oauth_google'     => array( __( 'Daftar via Google', 'eventchecklist' ), '#1a73e8' ),
			'oauth_facebook'   => array( __( 'Facebook (lama)', 'eventchecklist' ), '#64748b' ),
			'invite_link'      => array( __( 'Link undangan', 'eventchecklist' ), '#0e9f6e' ),
			'join_request'     => array( __( 'Permintaan bergabung', 'eventchecklist' ), '#d97706' ),
			'account_contract' => array( __( 'Perjanjian akun', 'eventchecklist' ), '' ),
			'event_membership' => array( __( 'Keanggotaan event', 'eventchecklist' ), '' ),
			'age_confirmation' => array( __( 'Konfirmasi usia (lama)', 'eventchecklist' ), '' ),
		);
	}

	/**
	 * Build WHERE from filters.
	 *
	 * @return array [sql, args, ctx, q]
	 */
	private static function consent_filter() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$ctx = isset( $_GET['ctx'] ) ? sanitize_key( $_GET['ctx'] ) : '';
		$q   = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		// phpcs:enable
		$sql  = ' WHERE 1=1';
		$args = array();
		if ( $ctx ) {
			$sql   .= ' AND context = %s';
			$args[] = $ctx;
		}
		if ( $q ) {
			global $wpdb;
			$sql   .= ' AND email LIKE %s';
			$args[] = '%' . $wpdb->esc_like( strtolower( $q ) ) . '%';
		}
		return array( $sql, $args, $ctx, $q );
	}

	/**
	 * Consent log page.
	 */
	public static function consents_page() {
		global $wpdb;
		$t                         = ECL_Install::table( 'consents' );
		list( $w, $args, $ctx, $q ) = self::consent_filter();
		$per                       = 30;
		$paged                     = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification
		$prep                      = static function ( $sql, $a ) use ( $wpdb ) {
			return $a ? $wpdb->prepare( $sql, $a ) : $sql; // phpcs:ignore WordPress.DB
		};
		$total  = (int) $wpdb->get_var( $prep( "SELECT COUNT(*) FROM $t $w", $args ) ); // phpcs:ignore WordPress.DB
		$rows   = $wpdb->get_results( $prep( "SELECT * FROM $t $w ORDER BY id DESC LIMIT " . (int) $per . ' OFFSET ' . (int) ( ( $paged - 1 ) * $per ), $args ) ); // phpcs:ignore WordPress.DB
		$all    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t" ); // phpcs:ignore WordPress.DB
		$month  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE created_at >= %s", gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 30 * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB
		$users  = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT email) FROM $t" ); // phpcs:ignore WordPress.DB
		$ctxs   = $wpdb->get_results( "SELECT context, COUNT(*) n FROM $t GROUP BY context ORDER BY n DESC" ); // phpcs:ignore WordPress.DB
		$labels = self::labels();
		$pages  = max( 1, (int) ceil( $total / $per ) );
		$base   = admin_url( 'admin.php?page=ecl-consents' );
		$csv    = wp_nonce_url( add_query_arg( array( 'action' => 'ecl_consents_csv', 'ctx' => $ctx, 'q' => $q ), admin_url( 'admin-post.php' ) ), 'ecl_consents_csv' );
		$lbl    = static function ( $k ) use ( $labels ) {
			return isset( $labels[ $k ] ) ? $labels[ $k ][0] : $k;
		};
		?>
		<div class="wrap ecla">
			<?php self::header( __( 'Log Persetujuan & Pemberitahuan', 'eventchecklist' ), __( 'Bukti bahwa setiap pengguna menerima pemberitahuan pemrosesan data pribadi: waktu, konteks, tujuan, dan versi teks (UU 27/2022 Pasal 24). Alamat IP disimpan dalam bentuk hash.', 'eventchecklist' ) ); ?>

			<div class="ecla-stats">
				<div class="ecla-stat ecla-stat--big"><div><small><?php esc_html_e( 'Total catatan', 'eventchecklist' ); ?></small><strong><?php echo esc_html( number_format_i18n( $all ) ); ?></strong></div></div>
				<div class="ecla-stat ecla-stat--big"><div><small><?php esc_html_e( '30 hari terakhir', 'eventchecklist' ); ?></small><strong><?php echo esc_html( number_format_i18n( $month ) ); ?></strong></div></div>
				<div class="ecla-stat ecla-stat--big"><div><small><?php esc_html_e( 'Subjek data (email unik)', 'eventchecklist' ); ?></small><strong><?php echo esc_html( number_format_i18n( $users ) ); ?></strong></div></div>
				<div class="ecla-stat ecla-stat--big"><div><small><?php esc_html_e( 'Versi teks aktif', 'eventchecklist' ); ?></small><strong><?php echo esc_html( ecl_notice_version() ); ?></strong></div></div>
			</div>

			<div class="ecla-card ecla-card--flush">
				<div class="ecla-toolbar">
					<div class="ecla-filters">
						<a class="<?php echo '' === $ctx ? 'is-active' : ''; ?>" href="<?php echo esc_url( $q ? add_query_arg( 'q', $q, $base ) : $base ); ?>"><?php esc_html_e( 'Semua', 'eventchecklist' ); ?> <span><?php echo (int) $all; ?></span></a>
						<?php foreach ( $ctxs as $c ) : ?>
							<a class="<?php echo $ctx === $c->context ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'ctx' => $c->context, 'q' => $q ), $base ) ); ?>"><?php echo esc_html( $lbl( $c->context ) ); ?> <span><?php echo (int) $c->n; ?></span></a>
						<?php endforeach; ?>
					</div>
					<div class="ecla-toolbar__r">
						<form method="get" class="ecla-search" role="search">
							<input type="hidden" name="page" value="ecl-consents">
							<?php if ( $ctx ) : ?><input type="hidden" name="ctx" value="<?php echo esc_attr( $ctx ); ?>"><?php endif; ?>
							<span class="dashicons dashicons-search" aria-hidden="true"></span>
							<input type="search" name="q" value="<?php echo esc_attr( $q ); ?>" placeholder="<?php esc_attr_e( 'Cari email…', 'eventchecklist' ); ?>" aria-label="<?php esc_attr_e( 'Cari email', 'eventchecklist' ); ?>">
						</form>
						<a class="button" href="<?php echo esc_url( $csv ); ?>"><span class="dashicons dashicons-download"></span> CSV</a>
					</div>
				</div>
				<table class="ecla-table">
					<thead><tr>
						<th><?php esc_html_e( 'Waktu', 'eventchecklist' ); ?></th>
						<th><?php esc_html_e( 'Subjek data', 'eventchecklist' ); ?></th>
						<th><?php esc_html_e( 'Konteks', 'eventchecklist' ); ?></th>
						<th><?php esc_html_e( 'Tujuan', 'eventchecklist' ); ?></th>
						<th><?php esc_html_e( 'Status', 'eventchecklist' ); ?></th>
						<th><?php esc_html_e( 'Versi teks', 'eventchecklist' ); ?></th>
					</tr></thead>
					<tbody>
					<?php if ( ! $rows ) : ?>
						<tr><td colspan="6" class="ecla-empty"><?php esc_html_e( 'Belum ada catatan yang cocok.', 'eventchecklist' ); ?></td></tr>
					<?php endif; ?>
					<?php
					foreach ( $rows as $r ) :
						$c     = $labels[ $r->context ][1] ?? '#64748b';
						$u     = $r->user_id ? get_userdata( $r->user_id ) : null;
						$anon  = 0 === strpos( $r->email, 'anon-' );
						?>
						<tr>
							<td><span class="ecla-time"><?php echo esc_html( mysql2date( 'j M Y', $r->created_at ) ); ?><small><?php echo esc_html( mysql2date( 'H:i', $r->created_at ) ); ?></small></span></td>
							<td>
								<?php if ( $anon ) : ?>
									<span class="ecla-muted"><?php esc_html_e( 'Dianonimkan', 'eventchecklist' ); ?></span>
								<?php else : ?>
									<strong class="ecla-strong"><?php echo esc_html( $u ? $u->display_name : '—' ); ?></strong><small class="ecla-sub"><?php echo esc_html( $r->email ); ?></small>
								<?php endif; ?>
							</td>
							<td><span class="ecla-badge" style="--bc:<?php echo esc_attr( $c ); ?>"><?php echo esc_html( $lbl( $r->context ) ); ?></span></td>
							<td><?php echo esc_html( $lbl( $r->purpose ) ); ?></td>
							<td><?php echo $r->granted ? '<span class="ecla-ok">' . esc_html__( 'Diberikan', 'eventchecklist' ) . '</span>' : '<span class="ecla-no">' . esc_html__( 'Ditarik', 'eventchecklist' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
							<td><code><?php echo esc_html( $r->notice_version ); ?></code></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<?php if ( $pages > 1 ) : ?>
					<div class="ecla-pager">
						<span>
							<?php
							/* translators: 1 from 2 to 3 total */
							printf( esc_html__( '%1$d–%2$d dari %3$d catatan', 'eventchecklist' ), (int) ( ( $paged - 1 ) * $per + 1 ), (int) min( $total, $paged * $per ), (int) $total );
							?>
						</span>
						<?php
						echo wp_kses_post(
							paginate_links(
								array(
									'base'      => add_query_arg( 'paged', '%#%' ),
									'format'    => '',
									'current'   => $paged,
									'total'     => $pages,
									'prev_text' => '‹',
									'next_text' => '›',
								)
							)
						);
						?>
					</div>
				<?php endif; ?>
			</div>

			<div class="ecla-grid2">
				<div class="ecla-card">
					<header class="ecla-card__h"><h2><?php esc_html_e( 'Permintaan hak subjek data', 'eventchecklist' ); ?></h2><p><?php esc_html_e( 'Akses, salinan, dan penghapusan wajib diproses paling lama 3 × 24 jam (Pasal 30–33).', 'eventchecklist' ); ?></p></header>
					<div class="ecla-links">
						<a class="button" href="<?php echo esc_url( admin_url( 'export-personal-data.php' ) ); ?>"><span class="dashicons dashicons-media-archive"></span> <?php esc_html_e( 'Ekspor Data Pribadi', 'eventchecklist' ); ?></a>
						<a class="button" href="<?php echo esc_url( admin_url( 'erase-personal-data.php' ) ); ?>"><span class="dashicons dashicons-trash"></span> <?php esc_html_e( 'Hapus Data Pribadi', 'eventchecklist' ); ?></a>
						<a class="button" href="<?php echo esc_url( admin_url( 'options-privacy.php' ) ); ?>"><span class="dashicons dashicons-privacy"></span> <?php esc_html_e( 'Kebijakan Privasi', 'eventchecklist' ); ?></a>
					</div>
				</div>
				<div class="ecla-card">
					<header class="ecla-card__h"><h2><?php esc_html_e( 'Catatan', 'eventchecklist' ); ?></h2></header>
					<ul class="ecla-notes">
						<li><?php esc_html_e( 'Penghapusan akun menganonimkan email di log ini; catatan tetap disimpan sebagai bukti kepatuhan.', 'eventchecklist' ); ?></li>
						<li><?php esc_html_e( 'Ubah “Versi teks pemberitahuan” di Pengaturan setiap kali teks privasi berubah.', 'eventchecklist' ); ?></li>
						<li><?php esc_html_e( 'File CSV berisi data pribadi: simpan di tempat aman dan hapus setelah dipakai.', 'eventchecklist' ); ?></li>
					</ul>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * CSV export of the consent log (current filters).
	 */
	public static function consents_csv() {
		check_admin_referer( 'ecl_consents_csv' );
		if ( ! current_user_can( 'ecl_manage_all' ) ) {
			wp_die( esc_html__( 'Tidak diizinkan.', 'eventchecklist' ), 403 );
		}
		global $wpdb;
		$t                    = ECL_Install::table( 'consents' );
		list( $w, $args )     = self::consent_filter();
		$sql                  = "SELECT id, created_at, user_id, email, context, purpose, granted, notice_version FROM $t $w ORDER BY id DESC";
		$rows                 = $wpdb->get_results( $args ? $wpdb->prepare( $sql, $args ) : $sql, ARRAY_A ); // phpcs:ignore WordPress.DB
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=log-pdp-' . gmdate( 'Ymd' ) . '.csv' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fputcsv( $out, array( 'id', 'waktu', 'user_id', 'email', 'konteks', 'tujuan', 'diberikan', 'versi_teks' ) );
		foreach ( $rows as $r ) {
			fputcsv( $out, $r );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
}
