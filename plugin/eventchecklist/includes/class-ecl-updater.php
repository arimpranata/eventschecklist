<?php
/**
 * Updates for the plugin and the companion theme from GitHub Releases.
 *
 * A release tagged vX.Y.Z with assets eventchecklist-plugin.zip and
 * eventchecklist-theme.zip shows up in Dashboard → Updates like any
 * wordpress.org update.
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

/**
 * GitHub updater.
 */
class ECL_Updater {

	const CACHE       = 'ecl_gh_release';
	const THEME       = 'eventchecklist-theme';
	const PLUGIN_ZIP  = 'eventchecklist-plugin.zip';
	const THEME_ZIP   = 'eventchecklist-theme.zip';
	const DEFAULT_REPO = 'arimpranata/eventschecklist';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'plugin_update' ) );
		add_filter( 'pre_set_site_transient_update_themes', array( __CLASS__, 'theme_update' ) );
		add_filter( 'plugins_api', array( __CLASS__, 'plugin_info' ), 20, 3 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_folder' ), 10, 4 );
		add_filter( 'http_request_args', array( __CLASS__, 'auth' ), 10, 2 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'flush' ) );
		add_action( 'admin_post_ecl_check_updates', array( __CLASS__, 'check_now' ) );
	}

	/**
	 * owner/repo.
	 *
	 * @return string
	 */
	public static function repo() {
		$r = trim( (string) ecl_opt( 'gh_repo', self::DEFAULT_REPO ) );
		return preg_match( '#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $r ) ? $r : self::DEFAULT_REPO;
	}

	/**
	 * Optional token (private repos / higher rate limit).
	 *
	 * @return string
	 */
	private static function token() {
		return (string) ecl_opt( 'gh_token', '' );
	}

	/**
	 * Latest release, cached for 6 hours.
	 *
	 * @param bool $force Skip cache.
	 * @return array|null [version, notes, url, published, plugin_zip, theme_zip]
	 */
	public static function release( $force = false ) {
		$c = get_site_transient( self::CACHE );
		if ( ! $force && is_array( $c ) ) {
			return $c['version'] ? $c : null;
		}
		$res  = wp_remote_get(
			'https://api.github.com/repos/' . self::repo() . '/releases/latest',
			array(
				'timeout' => 10,
				'headers' => array( 'Accept' => 'application/vnd.github+json' ),
			)
		);
		$code = wp_remote_retrieve_response_code( $res );
		$body = is_wp_error( $res ) ? array() : json_decode( wp_remote_retrieve_body( $res ), true );
		$out  = array(
			'version'    => '',
			'checked'    => time(),
			'error'      => is_wp_error( $res ) ? $res->get_error_message() : ( 200 === $code ? '' : 'HTTP ' . $code ),
		);
		if ( 200 === $code && ! empty( $body['tag_name'] ) && empty( $body['draft'] ) && empty( $body['prerelease'] ) ) {
			$out['version']   = ltrim( $body['tag_name'], 'vV' );
			$out['notes']     = (string) ( $body['body'] ?? '' );
			$out['url']       = (string) ( $body['html_url'] ?? '' );
			$out['published'] = (string) ( $body['published_at'] ?? '' );
			foreach ( (array) ( $body['assets'] ?? array() ) as $a ) {
				// Token present: use the API asset URL (works for private repos).
				$u = self::token() ? $a['url'] : $a['browser_download_url'];
				if ( self::PLUGIN_ZIP === $a['name'] ) {
					$out['plugin_zip'] = $u;
				} elseif ( self::THEME_ZIP === $a['name'] ) {
					$out['theme_zip'] = $u;
				}
			}
		}
		// Release without zips yet (still being built): check again soon.
		$ttl = $out['version'] ? ( empty( $out['plugin_zip'] ) ? 15 * MINUTE_IN_SECONDS : 6 * HOUR_IN_SECONDS ) : HOUR_IN_SECONDS;
		set_site_transient( self::CACHE, $out, $ttl );
		return $out['version'] ? $out : null;
	}

	/**
	 * Last check info for the settings screen.
	 *
	 * @return array
	 */
	public static function status() {
		$c = get_site_transient( self::CACHE );
		return is_array( $c ) ? $c : array();
	}

	/**
	 * Installed theme version ('' when not installed).
	 *
	 * @return string
	 */
	public static function theme_version() {
		$t = wp_get_theme( self::THEME );
		return $t->exists() ? (string) $t->get( 'Version' ) : '';
	}

	/**
	 * Plugin update row.
	 *
	 * @param object $t Transient.
	 * @return object
	 */
	public static function plugin_update( $t ) {
		if ( ! is_object( $t ) ) {
			$t = new stdClass();
		}
		$r    = self::release();
		$file = plugin_basename( ECL_FILE );
		if ( $r && ! empty( $r['plugin_zip'] ) && version_compare( $r['version'], ECL_VERSION, '>' ) ) {
			$t->response[ $file ] = (object) array(
				'slug'         => 'eventchecklist',
				'plugin'       => $file,
				'new_version'  => $r['version'],
				'package'      => $r['plugin_zip'],
				'url'          => $r['url'],
				'icons'        => array( 'default' => ECL_URL . 'assets/img/icon-192.png' ),
				'tested'       => get_bloginfo( 'version' ),
				'requires_php' => '7.4',
			);
		} elseif ( isset( $t->response[ $file ] ) ) {
			unset( $t->response[ $file ] );
		}
		return $t;
	}

	/**
	 * Theme update row.
	 *
	 * @param object $t Transient.
	 * @return object
	 */
	public static function theme_update( $t ) {
		if ( ! is_object( $t ) ) {
			$t = new stdClass();
		}
		$cur = self::theme_version();
		$r   = $cur ? self::release() : null;
		if ( $r && ! empty( $r['theme_zip'] ) && version_compare( $r['version'], $cur, '>' ) ) {
			$t->response[ self::THEME ] = array(
				'theme'        => self::THEME,
				'new_version'  => $r['version'],
				'package'      => $r['theme_zip'],
				'url'          => $r['url'],
				'requires_php' => '7.4',
			);
		}
		return $t;
	}

	/**
	 * "View details" popup.
	 *
	 * @param mixed  $res    Result.
	 * @param string $action Action.
	 * @param object $args   Args.
	 * @return mixed
	 */
	public static function plugin_info( $res, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || 'eventchecklist' !== $args->slug ) {
			return $res;
		}
		$r = self::release();
		if ( ! $r ) {
			return $res;
		}
		return (object) array(
			'name'          => 'Event Check List',
			'slug'          => 'eventchecklist',
			'version'       => $r['version'],
			'author'        => 'Event Check List',
			'homepage'      => 'https://github.com/' . self::repo(),
			'requires_php'  => '7.4',
			'last_updated'  => $r['published'],
			'download_link' => $r['plugin_zip'] ?? '',
			'sections'      => array(
				'changelog' => wpautop( esc_html( $r['notes'] ? $r['notes'] : __( 'Lihat catatan rilis di GitHub.', 'eventchecklist' ) ) ),
			),
		);
	}

	/**
	 * Keep the installed folder name even if the zip's top folder differs.
	 *
	 * @param string      $source        Unpacked source.
	 * @param string      $remote_source Remote dir.
	 * @param WP_Upgrader $upgrader      Upgrader.
	 * @param array       $extra         hook_extra.
	 * @return string|WP_Error
	 */
	public static function fix_folder( $source, $remote_source, $upgrader, $extra = array() ) {
		global $wp_filesystem;
		$want = '';
		if ( isset( $extra['plugin'] ) && plugin_basename( ECL_FILE ) === $extra['plugin'] ) {
			$want = dirname( plugin_basename( ECL_FILE ) );
		} elseif ( isset( $extra['theme'] ) && self::THEME === $extra['theme'] ) {
			$want = self::THEME;
		}
		if ( ! $want || basename( untrailingslashit( $source ) ) === $want || ! $wp_filesystem ) {
			return $source;
		}
		$new = trailingslashit( $remote_source ) . $want . '/';
		return $wp_filesystem->move( $source, $new, true ) ? $new : $source;
	}

	/**
	 * Send the token to GitHub only.
	 *
	 * @param array  $args HTTP args.
	 * @param string $url  URL.
	 * @return array
	 */
	public static function auth( $args, $url ) {
		$tok = self::token();
		if ( ! $tok ) {
			return $args;
		}
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( 'api.github.com' === $host && false !== strpos( $url, '/repos/' . self::repo() . '/' ) ) {
			$args['headers']                  = isset( $args['headers'] ) ? (array) $args['headers'] : array();
			$args['headers']['Authorization'] = 'Bearer ' . $tok;
			if ( false !== strpos( $url, '/releases/assets/' ) ) {
				$args['headers']['Accept'] = 'application/octet-stream';
			}
		}
		return $args;
	}

	/**
	 * Forget cached release after an update.
	 */
	public static function flush() {
		delete_site_transient( self::CACHE );
	}

	/**
	 * "Cek pembaruan sekarang".
	 */
	public static function check_now() {
		check_admin_referer( 'ecl_check_updates' );
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'Tidak diizinkan.', 'eventchecklist' ), 403 );
		}
		self::release( true );
		delete_site_transient( 'update_plugins' );
		delete_site_transient( 'update_themes' );
		wp_update_plugins();
		wp_update_themes();
		wp_safe_redirect( admin_url( 'admin.php?page=ecl-settings&checked=1#ecla-update' ) );
		exit;
	}
}
