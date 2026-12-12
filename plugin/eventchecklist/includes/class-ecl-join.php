<?php
/**
 * Joining an event: invite links with a preset role, and join requests
 * that event admins approve or reject.
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Join flows.
 */
class ECL_Join {

	const COOKIE = 'ecl_join';

	/**
	 * Event joined during this request (for post-login redirects).
	 *
	 * @var int
	 */
	public static $joined = 0;

	/**
	 * Whether the last accept() added a new membership.
	 *
	 * @var bool
	 */
	public static $added = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'capture' ), 5 );
		add_action( 'wp_login', array( __CLASS__, 'on_login' ), 20, 2 );
		foreach ( array( 'invite_create', 'invite_revoke', 'join_request', 'request_decide', 'request_cancel' ) as $a ) {
			add_action( 'admin_post_ecl_' . $a, array( __CLASS__, $a ) );
		}
	}

	/* ------------------------------------------------------------------ Data */

	/**
	 * Table.
	 *
	 * @param string $n Name.
	 * @return string
	 */
	private static function t( $n ) {
		return ECL_Install::table( $n );
	}

	/**
	 * Roles an invite link or request may carry (never Ketua/Admin).
	 *
	 * @return array
	 */
	public static function link_roles() {
		$r = ECL_Modules::event_roles();
		unset( $r['chair'], $r['admin'] );
		return $r;
	}

	/**
	 * Roles a user may ask for.
	 *
	 * @return array
	 */
	public static function request_roles() {
		$r = ECL_Modules::event_roles();
		return array_intersect_key( $r, array_flip( array_merge( array( 'team' ), array_keys( ECL_Modules::team_positions() ), array( 'vendor', 'viewer' ) ) ) );
	}

	/**
	 * Public URL of an invite token.
	 *
	 * @param string $token Token.
	 * @return string
	 */
	public static function link( $token ) {
		return add_query_arg( 'ecl_join', rawurlencode( $token ), home_url( '/' ) );
	}

	/**
	 * Invite by token, only when still usable.
	 *
	 * @param string $token Token.
	 * @return object|null
	 */
	public static function valid_invite( $token ) {
		global $wpdb;
		$token = preg_replace( '/[^A-Za-z0-9]/', '', (string) $token );
		if ( strlen( $token ) < 16 ) {
			return null;
		}
		$inv = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'invites' ) . ' WHERE token = %s', $token ) ); // phpcs:ignore WordPress.DB
		if ( ! $inv || $inv->revoked ) {
			return null;
		}
		if ( $inv->expires_at && strtotime( $inv->expires_at . ' UTC' ) < time() ) {
			return null;
		}
		if ( (int) $inv->max_uses > 0 && (int) $inv->uses >= (int) $inv->max_uses ) {
			return null;
		}
		return ECL_Repo::event( $inv->event_id ) ? $inv : null;
	}

	/**
	 * Invites of an event (newest first).
	 *
	 * @param int $event_id Event.
	 * @return array
	 */
	public static function invites( $event_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'invites' ) . ' WHERE event_id = %d AND revoked = 0 ORDER BY id DESC', $event_id ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Requests.
	 *
	 * @param array $where event_id|user_id|status.
	 * @return array
	 */
	public static function requests( array $where ) {
		global $wpdb;
		$sql  = 'SELECT * FROM ' . self::t( 'requests' ) . ' WHERE 1=1';
		$args = array();
		foreach ( array( 'event_id' => '%d', 'user_id' => '%d', 'status' => '%s' ) as $k => $f ) {
			if ( isset( $where[ $k ] ) ) {
				$sql   .= " AND $k = $f";
				$args[] = $where[ $k ];
			}
		}
		$sql .= ' ORDER BY id DESC';
		return $wpdb->get_results( $args ? $wpdb->prepare( $sql, $args ) : $sql ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Events open for join requests that the user is not part of yet.
	 *
	 * @param int $user_id User (0 = anonymous).
	 * @return array
	 */
	public static function open_events( $user_id = 0 ) {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT id, title, start_date, venue FROM ' . self::t( 'events' ) . " WHERE allow_requests = 1 AND status NOT IN ('done','cancelled') ORDER BY start_date ASC" ); // phpcs:ignore WordPress.DB
		if ( ! $user_id ) {
			return $rows;
		}
		return array_values(
			array_filter(
				$rows,
				static function ( $e ) use ( $user_id ) {
					return ! ECL_Repo::member( $e->id, $user_id );
				}
			)
		);
	}

	/**
	 * Give a user the global role their event role needs.
	 *
	 * @param int    $uid  User.
	 * @param string $role Event role.
	 */
	public static function ensure_global_role( $uid, $role ) {
		if ( $uid && in_array( ECL_Access::base( $role ), array( 'chair', 'admin', 'division_lead', 'team' ), true ) && ! user_can( $uid, 'ecl_team_level' ) ) {
			$user = get_userdata( $uid );
			if ( $user && ( in_array( 'ecl_user', $user->roles, true ) || in_array( 'subscriber', $user->roles, true ) ) ) {
				$user->set_role( 'ecl_event_team' );
			}
		}
	}

	/**
	 * Add a user to an event (no-op when already a member).
	 *
	 * @param int    $event_id Event.
	 * @param int    $uid      User.
	 * @param string $role     Role.
	 * @param int    $division Division.
	 * @param int    $vendor   Vendor.
	 * @return bool Added.
	 */
	public static function add_member( $event_id, $uid, $role, $division = 0, $vendor = 0 ) {
		if ( ECL_Repo::member( $event_id, $uid ) ) {
			return false;
		}
		$u = get_userdata( $uid );
		if ( ! $u ) {
			return false;
		}
		ECL_Repo::save_member(
			array(
				'event_id'    => (int) $event_id,
				'user_id'     => (int) $uid,
				'email'       => strtolower( $u->user_email ),
				'role'        => $role,
				'division_id' => (int) $division,
				'vendor_id'   => 'vendor' === $role ? (int) $vendor : 0,
			)
		);
		self::ensure_global_role( $uid, $role );
		ECL_Access::flush();
		return true;
	}

	/**
	 * Event admins' emails (owner, Ketua, Admin).
	 *
	 * @param int $event_id Event.
	 * @return array
	 */
	private static function admin_emails( $event_id ) {
		$out = array();
		$ev  = ECL_Repo::event( $event_id );
		if ( $ev && $ev->owner_id && ( $o = get_userdata( $ev->owner_id ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
			$out[] = $o->user_email;
		}
		foreach ( ECL_Repo::members( $event_id ) as $m ) {
			if ( in_array( $m->role, array( 'chair', 'admin' ), true ) && $m->email ) {
				$out[] = $m->email;
			}
		}
		return array_unique( array_map( 'strtolower', $out ) );
	}

	/**
	 * Members page URL.
	 *
	 * @param int $event_id Event.
	 * @return string
	 */
	private static function members_url( $event_id ) {
		return ECL_Frontend::url( array( 'ecl_event' => $event_id, 'ecl_view' => 'members' ) );
	}

	/* ---------------------------------------------------------- Invite links */

	/**
	 * ?ecl_join=TOKEN on any URL.
	 */
	public static function capture() {
		if ( empty( $_GET['ecl_join'] ) || wp_doing_ajax() ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$token = sanitize_text_field( wp_unslash( $_GET['ecl_join'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$inv   = self::valid_invite( $token );
		if ( ! $inv ) {
			self::clear_cookie();
			ECL_Auth::back( is_user_logged_in() ? ECL_Frontend::url() : ECL_Auth::page_url( 'register' ), __( 'Link undangan tidak berlaku lagi (kedaluwarsa, dicabut, atau kuota habis). Minta link baru ke admin event.', 'eventchecklist' ) );
		}
		if ( is_user_logged_in() ) {
			$eid = self::accept( $inv, get_current_user_id() );
			ECL_Auth::back( ECL_Frontend::url( array( 'ecl_event' => $eid ) ), self::$added ? __( 'Anda sudah bergabung ke event ini.', 'eventchecklist' ) : __( 'Anda sudah menjadi anggota event ini.', 'eventchecklist' ), 'ok' );
		}
		setcookie( self::COOKIE, $inv->token, time() + DAY_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
		wp_safe_redirect( ECL_Auth::page_url( 'register' ) );
		exit;
	}

	/**
	 * Invite waiting in the visitor's cookie.
	 *
	 * @return object|null
	 */
	public static function pending_invite() {
		if ( empty( $_COOKIE[ self::COOKIE ] ) ) {
			return null;
		}
		return self::valid_invite( sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) );
	}

	/**
	 * Forget the cookie.
	 */
	private static function clear_cookie() {
		if ( isset( $_COOKIE[ self::COOKIE ] ) && ! headers_sent() ) {
			setcookie( self::COOKIE, '', time() - HOUR_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
		}
		unset( $_COOKIE[ self::COOKIE ] );
	}

	/**
	 * After any login / registration, use the pending invite.
	 *
	 * @param string  $login Login.
	 * @param WP_User $user  User.
	 */
	public static function on_login( $login, $user ) {
		$inv = self::pending_invite();
		self::clear_cookie();
		if ( $inv ) {
			self::accept( $inv, $user->ID );
		}
	}

	/**
	 * Join via invite.
	 *
	 * @param object $inv Invite.
	 * @param int    $uid User.
	 * @return int Event id.
	 */
	public static function accept( $inv, $uid ) {
		global $wpdb;
		$eid = (int) $inv->event_id;
		self::$added = self::add_member( $eid, $uid, $inv->role, $inv->division_id, $inv->vendor_id );
		if ( self::$added ) {
			$wpdb->query( $wpdb->prepare( 'UPDATE ' . self::t( 'invites' ) . ' SET uses = uses + 1 WHERE id = %d', $inv->id ) ); // phpcs:ignore WordPress.DB
			$u     = get_userdata( $uid );
			$roles = ECL_Modules::event_roles();
			ECL_Repo::consent( $uid, $u->user_email, 'invite_link', 'event_membership' );
			$prev = get_current_user_id();
			wp_set_current_user( $uid );
			/* translators: %s role */
			ECL_Repo::log( $eid, 0, sprintf( __( 'bergabung lewat link undangan sebagai %s', 'eventchecklist' ), isset( $roles[ $inv->role ] ) ? $roles[ $inv->role ] : $inv->role ) );
			wp_set_current_user( $prev ? $prev : $uid );
			$wpdb->query( $wpdb->prepare( 'UPDATE ' . self::t( 'requests' ) . " SET status = 'approved', decided_at = %s WHERE event_id = %d AND user_id = %d AND status = 'pending'", current_time( 'mysql' ), $eid, $uid ) ); // phpcs:ignore WordPress.DB
		}
		self::$joined = $eid;
		return $eid;
	}

	/**
	 * Where to land after login/registration.
	 *
	 * @param string $default Default URL.
	 * @return string
	 */
	public static function after_auth_url( $default ) {
		return self::$joined ? ECL_Frontend::url( array( 'ecl_event' => self::$joined ) ) : $default;
	}

	/**
	 * Verify nonce + manage permission.
	 *
	 * @param string $nonce Nonce action.
	 * @return int Event id.
	 */
	private static function guard( $nonce ) {
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( ECL_Auth::page_url( 'login' ) );
			exit;
		}
		$n = isset( $_POST['_ecl_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ecl_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $n, $nonce ) ) {
			wp_die( esc_html__( 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.', 'eventchecklist' ), 403 );
		}
		return isset( $_POST['event_id'] ) ? absint( $_POST['event_id'] ) : 0;
	}

	/**
	 * Create an invite link.
	 */
	public static function invite_create() {
		global $wpdb;
		$eid = self::guard( 'ecl_invite_create' );
		if ( ! ECL_Access::can_manage_event( $eid ) ) {
			wp_die( esc_html__( 'Anda tidak memiliki izin untuk tindakan ini.', 'eventchecklist' ), 403 );
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in guard().
		$role = isset( $_POST['role'] ) ? sanitize_key( $_POST['role'] ) : 'team';
		if ( ! isset( self::link_roles()[ $role ] ) ) {
			ECL_Auth::back( self::members_url( $eid ), __( 'Peran tidak valid untuk link undangan.', 'eventchecklist' ) );
		}
		$days = isset( $_POST['expires'] ) ? absint( $_POST['expires'] ) : 30;
		$days = in_array( $days, array( 0, 1, 7, 30, 90 ), true ) ? $days : 30;
		$max  = isset( $_POST['max_uses'] ) ? min( 500, absint( $_POST['max_uses'] ) ) : 0;
		$wpdb->insert( // phpcs:ignore WordPress.DB
			self::t( 'invites' ),
			array(
				'event_id'    => $eid,
				'token'       => wp_generate_password( 32, false, false ),
				'role'        => $role,
				'division_id' => isset( $_POST['division_id'] ) ? absint( $_POST['division_id'] ) : 0,
				'vendor_id'   => 'vendor' === $role && isset( $_POST['vendor_id'] ) ? absint( $_POST['vendor_id'] ) : 0,
				'label'       => isset( $_POST['label'] ) ? substr( sanitize_text_field( wp_unslash( $_POST['label'] ) ), 0, 120 ) : '',
				'max_uses'    => $max,
				'expires_at'  => $days ? gmdate( 'Y-m-d H:i:s', time() + $days * DAY_IN_SECONDS ) : null, // UTC.
				'created_by'  => get_current_user_id(),
				'created_at'  => current_time( 'mysql' ),
			)
		);
		// phpcs:enable
		$roles = ECL_Modules::event_roles();
		/* translators: %s role */
		ECL_Repo::log( $eid, 0, sprintf( __( 'membuat link undangan untuk peran %s', 'eventchecklist' ), $roles[ $role ] ) );
		ECL_Auth::back( self::members_url( $eid ) . '#links', __( 'Link undangan dibuat. Salin dan bagikan ke calon anggota.', 'eventchecklist' ), 'ok' );
	}

	/**
	 * Revoke an invite link.
	 */
	public static function invite_revoke() {
		global $wpdb;
		$eid = self::guard( 'ecl_invite_revoke' );
		$id  = isset( $_POST['invite_id'] ) ? absint( $_POST['invite_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$inv = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'invites' ) . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB
		if ( ! $inv || (int) $inv->event_id !== $eid || ! ECL_Access::can_manage_event( $eid ) ) {
			wp_die( esc_html__( 'Anda tidak memiliki izin untuk tindakan ini.', 'eventchecklist' ), 403 );
		}
		$wpdb->update( self::t( 'invites' ), array( 'revoked' => 1 ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
		ECL_Repo::log( $eid, 0, __( 'mencabut link undangan', 'eventchecklist' ) );
		ECL_Auth::back( self::members_url( $eid ) . '#links', __( 'Link undangan dicabut dan tidak bisa dipakai lagi.', 'eventchecklist' ), 'ok' );
	}

	/* --------------------------------------------------------- Join requests */

	/**
	 * Store a request (shared by registration and dashboard).
	 *
	 * @param int    $uid      User.
	 * @param int    $event_id Event.
	 * @param string $role     Role asked.
	 * @param string $message  Message.
	 * @return true|string True or error message.
	 */
	public static function create_request( $uid, $event_id, $role, $message ) {
		global $wpdb;
		$open = wp_list_pluck( self::open_events( $uid ), 'id' );
		if ( ! in_array( (string) $event_id, array_map( 'strval', $open ), true ) ) {
			return __( 'Event ini tidak menerima permintaan bergabung, atau Anda sudah menjadi anggotanya.', 'eventchecklist' );
		}
		if ( ! isset( self::request_roles()[ $role ] ) ) {
			$role = 'team';
		}
		if ( self::requests( array( 'event_id' => $event_id, 'user_id' => $uid, 'status' => 'pending' ) ) ) {
			return __( 'Permintaan Anda untuk event ini masih menunggu persetujuan.', 'eventchecklist' );
		}
		$message = substr( sanitize_textarea_field( $message ), 0, 500 );
		$wpdb->insert( // phpcs:ignore WordPress.DB
			self::t( 'requests' ),
			array(
				'event_id'   => (int) $event_id,
				'user_id'    => (int) $uid,
				'role'       => $role,
				'message'    => $message,
				'status'     => 'pending',
				'created_at' => current_time( 'mysql' ),
			)
		);
		$u = get_userdata( $uid );
		ECL_Repo::consent( $uid, $u->user_email, 'join_request', 'event_membership' );

		if ( ecl_opt( 'notify', 1 ) ) {
			$ev    = ECL_Repo::event( $event_id );
			$roles = ECL_Modules::event_roles();
			$body  = '<h2 style="margin:0 0 8px;font-size:20px">' . esc_html__( 'Permintaan bergabung baru', 'eventchecklist' ) . '</h2>'
				. '<p><strong>' . esc_html( $u->display_name ) . '</strong> ' . esc_html__( 'ingin bergabung ke', 'eventchecklist' ) . ' <strong>' . esc_html( $ev->title ) . '</strong> ' . esc_html__( 'sebagai', 'eventchecklist' ) . ' <strong>' . esc_html( $roles[ $role ] ) . '</strong>.</p>'
				. ( $message ? '<p style="padding:12px;background:#f1f5f9;border-radius:8px">' . nl2br( esc_html( $message ) ) . '</p>' : '' );
			foreach ( self::admin_emails( $event_id ) as $to ) {
				ECL_Notify::send( $to, __( 'Permintaan bergabung:', 'eventchecklist' ) . ' ' . $ev->title, $body, self::members_url( $event_id ) . '#requests', __( 'Tinjau permintaan', 'eventchecklist' ) );
			}
		}
		return true;
	}

	/**
	 * Pull a request out of a POST (registration form).
	 *
	 * @param int $uid User.
	 * @return true|string|null Null when nothing was asked.
	 */
	public static function request_from_post( $uid ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- caller verified.
		$eid = isset( $_POST['join_event'] ) ? absint( $_POST['join_event'] ) : 0;
		if ( ! $eid ) {
			return null;
		}
		$role = isset( $_POST['join_role'] ) ? sanitize_key( $_POST['join_role'] ) : 'team';
		$msg  = isset( $_POST['join_message'] ) ? wp_unslash( $_POST['join_message'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		// phpcs:enable
		return self::create_request( $uid, $eid, $role, $msg );
	}

	/**
	 * Dashboard "join an event" form.
	 */
	public static function join_request() {
		self::guard( 'ecl_join_request' );
		$res = self::request_from_post( get_current_user_id() );
		if ( true === $res ) {
			ECL_Auth::back( ECL_Frontend::url(), __( 'Permintaan terkirim. Admin event akan meninjau dan Anda menerima email setelah diputuskan.', 'eventchecklist' ), 'ok' );
		}
		ECL_Auth::back( ECL_Frontend::url(), $res ? $res : __( 'Pilih event yang ingin Anda ikuti.', 'eventchecklist' ) );
	}

	/**
	 * Withdraw own pending request.
	 */
	public static function request_cancel() {
		global $wpdb;
		self::guard( 'ecl_request_cancel' );
		$id = isset( $_POST['request_id'] ) ? absint( $_POST['request_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$wpdb->delete( self::t( 'requests' ), array( 'id' => $id, 'user_id' => get_current_user_id(), 'status' => 'pending' ) ); // phpcs:ignore WordPress.DB
		ECL_Auth::back( ECL_Frontend::url(), __( 'Permintaan dibatalkan.', 'eventchecklist' ), 'ok' );
	}

	/**
	 * Approve / reject.
	 */
	public static function request_decide() {
		global $wpdb;
		$eid = self::guard( 'ecl_request_decide' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in guard().
		$id  = isset( $_POST['request_id'] ) ? absint( $_POST['request_id'] ) : 0;
		$req = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'requests' ) . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB
		if ( ! $req || (int) $req->event_id !== $eid || ! ECL_Access::can_manage_event( $eid ) ) {
			wp_die( esc_html__( 'Anda tidak memiliki izin untuk tindakan ini.', 'eventchecklist' ), 403 );
		}
		$back = self::members_url( $eid ) . '#requests';
		if ( 'pending' !== $req->status ) {
			ECL_Auth::back( $back, __( 'Permintaan ini sudah diputuskan.', 'eventchecklist' ) );
		}
		$approve = isset( $_POST['decision'] ) && 'approve' === $_POST['decision'];
		$role    = isset( $_POST['role'] ) ? sanitize_key( $_POST['role'] ) : $req->role;
		$div     = isset( $_POST['division_id'] ) ? absint( $_POST['division_id'] ) : 0;
		// phpcs:enable
		if ( $approve && ! isset( self::link_roles()[ $role ] ) ) {
			ECL_Auth::back( $back, __( 'Peran tidak valid.', 'eventchecklist' ) );
		}
		$wpdb->update( // phpcs:ignore WordPress.DB
			self::t( 'requests' ),
			array(
				'status'     => $approve ? 'approved' : 'rejected',
				'role'       => $approve ? $role : $req->role,
				'decided_by' => get_current_user_id(),
				'decided_at' => current_time( 'mysql' ),
			),
			array( 'id' => $id )
		);
		$u     = get_userdata( $req->user_id );
		$ev    = ECL_Repo::event( $eid );
		$roles = ECL_Modules::event_roles();
		if ( $approve && $u ) {
			self::add_member( $eid, $u->ID, $role, $div );
		}
		$name = $u ? $u->display_name : '#' . $req->user_id;
		/* translators: 1 name */
		ECL_Repo::log( $eid, 0, sprintf( $approve ? __( 'menyetujui permintaan bergabung %s', 'eventchecklist' ) : __( 'menolak permintaan bergabung %s', 'eventchecklist' ), $name ) );

		if ( $u && ecl_opt( 'notify', 1 ) ) {
			if ( $approve ) {
				$body = '<h2 style="margin:0 0 8px;font-size:20px">' . esc_html__( 'Permintaan Anda disetujui', 'eventchecklist' ) . '</h2>'
					. '<p>' . esc_html__( 'Anda sekarang anggota', 'eventchecklist' ) . ' <strong>' . esc_html( $ev->title ) . '</strong> ' . esc_html__( 'sebagai', 'eventchecklist' ) . ' <strong>' . esc_html( $roles[ $role ] ) . '</strong>.</p>';
				ECL_Notify::send( $u->user_email, __( 'Bergabung ke', 'eventchecklist' ) . ' ' . $ev->title, $body, ECL_Frontend::url( array( 'ecl_event' => $eid ) ), __( 'Buka event', 'eventchecklist' ) );
			} else {
				$body = '<h2 style="margin:0 0 8px;font-size:20px">' . esc_html__( 'Permintaan bergabung belum disetujui', 'eventchecklist' ) . '</h2>'
					. '<p>' . esc_html__( 'Admin event', 'eventchecklist' ) . ' <strong>' . esc_html( $ev->title ) . '</strong> ' . esc_html__( 'belum dapat menerima permintaan Anda. Hubungi panitia bila ada pertanyaan.', 'eventchecklist' ) . '</p>';
				ECL_Notify::send( $u->user_email, __( 'Permintaan bergabung:', 'eventchecklist' ) . ' ' . $ev->title, $body );
			}
		}
		ECL_Auth::back( $back, $approve ? __( 'Disetujui. Anggota baru sudah ditambahkan.', 'eventchecklist' ) : __( 'Permintaan ditolak.', 'eventchecklist' ), 'ok' );
	}

	/**
	 * Remove an event's invites & requests (event deletion).
	 *
	 * @param int $event_id Event.
	 */
	public static function purge_event( $event_id ) {
		global $wpdb;
		$wpdb->delete( self::t( 'invites' ), array( 'event_id' => $event_id ) ); // phpcs:ignore WordPress.DB
		$wpdb->delete( self::t( 'requests' ), array( 'event_id' => $event_id ) ); // phpcs:ignore WordPress.DB
	}
}
