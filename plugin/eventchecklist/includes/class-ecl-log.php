<?php
/**
 * Access & activity log: logins, failed logins, logouts, page views,
 * denied access, downloads, every form action and API change.
 *
 * Personal data note (UU 27/2022): IP address and device are personal data
 * (Penjelasan Pasal 4). Full IPs are kept for security audits (can be switched
 * to shortened IPs), the device is stored as a short label (browser · OS)
 * instead of the full user agent, and rows are deleted after the retention
 * period set in Pengaturan (default 180 days).
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Access log.
 */
class ECL_Log {

	/**
	 * Admin-post action being handled (logged at shutdown with its outcome).
	 *
	 * @var string
	 */
	private static $pending = '';

	/**
	 * Event of the pending action.
	 *
	 * @var int
	 */
	private static $pending_event = 0;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_login', array( __CLASS__, 'on_login' ), 5, 2 );
		add_action( 'wp_login_failed', array( __CLASS__, 'on_login_failed' ) );
		add_action( 'wp_logout', array( __CLASS__, 'on_logout' ) );
		add_action( 'admin_init', array( __CLASS__, 'watch_action' ), 1 );
		add_action( 'admin_post_nopriv_ecl_register', array( __CLASS__, 'watch_action' ), 1 );
		add_filter( 'rest_request_after_callbacks', array( __CLASS__, 'on_rest' ), 10, 3 );
		add_action( 'ecl_daily_reminders', array( __CLASS__, 'purge' ) );
	}

	/**
	 * Types: key => [label, color].
	 *
	 * @return array
	 */
	public static function types() {
		return array(
			'login'        => array( __( 'Masuk', 'eventchecklist' ), '#0e9f6e' ),
			'login_failed' => array( __( 'Gagal masuk', 'eventchecklist' ), '#dc2626' ),
			'logout'       => array( __( 'Keluar', 'eventchecklist' ), '#64748b' ),
			'register'     => array( __( 'Daftar', 'eventchecklist' ), '#6029fc' ),
			'view'         => array( __( 'Membuka', 'eventchecklist' ), '#0ea5e9' ),
			'denied'       => array( __( 'Akses ditolak', 'eventchecklist' ), '#d97706' ),
			'download'     => array( __( 'Unduh / buka file', 'eventchecklist' ), '#7c3aed' ),
			'action'       => array( __( 'Aksi', 'eventchecklist' ), '#011e5a' ),
			'api'          => array( __( 'Ubah cepat', 'eventchecklist' ), '#0891b2' ),
		);
	}

	/**
	 * Client IP, shortened unless full IPs are enabled.
	 *
	 * @return string
	 */
	public static function ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		if ( ! $ip || ecl_opt( 'log_full_ip', 1 ) ) {
			return substr( $ip, 0, 45 );
		}
		if ( false !== strpos( $ip, ':' ) ) {
			$parts = explode( ':', $ip );
			return implode( ':', array_slice( $parts, 0, 3 ) ) . '::';
		}
		return preg_replace( '/\.\d+$/', '.0', $ip );
	}

	/**
	 * Short device label from the user agent (no full UA stored).
	 *
	 * @return string
	 */
	public static function device() {
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		if ( ! $ua ) {
			return '';
		}
		$browser = 'Lainnya';
		foreach ( array( 'Edg/' => 'Edge', 'OPR/' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'Firefox/' => 'Firefox', 'CriOS' => 'Chrome', 'Chrome/' => 'Chrome', 'Safari/' => 'Safari' ) as $k => $v ) {
			if ( false !== strpos( $ua, $k ) ) {
				$browser = $v;
				break;
			}
		}
		$os = '';
		foreach ( array( 'iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows', 'Mac OS X' => 'macOS', 'Linux' => 'Linux' ) as $k => $v ) {
			if ( false !== strpos( $ua, $k ) ) {
				$os = $v;
				break;
			}
		}
		return $os ? $browser . ' · ' . $os : $browser;
	}

	/**
	 * Write a row.
	 *
	 * @param string $type     Type key.
	 * @param int    $event_id Event.
	 * @param string $object   What (page, file, action).
	 * @param string $detail   Extra detail / outcome.
	 * @param int    $user_id  User (default current).
	 */
	public static function record( $type, $event_id = 0, $object = '', $detail = '', $user_id = null ) {
		global $wpdb;
		$wpdb->insert( // phpcs:ignore WordPress.DB
			ECL_Install::table( 'access_log' ),
			array(
				'user_id'    => null === $user_id ? get_current_user_id() : (int) $user_id,
				'event_id'   => (int) $event_id,
				'type'       => substr( $type, 0, 20 ),
				'object'     => mb_substr( (string) $object, 0, 255 ),
				'detail'     => mb_substr( (string) $detail, 0, 255 ),
				'ip'         => self::ip(),
				'device'     => mb_substr( self::device(), 0, 60 ),
				'created_at' => current_time( 'mysql' ),
			)
		);
	}

	/* ------------------------------------------------------------ Login */

	/**
	 * Successful login.
	 *
	 * @param string  $login Login.
	 * @param WP_User $user  User.
	 */
	public static function on_login( $login, $user ) {
		$google = ! empty( $_GET['ecl_oauth_cb'] ); // phpcs:ignore WordPress.Security.NonceVerification
		self::record( 'login', 0, $google ? __( 'Google', 'eventchecklist' ) : __( 'Email & kata sandi', 'eventchecklist' ), '', $user->ID );
	}

	/**
	 * Failed login (the typed username is kept only when it matches no account).
	 *
	 * @param string $username Username or email typed.
	 */
	public static function on_login_failed( $username ) {
		$u = is_email( $username ) ? get_user_by( 'email', $username ) : get_user_by( 'login', $username );
		self::record( 'login_failed', 0, $u ? '' : sanitize_text_field( mb_substr( (string) $username, 0, 100 ) ), __( 'kata sandi/akun salah', 'eventchecklist' ), $u ? $u->ID : 0 );
	}

	/**
	 * Logout.
	 *
	 * @param int $user_id User (WP 5.5+).
	 */
	public static function on_logout( $user_id = 0 ) {
		self::record( 'logout', 0, '', '', $user_id ? $user_id : get_current_user_id() );
	}

	/* ------------------------------------------------------------ Views */

	/**
	 * Log a dashboard page view (deduplicated: same page within 60 seconds).
	 *
	 * @param array $vars Route vars.
	 */
	public static function view( array $vars ) {
		global $wpdb;
		$uid = get_current_user_id();
		if ( ! $uid ) {
			return;
		}
		$event    = ! empty( $vars['event'] ) ? $vars['event'] : null;
		$event_id = $event ? (int) $event->id : absint( ECL_Frontend::q( 'ecl_event' ) );
		$tpl      = isset( $vars['template'] ) ? $vars['template'] : '';
		$object   = self::page_label( $vars );
		$type     = 'error' === $tpl ? 'denied' : 'view';
		$detail   = 'error' === $tpl && ! empty( $vars['message'] ) ? $vars['message'] : '';
		$last     = $wpdb->get_row( $wpdb->prepare( 'SELECT type, event_id, object, created_at FROM ' . ECL_Install::table( 'access_log' ) . ' WHERE user_id = %d ORDER BY id DESC LIMIT 1', $uid ) ); // phpcs:ignore WordPress.DB
		if ( $last && $last->type === $type && (int) $last->event_id === $event_id && $last->object === $object && ( strtotime( current_time( 'mysql' ) ) - strtotime( $last->created_at ) ) < 60 ) {
			return;
		}
		self::record( $type, $event_id, $object, $detail );
	}

	/**
	 * Human label for a route.
	 *
	 * @param array $vars Route vars.
	 * @return string
	 */
	private static function page_label( array $vars ) {
		$tpl = isset( $vars['template'] ) ? $vars['template'] : '';
		$mod = ! empty( $vars['module'] ) ? ECL_Modules::get( $vars['module'] ) : null;
		$map = array(
			'home'       => __( 'Dashboard', 'eventchecklist' ),
			'overview'   => __( 'Ringkasan event', 'eventchecklist' ),
			'report'     => __( 'Laporan', 'eventchecklist' ),
			'members'    => __( 'Anggota & Akses', 'eventchecklist' ),
			'profile'    => __( 'Profil', 'eventchecklist' ),
			'event-form' => __( 'Form event', 'eventchecklist' ),
		);
		if ( in_array( $tpl, array( 'item-view', 'item-form' ), true ) && ! empty( $vars['item'] ) ) {
			return ( $mod ? $mod['label'] : '' ) . ' · ' . $vars['item']->title . ' (#' . (int) $vars['item']->id . ')' . ( 'item-form' === $tpl ? ' — ' . __( 'edit', 'eventchecklist' ) : '' );
		}
		if ( 'item-form' === $tpl ) {
			return ( $mod ? $mod['label'] : '' ) . ' · ' . __( 'tambah baru', 'eventchecklist' );
		}
		if ( 'module' === $tpl && $mod ) {
			return $mod['label'];
		}
		if ( 'error' === $tpl ) {
			$req = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
			return mb_substr( (string) wp_parse_url( $req, PHP_URL_QUERY ), 0, 200 );
		}
		return isset( $map[ $tpl ] ) ? $map[ $tpl ] : $tpl;
	}

	/* ---------------------------------------------------------- Actions */

	/**
	 * Labels for form actions.
	 *
	 * @return array
	 */
	public static function action_labels() {
		return array(
			'ecl_save_event'      => __( 'Simpan event', 'eventchecklist' ),
			'ecl_delete_event'    => __( 'Hapus event', 'eventchecklist' ),
			'ecl_save_member'     => __( 'Simpan anggota event', 'eventchecklist' ),
			'ecl_delete_member'   => __( 'Hapus anggota event', 'eventchecklist' ),
			'ecl_save_item'       => __( 'Simpan data', 'eventchecklist' ),
			'ecl_delete_item'     => __( 'Hapus data', 'eventchecklist' ),
			'ecl_bulk_status'     => __( 'Ubah status massal', 'eventchecklist' ),
			'ecl_upload'          => __( 'Unggah file / link', 'eventchecklist' ),
			'ecl_delete_file'     => __( 'Hapus file / link', 'eventchecklist' ),
			'ecl_comment'         => __( 'Kirim komentar', 'eventchecklist' ),
			'ecl_export_csv'      => __( 'Ekspor CSV', 'eventchecklist' ),
			'ecl_check_updates'   => __( 'Cek pembaruan plugin', 'eventchecklist' ),
			'ecl_register'        => __( 'Daftar akun', 'eventchecklist' ),
			'ecl_lostpass'        => __( 'Lupa kata sandi', 'eventchecklist' ),
			'ecl_invite_create'   => __( 'Buat link undangan', 'eventchecklist' ),
			'ecl_invite_revoke'   => __( 'Cabut link undangan', 'eventchecklist' ),
			'ecl_join_request'    => __( 'Minta bergabung ke event', 'eventchecklist' ),
			'ecl_request_cancel'  => __( 'Batalkan permintaan bergabung', 'eventchecklist' ),
			'ecl_request_decide'  => __( 'Putuskan permintaan bergabung', 'eventchecklist' ),
			'ecl_profile'         => __( 'Ubah profil', 'eventchecklist' ),
			'ecl_privacy_request' => __( 'Permintaan data pribadi', 'eventchecklist' ),
			'ecl_set_role'        => __( 'Ubah peran global (admin)', 'eventchecklist' ),
			'ecl_admin_assign'    => __( 'Tambah ke event (admin)', 'eventchecklist' ),
			'ecl_admin_unassign'  => __( 'Keluarkan dari event (admin)', 'eventchecklist' ),
			'ecl_save_menus'      => __( 'Ubah akses menu per peran', 'eventchecklist' ),
			'ecl_consents_csv'    => __( 'Ekspor log PDP', 'eventchecklist' ),
			'ecl_logs_csv'        => __( 'Ekspor riwayat akses', 'eventchecklist' ),
		);
	}

	/**
	 * Remember an admin-post ecl_* action; it is written at shutdown with the
	 * message shown to the user (so the log says whether it worked).
	 */
	public static function watch_action() {
		if ( self::$pending || ! isset( $_SERVER['SCRIPT_NAME'] ) || 'admin-post.php' !== basename( sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification -- logging only; each handler verifies its own nonce.
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( $_REQUEST['action'] ) : '';
		if ( 0 !== strpos( $action, 'ecl_' ) || 'ecl_login' === $action ) {
			return;
		}
		$event = isset( $_REQUEST['event_id'] ) ? absint( $_REQUEST['event_id'] ) : 0;
		if ( ! $event && ! empty( $_REQUEST['item_id'] ) ) {
			$it    = ECL_Repo::item( absint( $_REQUEST['item_id'] ) );
			$event = $it ? (int) $it->event_id : 0;
		}
		if ( ! $event && ! empty( $_REQUEST['member_id'] ) ) {
			$m     = ECL_Repo::member_by_id( absint( $_REQUEST['member_id'] ) );
			$event = $m ? (int) $m->event_id : 0;
		}
		if ( ! $event && ! empty( $_REQUEST['file_id'] ) ) {
			$fl    = ECL_Repo::file( absint( $_REQUEST['file_id'] ) );
			$event = $fl ? (int) $fl->event_id : 0;
		}
		global $wpdb;
		foreach ( array( 'invite_id' => 'invites', 'request_id' => 'requests' ) as $k => $t ) {
			if ( ! $event && ! empty( $_REQUEST[ $k ] ) ) {
				$event = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT event_id FROM ' . ECL_Install::table( $t ) . ' WHERE id = %d', absint( $_REQUEST[ $k ] ) ) ); // phpcs:ignore WordPress.DB
			}
		}
		// phpcs:enable
		self::$pending       = $action;
		self::$pending_event = $event;
		register_shutdown_function( array( __CLASS__, 'flush_action' ) );
	}

	/**
	 * Write the pending action with its outcome.
	 */
	public static function flush_action() {
		if ( ! self::$pending ) {
			return;
		}
		$labels = self::action_labels();
		$label  = isset( $labels[ self::$pending ] ) ? $labels[ self::$pending ] : self::$pending;
		$out    = ECL_Auth::$last_flash;
		$detail = $out ? ( 'ok' === $out[1] ? '✓ ' : '✗ ' ) . $out[0] : '';
		$type   = 'ecl_register' === self::$pending ? 'register' : 'action';
		if ( 'ecl_register' === self::$pending && ! get_current_user_id() ) {
			return; // Failed registration: no account, nothing personal to keep.
		}
		self::record( $type, self::$pending_event, $label, $detail );
		self::$pending = '';
	}

	/**
	 * Quick changes from the dashboard (status drag, timeline drag).
	 *
	 * @param mixed           $response Response.
	 * @param array           $handler  Handler.
	 * @param WP_REST_Request $request  Request.
	 * @return mixed
	 */
	public static function on_rest( $response, $handler, $request ) {
		if ( 'POST' !== $request->get_method() || 0 !== strpos( $request->get_route(), '/ecl/v1/items/' ) || is_wp_error( $response ) ) {
			return $response;
		}
		$item = ECL_Repo::item( (int) $request['id'] );
		if ( ! $item ) {
			return $response;
		}
		$mod  = ECL_Modules::get( $item->module );
		$what = false !== strpos( $request->get_route(), '/dates' )
			? sprintf( /* translators: 1 start 2 deadline */ __( 'geser jadwal: %1$s → %2$s', 'eventchecklist' ), (string) $request['start_date'], (string) $request['deadline'] )
			: trim( ( null !== $request['status'] ? __( 'status', 'eventchecklist' ) . ' ' . $request['status'] : '' ) . ( null !== $request['progress'] ? ' ' . __( 'progres', 'eventchecklist' ) . ' ' . (int) $request['progress'] . '%' : '' ) );
		self::record( 'api', $item->event_id, ( $mod ? $mod['label'] : $item->module ) . ' · ' . $item->title . ' (#' . (int) $item->id . ')', $what );
		return $response;
	}

	/* --------------------------------------------------------- Queries */

	/**
	 * Build WHERE from filters.
	 *
	 * @param array $f type, user_id, event_id, from, to, q (name/email search).
	 * @return array [sql, args]
	 */
	public static function where( array $f ) {
		global $wpdb;
		$w    = array( '1=1' );
		$args = array();
		if ( ! empty( $f['type'] ) ) {
			$w[]    = 'l.type = %s';
			$args[] = $f['type'];
		}
		if ( ! empty( $f['user_id'] ) ) {
			$w[]    = 'l.user_id = %d';
			$args[] = (int) $f['user_id'];
		}
		if ( ! empty( $f['event_id'] ) ) {
			$w[]    = 'l.event_id = %d';
			$args[] = (int) $f['event_id'];
		}
		if ( ! empty( $f['from'] ) ) {
			$w[]    = 'l.created_at >= %s';
			$args[] = $f['from'] . ' 00:00:00';
		}
		if ( ! empty( $f['to'] ) ) {
			$w[]    = 'l.created_at <= %s';
			$args[] = $f['to'] . ' 23:59:59';
		}
		if ( ! empty( $f['q'] ) ) {
			$like   = '%' . $wpdb->esc_like( $f['q'] ) . '%';
			$w[]    = '(u.display_name LIKE %s OR u.user_email LIKE %s OR l.object LIKE %s OR l.detail LIKE %s)';
			$args[] = $like;
			$args[] = $like;
			$args[] = $like;
			$args[] = $like;
		}
		return array( implode( ' AND ', $w ), $args );
	}

	/**
	 * Rows.
	 *
	 * @param array $f      Filters.
	 * @param int   $limit  Limit.
	 * @param int   $offset Offset.
	 * @return array
	 */
	public static function rows( array $f, $limit = 50, $offset = 0 ) {
		global $wpdb;
		list( $w, $args ) = self::where( $f );
		$args[]           = (int) $limit;
		$args[]           = (int) $offset;
		$sql              = 'SELECT l.*, u.display_name, u.user_email FROM ' . ECL_Install::table( 'access_log' ) . ' l LEFT JOIN ' . $wpdb->users . " u ON u.ID = l.user_id WHERE $w ORDER BY l.id DESC LIMIT %d OFFSET %d";
		return $wpdb->get_results( $wpdb->prepare( $sql, $args ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Count.
	 *
	 * @param array $f Filters.
	 * @return int
	 */
	public static function count( array $f ) {
		global $wpdb;
		list( $w, $args ) = self::where( $f );
		$sql              = 'SELECT COUNT(*) FROM ' . ECL_Install::table( 'access_log' ) . ' l LEFT JOIN ' . $wpdb->users . " u ON u.ID = l.user_id WHERE $w";
		return (int) ( $args ? $wpdb->get_var( $wpdb->prepare( $sql, $args ) ) : $wpdb->get_var( $sql ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Delete rows older than the retention period.
	 */
	public static function purge() {
		global $wpdb;
		$days = max( 7, (int) ecl_opt( 'log_retention_days', 180 ) );
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . ECL_Install::table( 'access_log' ) . ' WHERE created_at < %s', gmdate( 'Y-m-d H:i:s', strtotime( current_time( 'mysql' ) ) - $days * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB
	}
}
