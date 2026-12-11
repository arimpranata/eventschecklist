<?php
/**
 * Authentication: email/password register & login, Google and Facebook OAuth 2.0.
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Auth.
 */
class ECL_Auth {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_post_nopriv_ecl_login', array( __CLASS__, 'handle_login' ) );
		add_action( 'admin_post_ecl_login', array( __CLASS__, 'handle_login' ) );
		add_action( 'admin_post_nopriv_ecl_register', array( __CLASS__, 'handle_register' ) );
		add_action( 'admin_post_ecl_register', array( __CLASS__, 'handle_register' ) );
		add_action( 'admin_post_nopriv_ecl_lostpass', array( __CLASS__, 'handle_lostpass' ) );
		add_action( 'init', array( __CLASS__, 'oauth_router' ) );
		add_action( 'wp_login', array( __CLASS__, 'on_login' ), 10, 2 );
		add_action( 'user_register', array( 'ECL_Repo', 'claim_invites' ) );
		add_action( 'admin_init', array( __CLASS__, 'block_admin' ) );
		add_filter( 'show_admin_bar', array( __CLASS__, 'admin_bar' ) );
		add_filter( 'register_url', array( __CLASS__, 'register_url' ) );
		add_filter( 'login_redirect', array( __CLASS__, 'login_redirect' ), 10, 3 );
	}

	/**
	 * Page URL by key.
	 *
	 * @param string $key app|login|register.
	 * @return string
	 */
	public static function page_url( $key ) {
		$pages = (array) get_option( 'ecl_pages', array() );
		if ( ! empty( $pages[ $key ] ) ) {
			$url = get_permalink( $pages[ $key ] );
			if ( $url ) {
				return $url;
			}
		}
		return 'login' === $key ? wp_login_url() : home_url( '/' );
	}

	/**
	 * Redirect helper with message.
	 *
	 * @param string $url  URL.
	 * @param string $msg  Message.
	 * @param string $type ok|error.
	 */
	public static function back( $url, $msg = '', $type = 'error' ) {
		if ( $msg ) {
			set_transient( 'ecl_flash_' . self::flash_key(), array( $msg, $type ), 60 );
		}
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Flash key — per user or per browser cookie.
	 *
	 * @return string
	 */
	public static function flash_key() {
		if ( is_user_logged_in() ) {
			return 'u' . get_current_user_id();
		}
		if ( empty( $_COOKIE['ecl_fk'] ) ) {
			$k = wp_generate_password( 16, false );
			if ( ! headers_sent() ) {
				setcookie( 'ecl_fk', $k, time() + HOUR_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
			}
			$_COOKIE['ecl_fk'] = $k;
		}
		return 'c' . preg_replace( '/[^A-Za-z0-9]/', '', sanitize_text_field( wp_unslash( $_COOKIE['ecl_fk'] ) ) );
	}

	/**
	 * Pop flash message.
	 *
	 * @return array|null [msg, type]
	 */
	public static function flash() {
		$k = 'ecl_flash_' . self::flash_key();
		$v = get_transient( $k );
		if ( $v ) {
			delete_transient( $k );
		}
		return $v ? $v : null;
	}

	/**
	 * Safe redirect target from request.
	 *
	 * @return string
	 */
	private static function redirect_to() {
		$r = isset( $_REQUEST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return wp_validate_redirect( $r, self::page_url( 'app' ) );
	}

	/**
	 * Client IP key for throttling.
	 *
	 * @return string
	 */
	private static function ip_key() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
		return 'ecl_throttle_' . md5( $ip );
	}

	/**
	 * Email login.
	 */
	public static function handle_login() {
		if ( ! isset( $_POST['_ecl_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_ecl_nonce'] ) ), 'ecl_login' ) ) {
			self::back( self::page_url( 'login' ), __( 'Sesi formulir kedaluwarsa, silakan coba lagi.', 'eventchecklist' ) );
		}
		$tries = (int) get_transient( self::ip_key() );
		if ( $tries >= 6 ) {
			self::back( self::page_url( 'login' ), __( 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.', 'eventchecklist' ) );
		}
		$login = isset( $_POST['log'] ) ? sanitize_text_field( wp_unslash( $_POST['log'] ) ) : '';
		$pass  = isset( $_POST['pwd'] ) ? (string) wp_unslash( $_POST['pwd'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( is_email( $login ) ) {
			$u = get_user_by( 'email', $login );
			if ( $u ) {
				$login = $u->user_login;
			}
		}
		$user = wp_signon(
			array(
				'user_login'    => $login,
				'user_password' => $pass,
				'remember'      => ! empty( $_POST['rememberme'] ),
			),
			is_ssl()
		);
		if ( is_wp_error( $user ) ) {
			set_transient( self::ip_key(), $tries + 1, 15 * MINUTE_IN_SECONDS );
			self::back( self::page_url( 'login' ), __( 'Email/username atau kata sandi salah.', 'eventchecklist' ) );
		}
		delete_transient( self::ip_key() );
		wp_safe_redirect( self::redirect_to() );
		exit;
	}

	/**
	 * Email registration.
	 */
	public static function handle_register() {
		$url = self::page_url( 'register' );
		if ( ! isset( $_POST['_ecl_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_ecl_nonce'] ) ), 'ecl_register' ) ) {
			self::back( $url, __( 'Sesi formulir kedaluwarsa, silakan coba lagi.', 'eventchecklist' ) );
		}
		if ( ! ecl_opt( 'allow_register', 1 ) ) {
			self::back( $url, __( 'Pendaftaran sedang ditutup.', 'eventchecklist' ) );
		}
		// Honeypot.
		if ( ! empty( $_POST['ecl_website'] ) ) {
			self::back( $url, __( 'Pendaftaran gagal.', 'eventchecklist' ) );
		}
		$name  = isset( $_POST['display_name'] ) ? sanitize_text_field( wp_unslash( $_POST['display_name'] ) ) : '';
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$pass  = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$age   = ! empty( $_POST['pdp_consent_age'] );

		if ( strlen( $name ) < 2 || ! is_email( $email ) ) {
			self::back( $url, __( 'Nama dan email wajib diisi dengan benar.', 'eventchecklist' ) );
		}
		if ( strlen( $pass ) < 8 ) {
			self::back( $url, __( 'Kata sandi minimal 8 karakter.', 'eventchecklist' ) );
		}
		if ( ! $age ) {
			self::back( $url, __( 'Mohon konfirmasi usia / persetujuan orang tua atau wali.', 'eventchecklist' ) );
		}
		if ( email_exists( $email ) ) {
			self::back( self::page_url( 'login' ), __( 'Email sudah terdaftar. Silakan masuk.', 'eventchecklist' ) );
		}
		$user_id = self::create_user( $email, $name, $pass );
		if ( is_wp_error( $user_id ) ) {
			self::back( $url, $user_id->get_error_message() );
		}
		ECL_Repo::consent( $user_id, $email, 'register', 'account_contract' );
		ECL_Repo::consent( $user_id, $email, 'register', 'age_confirmation' );
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, false, is_ssl() );
		do_action( 'wp_login', get_userdata( $user_id )->user_login, get_userdata( $user_id ) );
		self::back( self::page_url( 'app' ), __( 'Akun berhasil dibuat. Selamat datang!', 'eventchecklist' ), 'ok' );
	}

	/**
	 * Lost password → WP core reset flow.
	 */
	public static function handle_lostpass() {
		if ( ! isset( $_POST['_ecl_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_ecl_nonce'] ) ), 'ecl_lostpass' ) ) {
			self::back( self::page_url( 'login' ), __( 'Sesi formulir kedaluwarsa.', 'eventchecklist' ) );
		}
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		if ( $email && email_exists( $email ) ) {
			retrieve_password( $email );
		}
		self::back( self::page_url( 'login' ), __( 'Jika email terdaftar, tautan atur ulang kata sandi telah dikirim.', 'eventchecklist' ), 'ok' );
	}

	/**
	 * Create a user with default plugin role.
	 *
	 * @param string $email Email.
	 * @param string $name  Display name.
	 * @param string $pass  Password (random if empty).
	 * @return int|WP_Error
	 */
	public static function create_user( $email, $name, $pass = '' ) {
		$base  = sanitize_user( strtolower( current( explode( '@', $email ) ) ), true );
		$base  = $base ? $base : 'user';
		$login = $base;
		$i     = 1;
		while ( username_exists( $login ) ) {
			$login = $base . ( ++$i );
		}
		$role = ecl_opt( 'default_role', 'ecl_user' );
		if ( ! in_array( $role, array( 'ecl_user', 'ecl_event_team', 'subscriber' ), true ) ) {
			$role = 'ecl_user';
		}
		$parts = explode( ' ', $name, 2 );
		return wp_insert_user(
			array(
				'user_login'   => $login,
				'user_email'   => $email,
				'user_pass'    => $pass ? $pass : wp_generate_password( 24, true, true ),
				'display_name' => $name,
				'first_name'   => $parts[0],
				'last_name'    => isset( $parts[1] ) ? $parts[1] : '',
				'role'         => $role,
			)
		);
	}

	/**
	 * After login: claim invites.
	 *
	 * @param string  $login Login.
	 * @param WP_User $user  User.
	 */
	public static function on_login( $login, $user ) {
		ECL_Repo::claim_invites( $user->ID );
	}

	/**
	 * Non-admin users stay out of wp-admin.
	 */
	public static function block_admin() {
		if ( wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			return;
		}
		$script = isset( $_SERVER['SCRIPT_NAME'] ) ? basename( sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) ) : '';
		if ( in_array( $script, array( 'admin-post.php', 'async-upload.php', 'profile.php' ), true ) ) {
			return;
		}
		if ( is_user_logged_in() && ! current_user_can( 'edit_posts' ) && ! current_user_can( 'ecl_manage_all' ) ) {
			wp_safe_redirect( self::page_url( 'app' ) );
			exit;
		}
	}

	/**
	 * Hide admin bar for non-admins.
	 *
	 * @param bool $show Show.
	 * @return bool
	 */
	public static function admin_bar( $show ) {
		return current_user_can( 'edit_posts' ) ? $show : false;
	}

	/**
	 * Register URL.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function register_url( $url ) {
		$pages = (array) get_option( 'ecl_pages', array() );
		return ! empty( $pages['register'] ) ? self::page_url( 'register' ) : $url;
	}

	/**
	 * Login redirect for non-admins.
	 *
	 * @param string           $to   Redirect.
	 * @param string           $req  Requested.
	 * @param WP_User|WP_Error $user User.
	 * @return string
	 */
	public static function login_redirect( $to, $req, $user ) {
		if ( $user instanceof WP_User && ! user_can( $user, 'edit_posts' ) ) {
			return self::page_url( 'app' );
		}
		return $to;
	}

	/* ----------------------------------------------------------------- OAuth */

	/**
	 * Providers config.
	 *
	 * @return array
	 */
	public static function providers() {
		return array(
			'google'   => array(
				'label'     => 'Google',
				'id'        => ecl_opt( 'google_client_id' ),
				'secret'    => ecl_opt( 'google_client_secret' ),
				'auth'      => 'https://accounts.google.com/o/oauth2/v2/auth',
				'token'     => 'https://oauth2.googleapis.com/token',
				'userinfo'  => 'https://openidconnect.googleapis.com/v1/userinfo',
				'scope'     => 'openid email profile',
			),
			'facebook' => array(
				'label'     => 'Facebook',
				'id'        => ecl_opt( 'facebook_app_id' ),
				'secret'    => ecl_opt( 'facebook_app_secret' ),
				'auth'      => 'https://www.facebook.com/v19.0/dialog/oauth',
				'token'     => 'https://graph.facebook.com/v19.0/oauth/access_token',
				'userinfo'  => 'https://graph.facebook.com/me?fields=id,name,email',
				'scope'     => 'email,public_profile',
			),
		);
	}

	/**
	 * Enabled providers.
	 *
	 * @return array
	 */
	public static function enabled_providers() {
		return array_filter(
			self::providers(),
			static function ( $p ) {
				return $p['id'] && $p['secret'];
			}
		);
	}

	/**
	 * Callback URL for provider (add this in Google Cloud Console / Meta for Developers).
	 *
	 * @param string $provider Provider.
	 * @return string
	 */
	public static function callback_url( $provider ) {
		return add_query_arg( 'ecl_oauth_cb', $provider, home_url( '/' ) );
	}

	/**
	 * Start URL.
	 *
	 * @param string $provider Provider.
	 * @param bool   $age      Age confirmed (register page).
	 * @return string
	 */
	public static function start_url( $provider, $age = false ) {
		$args = array( 'ecl_oauth' => $provider );
		if ( $age ) {
			$args['age'] = 1;
		}
		return add_query_arg( $args, home_url( '/' ) );
	}

	/**
	 * Route OAuth start / callback.
	 */
	public static function oauth_router() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- OAuth uses `state`.
		if ( ! empty( $_GET['ecl_oauth'] ) ) {
			self::oauth_start( sanitize_key( $_GET['ecl_oauth'] ) );
		}
		if ( ! empty( $_GET['ecl_oauth_cb'] ) ) {
			self::oauth_callback( sanitize_key( $_GET['ecl_oauth_cb'] ) );
		}
		// phpcs:enable
	}

	/**
	 * Redirect to provider.
	 *
	 * @param string $provider Provider.
	 */
	private static function oauth_start( $provider ) {
		$all = self::enabled_providers();
		if ( ! isset( $all[ $provider ] ) ) {
			self::back( self::page_url( 'login' ), __( 'Metode login ini belum diaktifkan oleh administrator.', 'eventchecklist' ) );
		}
		$p     = $all[ $provider ];
		$state = wp_generate_password( 32, false );
		$age   = ! empty( $_GET['age'] ); // phpcs:ignore WordPress.Security.NonceVerification
		set_transient( 'ecl_oauth_' . $state, array( 'p' => $provider, 'r' => self::redirect_to(), 'a' => $age ), 10 * MINUTE_IN_SECONDS );
		$args = array(
			'client_id'     => $p['id'],
			'redirect_uri'  => self::callback_url( $provider ),
			'response_type' => 'code',
			'scope'         => $p['scope'],
			'state'         => $state,
		);
		if ( 'google' === $provider ) {
			$args['prompt'] = 'select_account';
		}
		wp_redirect( $p['auth'] . '?' . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 ) ); // phpcs:ignore WordPress.Security.SafeRedirect -- external provider.
		exit;
	}

	/**
	 * Handle provider callback.
	 *
	 * @param string $provider Provider.
	 */
	private static function oauth_callback( $provider ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$login = self::page_url( 'login' );
		$all   = self::enabled_providers();
		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
		$saved = $state ? get_transient( 'ecl_oauth_' . $state ) : false;
		if ( $state ) {
			delete_transient( 'ecl_oauth_' . $state );
		}
		if ( ! isset( $all[ $provider ] ) || ! $saved || $saved['p'] !== $provider ) {
			self::back( $login, __( 'Sesi login sosial tidak valid. Silakan coba lagi.', 'eventchecklist' ) );
		}
		if ( empty( $_GET['code'] ) ) {
			self::back( $login, __( 'Login dibatalkan.', 'eventchecklist' ) );
		}
		$p    = $all[ $provider ];
		$code = sanitize_text_field( wp_unslash( $_GET['code'] ) );
		// phpcs:enable

		$res = wp_remote_post(
			$p['token'],
			array(
				'timeout' => 15,
				'body'    => array(
					'code'          => $code,
					'client_id'     => $p['id'],
					'client_secret' => $p['secret'],
					'redirect_uri'  => self::callback_url( $provider ),
					'grant_type'    => 'authorization_code',
				),
			)
		);
		$tok = is_wp_error( $res ) ? array() : json_decode( wp_remote_retrieve_body( $res ), true );
		if ( empty( $tok['access_token'] ) ) {
			self::back( $login, __( 'Gagal memverifikasi akun dengan penyedia login.', 'eventchecklist' ) );
		}
		$info = wp_remote_get(
			$p['userinfo'],
			array(
				'timeout' => 15,
				'headers' => array( 'Authorization' => 'Bearer ' . $tok['access_token'] ),
			)
		);
		$data = is_wp_error( $info ) ? array() : json_decode( wp_remote_retrieve_body( $info ), true );

		if ( 'google' === $provider ) {
			$uid      = isset( $data['sub'] ) ? $data['sub'] : '';
			$email    = isset( $data['email'] ) ? $data['email'] : '';
			$verified = ! empty( $data['email_verified'] );
		} else {
			$uid      = isset( $data['id'] ) ? $data['id'] : '';
			$email    = isset( $data['email'] ) ? $data['email'] : '';
			$verified = (bool) $email; // Facebook only returns confirmed emails.
		}
		$name  = isset( $data['name'] ) ? sanitize_text_field( $data['name'] ) : '';
		$email = sanitize_email( $email );
		if ( ! $uid || ! $email || ! $verified ) {
			self::back( $login, __( 'Akun Anda tidak membagikan email terverifikasi. Gunakan pendaftaran email.', 'eventchecklist' ) );
		}

		$meta_key = 'ecl_' . $provider . '_id';
		$users    = get_users( array( 'meta_key' => $meta_key, 'meta_value' => $uid, 'number' => 1, 'fields' => 'ID' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$user_id  = $users ? (int) $users[0] : 0;
		$is_new   = false;
		if ( ! $user_id ) {
			$existing = get_user_by( 'email', $email );
			if ( $existing ) {
				$user_id = $existing->ID;
			} else {
				if ( ! ecl_opt( 'allow_register', 1 ) ) {
					self::back( $login, __( 'Pendaftaran sedang ditutup.', 'eventchecklist' ) );
				}
				if ( empty( $saved['a'] ) ) {
					self::back( self::page_url( 'register' ), __( 'Akun baru: centang konfirmasi usia di bawah, lalu klik kembali tombol login sosial.', 'eventchecklist' ) );
				}
				$user_id = self::create_user( $email, $name ? $name : $email );
				if ( is_wp_error( $user_id ) ) {
					self::back( $login, $user_id->get_error_message() );
				}
				$is_new = true;
			}
			update_user_meta( $user_id, $meta_key, $uid );
		}
		if ( $is_new ) {
			ECL_Repo::consent( $user_id, $email, 'oauth_' . $provider, 'account_contract' );
			ECL_Repo::consent( $user_id, $email, 'oauth_' . $provider, 'age_confirmation' );
		}
		$user = get_userdata( $user_id );
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true, is_ssl() );
		do_action( 'wp_login', $user->user_login, $user );
		wp_safe_redirect( wp_validate_redirect( $saved['r'], self::page_url( 'app' ) ) );
		exit;
	}
}
