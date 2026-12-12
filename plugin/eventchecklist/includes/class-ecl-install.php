<?php
/**
 * Install / upgrade: tables, roles, pages, protected upload dir, cron.
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Installer.
 */
class ECL_Install {

	const DB_VERSION = '1.5.0';

	/**
	 * Activation.
	 */
	public static function activate() {
		self::create_tables();
		self::add_roles();
		self::create_pages();
		ECL_Policy::ensure_page();
		self::protect_upload_dir();
		if ( ! wp_next_scheduled( 'ecl_daily_reminders' ) ) {
			wp_schedule_event( strtotime( 'tomorrow 07:00:00' ), 'daily', 'ecl_daily_reminders' );
		}
		update_option( 'ecl_db_version', self::DB_VERSION );
	}

	/**
	 * Deactivation.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'ecl_daily_reminders' );
	}

	/**
	 * Run upgrades when DB version changes.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'ecl_db_version' ) !== self::DB_VERSION ) {
			self::create_tables();
			self::add_roles();
			self::protect_upload_dir();
			self::noindex_pages();
			$opts = (array) get_option( 'ecl_settings', array() );
			if ( isset( $opts['brand_color'] ) && '#4f46e5' === strtolower( $opts['brand_color'] ) ) {
				$opts['brand_color'] = '#6029fc';
			}
			unset( $opts['facebook_app_id'], $opts['facebook_app_secret'] );
			if ( version_compare( (string) get_option( 'ecl_db_version', '0' ), '1.3.1', '<' ) ) {
				// 1.3.1: full IPs in the access log, kept 180 days; the notice text
				// changed, so its version moves on (recorded with each consent).
				$opts['log_full_ip']        = 1;
				$opts['log_retention_days'] = 180;
				if ( empty( $opts['notice_version'] ) || '2026-12-v1' === $opts['notice_version'] ) {
					$opts['notice_version'] = '2026-12-v2';
				}
			}
			if ( version_compare( (string) get_option( 'ecl_db_version', '0' ), '1.5.0', '<' ) && ! isset( $opts['demo_public'] ) ) {
				$opts['demo_public'] = 1;
			}
			update_option( 'ecl_settings', $opts );
			// Pages need rewrite rules, which exist only from "init".
			add_action( 'init', array( 'ECL_Policy', 'ensure_page' ), 20 );
			self::sync_global_roles();
			update_option( 'ecl_db_version', self::DB_VERSION );
		}
	}

	/**
	 * Members added by email before they registered kept the "User Biasa"
	 * global role; give every team-level member the role their event role needs.
	 */
	public static function sync_global_roles() {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT user_id, role FROM ' . self::table( 'members' ) . " WHERE user_id > 0 AND ( role IN ('chair','admin','division_lead','team') OR role LIKE 'team%' )" ); // phpcs:ignore WordPress.DB
		foreach ( $rows as $r ) {
			ECL_Join::ensure_global_role( (int) $r->user_id, $r->role );
		}
	}

	/**
	 * App/login pages are private: tell Rank Math (and core) not to index them.
	 */
	public static function noindex_pages() {
		foreach ( (array) get_option( 'ecl_pages', array() ) as $page_id ) {
			if ( $page_id && get_post( $page_id ) ) {
				update_post_meta( $page_id, 'rank_math_robots', array( 'noindex', 'nofollow' ) );
			}
		}
	}

	/**
	 * Table names.
	 *
	 * @param string $name Short name.
	 * @return string
	 */
	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'ecl_' . $name;
	}

	/**
	 * Create DB tables.
	 */
	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();

		$sql = array();

		$sql[] = 'CREATE TABLE ' . self::table( 'events' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  title varchar(200) NOT NULL DEFAULT '',
  description longtext NULL,
  venue varchar(255) NOT NULL DEFAULT '',
  start_date date NULL,
  end_date date NULL,
  status varchar(20) NOT NULL DEFAULT 'planning',
  color varchar(7) NOT NULL DEFAULT '#6029fc',
  allow_requests tinyint(1) NOT NULL DEFAULT 0,
  owner_id bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY owner_id (owner_id)
) $c;";

		$sql[] = 'CREATE TABLE ' . self::table( 'members' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  event_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  email varchar(190) NOT NULL DEFAULT '',
  role varchar(30) NOT NULL DEFAULT 'viewer',
  division_id bigint(20) unsigned NOT NULL DEFAULT 0,
  vendor_id bigint(20) unsigned NOT NULL DEFAULT 0,
  position varchar(120) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY event_id (event_id),
  KEY user_id (user_id),
  KEY email (email)
) $c;";

		$sql[] = 'CREATE TABLE ' . self::table( 'items' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  event_id bigint(20) unsigned NOT NULL,
  module varchar(30) NOT NULL,
  title varchar(255) NOT NULL DEFAULT '',
  description longtext NULL,
  status varchar(30) NOT NULL DEFAULT '',
  priority varchar(10) NOT NULL DEFAULT 'medium',
  division_id bigint(20) unsigned NOT NULL DEFAULT 0,
  vendor_id bigint(20) unsigned NOT NULL DEFAULT 0,
  assignee_id bigint(20) unsigned NOT NULL DEFAULT 0,
  start_date date NULL,
  deadline date NULL,
  target varchar(255) NOT NULL DEFAULT '',
  progress tinyint(3) unsigned NOT NULL DEFAULT 0,
  amount_plan decimal(15,2) NOT NULL DEFAULT 0,
  amount_actual decimal(15,2) NOT NULL DEFAULT 0,
  meta longtext NULL,
  sort int(11) NOT NULL DEFAULT 0,
  created_by bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY event_module (event_id,module),
  KEY assignee_id (assignee_id),
  KEY deadline (deadline)
) $c;";

		$sql[] = 'CREATE TABLE ' . self::table( 'files' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  event_id bigint(20) unsigned NOT NULL,
  item_id bigint(20) unsigned NOT NULL DEFAULT 0,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  name varchar(255) NOT NULL DEFAULT '',
  path varchar(255) NOT NULL DEFAULT '',
  mime varchar(100) NOT NULL DEFAULT '',
  size bigint(20) unsigned NOT NULL DEFAULT 0,
  label varchar(30) NOT NULL DEFAULT '',
  url varchar(2000) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY event_id (event_id),
  KEY item_id (item_id)
) $c;";

		$sql[] = 'CREATE TABLE ' . self::table( 'activity' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  event_id bigint(20) unsigned NOT NULL,
  item_id bigint(20) unsigned NOT NULL DEFAULT 0,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  type varchar(20) NOT NULL DEFAULT 'log',
  message text NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY event_id (event_id),
  KEY item_id (item_id)
) $c;";

		$sql[] = 'CREATE TABLE ' . self::table( 'consents' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  email varchar(190) NOT NULL DEFAULT '',
  context varchar(40) NOT NULL DEFAULT '',
  purpose varchar(60) NOT NULL DEFAULT '',
  granted tinyint(1) NOT NULL DEFAULT 1,
  notice_version varchar(30) NOT NULL DEFAULT '',
  ip_hash varchar(64) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY user_id (user_id),
  KEY email (email)
) $c;";

		$sql[] = 'CREATE TABLE ' . self::table( 'invites' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  event_id bigint(20) unsigned NOT NULL,
  token varchar(64) NOT NULL DEFAULT '',
  role varchar(30) NOT NULL DEFAULT 'team',
  division_id bigint(20) unsigned NOT NULL DEFAULT 0,
  vendor_id bigint(20) unsigned NOT NULL DEFAULT 0,
  label varchar(120) NOT NULL DEFAULT '',
  max_uses int(11) unsigned NOT NULL DEFAULT 0,
  uses int(11) unsigned NOT NULL DEFAULT 0,
  expires_at datetime NULL,
  revoked tinyint(1) NOT NULL DEFAULT 0,
  created_by bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY token (token),
  KEY event_id (event_id)
) $c;";

		$sql[] = 'CREATE TABLE ' . self::table( 'requests' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  event_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  role varchar(30) NOT NULL DEFAULT 'team',
  message varchar(500) NOT NULL DEFAULT '',
  status varchar(20) NOT NULL DEFAULT 'pending',
  decided_by bigint(20) unsigned NOT NULL DEFAULT 0,
  decided_at datetime NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY event_id (event_id),
  KEY user_id (user_id)
) $c;";

		$sql[] = 'CREATE TABLE ' . self::table( 'access_log' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  event_id bigint(20) unsigned NOT NULL DEFAULT 0,
  type varchar(20) NOT NULL DEFAULT '',
  object varchar(255) NOT NULL DEFAULT '',
  detail varchar(255) NOT NULL DEFAULT '',
  ip varchar(45) NOT NULL DEFAULT '',
  device varchar(60) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY user_id (user_id),
  KEY event_id (event_id),
  KEY type (type),
  KEY created_at (created_at)
) $c;";

		foreach ( $sql as $q ) {
			dbDelta( $q );
		}
	}

	/**
	 * Roles & capabilities.
	 *
	 * Administrator  : ecl_manage_all + ecl_create_events (all events, settings).
	 * Admin Event    : ecl_create_events (creates & manages own events).
	 * Team Event     : can be assigned chair/division lead/team inside an event.
	 * User Biasa     : viewer / vendor inside an event.
	 */
	public static function add_roles() {
		$roles = array(
			'ecl_event_admin' => array( __( 'Admin Event', 'eventchecklist' ), array( 'read' => true, 'ecl_access_app' => true, 'ecl_create_events' => true, 'ecl_team_level' => true ) ),
			'ecl_event_team'  => array( __( 'Team Event', 'eventchecklist' ), array( 'read' => true, 'ecl_access_app' => true, 'ecl_team_level' => true ) ),
			'ecl_user'        => array( __( 'User Biasa', 'eventchecklist' ), array( 'read' => true, 'ecl_access_app' => true ) ),
		);
		foreach ( $roles as $key => $def ) {
			$role = get_role( $key );
			if ( ! $role ) {
				add_role( $key, $def[0], $def[1] );
			} else {
				foreach ( $def[1] as $cap => $grant ) {
					$role->add_cap( $cap, $grant );
				}
			}
		}
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( array( 'ecl_manage_all', 'ecl_create_events', 'ecl_access_app', 'ecl_team_level' ) as $cap ) {
				$admin->add_cap( $cap );
			}
		}
		$sub = get_role( 'subscriber' );
		if ( $sub ) {
			$sub->add_cap( 'ecl_access_app' );
		}
	}

	/**
	 * Create front-end pages (dashboard, login, register).
	 */
	public static function create_pages() {
		$pages   = (array) get_option( 'ecl_pages', array() );
		$defines = array(
			'app'      => array( __( 'Dashboard Event', 'eventchecklist' ), 'dashboard-event', '[ecl_app]' ),
			'login'    => array( __( 'Masuk', 'eventchecklist' ), 'masuk', '[ecl_login]' ),
			'register' => array( __( 'Daftar', 'eventchecklist' ), 'daftar', '[ecl_register]' ),
		);
		foreach ( $defines as $key => $def ) {
			if ( ! empty( $pages[ $key ] ) && get_post( $pages[ $key ] ) ) {
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_title'   => $def[0],
					'post_name'    => $def[1],
					'post_content' => $def[2],
					'post_status'  => 'publish',
					'post_type'    => 'page',
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				update_post_meta( $id, '_wp_page_template', 'page-templates/template-app.php' );
				$pages[ $key ] = $id;
			}
		}
		update_option( 'ecl_pages', $pages );
		self::noindex_pages();
	}

	/**
	 * Private upload directory (served only through permission-checked handler).
	 *
	 * @return string Absolute path.
	 */
	public static function protect_upload_dir() {
		$up  = wp_upload_dir( null, false );
		$dir = trailingslashit( $up['basedir'] ) . 'ecl-private';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}
		if ( ! file_exists( $dir . '/.htaccess' ) ) {
			file_put_contents( $dir . '/.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		if ( ! file_exists( $dir . '/index.php' ) ) {
			file_put_contents( $dir . '/index.php', "<?php // Silence.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		return $dir;
	}
}
