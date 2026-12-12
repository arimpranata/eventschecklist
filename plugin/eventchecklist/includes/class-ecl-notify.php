<?php
/**
 * Email notifications: assignment, comments, invitations, daily deadline digest.
 * Emails carry only titles & links — no personal/financial details (UU PDP Pasal 36).
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Notifications.
 */
class ECL_Notify {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'ecl_daily_reminders', array( __CLASS__, 'daily_digest' ) );
	}

	/**
	 * Enabled?
	 *
	 * @return bool
	 */
	private static function on() {
		return (bool) ecl_opt( 'notify', 1 );
	}

	/**
	 * Send HTML email.
	 *
	 * @param string $to      Email.
	 * @param string $subject Subject.
	 * @param string $body    HTML body (already escaped).
	 * @param string $cta     Button URL.
	 * @param string $cta_txt Button label.
	 */
	public static function send( $to, $subject, $body, $cta = '', $cta_txt = '' ) {
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$html = '<div style="font-family:Segoe UI,Arial,sans-serif;max-width:560px;margin:auto;padding:24px;color:#0f172a">'
			. '<p style="font-size:13px;color:#64748b;margin:0 0 16px">' . esc_html( $site ) . ' · Event Checklist</p>'
			. $body
			. ( $cta ? '<p style="margin:24px 0"><a href="' . esc_url( $cta ) . '" style="background:#6029fc;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;font-weight:600">' . esc_html( $cta_txt ) . '</a></p>' : '' )
			. '<p style="font-size:12px;color:#94a3b8;margin-top:32px">' . esc_html__( 'Anda menerima email ini karena terdaftar sebagai anggota tim event. Atur notifikasi di profil atau hubungi admin event.', 'eventchecklist' ) . '</p></div>';
		wp_mail( $to, '[' . $site . '] ' . $subject, $html, array( 'Content-Type: text/html; charset=UTF-8' ) );
	}

	/**
	 * User opted out?
	 *
	 * @param int $user_id User.
	 * @return bool
	 */
	private static function muted( $user_id ) {
		return (bool) get_user_meta( $user_id, 'ecl_mute_email', true );
	}

	/**
	 * Assignment email.
	 *
	 * @param int $item_id Item.
	 */
	public static function assigned( $item_id ) {
		$item = ECL_Repo::item( $item_id );
		if ( ! self::on() || ! $item || ! $item->assignee_id || (int) $item->assignee_id === get_current_user_id() || self::muted( $item->assignee_id ) ) {
			return;
		}
		$u   = get_userdata( $item->assignee_id );
		$ev  = ECL_Repo::event( $item->event_id );
		$def = ECL_Modules::get( $item->module );
		if ( ! $u || ! $ev || ! $def ) {
			return;
		}
		$body = '<h2 style="margin:0 0 8px;font-size:20px">' . esc_html__( 'Tugas baru untuk Anda', 'eventchecklist' ) . '</h2>'
			. '<p><strong>' . esc_html( $item->title ) . '</strong><br>' . esc_html( $def['label'] ) . ' · ' . esc_html( $ev->title ) . '</p>'
			. ( $item->deadline ? '<p>' . esc_html__( 'Deadline:', 'eventchecklist' ) . ' <strong>' . esc_html( ecl_date( $item->deadline ) ) . '</strong></p>' : '' );
		self::send( $u->user_email, __( 'Tugas baru:', 'eventchecklist' ) . ' ' . $item->title, $body, ECL_Frontend::url( array( 'ecl_event' => $item->event_id, 'ecl_module' => $item->module, 'ecl_item' => $item->id ) ), __( 'Buka tugas', 'eventchecklist' ) );
	}

	/**
	 * Comment notification to assignee & creator.
	 *
	 * @param object $item Item.
	 * @param string $msg  Comment.
	 */
	public static function commented( $item, $msg ) {
		if ( ! self::on() ) {
			return;
		}
		$to = array_unique( array_filter( array( (int) $item->assignee_id, (int) $item->created_by ) ) );
		foreach ( $to as $uid ) {
			if ( $uid === get_current_user_id() || self::muted( $uid ) ) {
				continue;
			}
			$u = get_userdata( $uid );
			if ( ! $u ) {
				continue;
			}
			$body = '<p><strong>' . esc_html( wp_get_current_user()->display_name ) . '</strong> ' . esc_html__( 'menulis komentar pada', 'eventchecklist' ) . ' <strong>' . esc_html( $item->title ) . '</strong>:</p>'
				. '<blockquote style="border-left:3px solid #e2e8f0;margin:0;padding:4px 12px;color:#334155">' . esc_html( wp_trim_words( $msg, 40 ) ) . '</blockquote>';
			self::send( $u->user_email, __( 'Komentar baru:', 'eventchecklist' ) . ' ' . $item->title, $body, ECL_Frontend::url( array( 'ecl_event' => $item->event_id, 'ecl_module' => $item->module, 'ecl_item' => $item->id ) ), __( 'Lihat diskusi', 'eventchecklist' ) );
		}
	}

	/**
	 * Invitation email.
	 *
	 * @param int    $event_id Event.
	 * @param string $email    Email.
	 * @param string $role     Role.
	 * @param bool   $exists   User exists.
	 */
	public static function invited( $event_id, $email, $role, $exists ) {
		if ( ! self::on() ) {
			return;
		}
		$ev    = ECL_Repo::event( $event_id );
		$roles = ECL_Modules::event_roles();
		if ( ! $ev ) {
			return;
		}
		$body = '<h2 style="margin:0 0 8px;font-size:20px">' . esc_html__( 'Anda diundang ke tim event', 'eventchecklist' ) . '</h2>'
			. '<p>' . esc_html( wp_get_current_user()->display_name ) . ' ' . esc_html__( 'menambahkan Anda ke', 'eventchecklist' ) . ' <strong>' . esc_html( $ev->title ) . '</strong> ' . esc_html__( 'sebagai', 'eventchecklist' ) . ' <strong>' . esc_html( isset( $roles[ $role ] ) ? $roles[ $role ] : $role ) . '</strong>.</p>'
			. ( $exists ? '' : '<p>' . esc_html__( 'Buat akun dengan email ini (atau masuk dengan Google memakai email yang sama) untuk bergabung.', 'eventchecklist' ) . '</p>' );
		self::send( $email, __( 'Undangan tim:', 'eventchecklist' ) . ' ' . $ev->title, $body, $exists ? ECL_Frontend::url( array( 'ecl_event' => $event_id ) ) : ECL_Auth::page_url( 'register' ), $exists ? __( 'Buka event', 'eventchecklist' ) : __( 'Daftar sekarang', 'eventchecklist' ) );
	}

	/**
	 * Daily digest: due in N days & overdue, per assignee.
	 */
	public static function daily_digest() {
		if ( ! self::on() ) {
			return;
		}
		global $wpdb;
		$days  = max( 1, (int) ecl_opt( 'reminder_days', 3 ) );
		$today = ecl_today();
		$until = gmdate( 'Y-m-d', strtotime( $today . ' +' . $days . ' days' ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . ECL_Install::table( 'items' ) . ' WHERE assignee_id > 0 AND deadline IS NOT NULL AND deadline <= %s', $until ) ); // phpcs:ignore WordPress.DB
		$by    = array();
		foreach ( $rows as $r ) {
			$r->meta = array();
			if ( ECL_Modules::is_done( $r ) || ! ECL_Modules::counts_progress( $r->module ) || ECL_Demo::is_demo( $r->event_id ) ) {
				continue;
			}
			$by[ (int) $r->assignee_id ][] = $r;
		}
		foreach ( $by as $uid => $items ) {
			$u = get_userdata( $uid );
			if ( ! $u || self::muted( $uid ) ) {
				continue;
			}
			$li = '';
			foreach ( $items as $it ) {
				$late = $it->deadline < $today;
				$li  .= '<li style="margin:6px 0"><a href="' . esc_url( ECL_Frontend::url( array( 'ecl_event' => $it->event_id, 'ecl_module' => $it->module, 'ecl_item' => $it->id ) ) ) . '">' . esc_html( $it->title ) . '</a> — '
					. '<span style="color:' . ( $late ? '#dc2626' : '#b45309' ) . '">' . esc_html( ( $late ? __( 'terlambat sejak ', 'eventchecklist' ) : __( 'deadline ', 'eventchecklist' ) ) . ecl_date( $it->deadline ) ) . '</span></li>';
			}
			$body = '<h2 style="margin:0 0 8px;font-size:20px">' . esc_html__( 'Pengingat deadline', 'eventchecklist' ) . '</h2><ul style="padding-left:18px">' . $li . '</ul>';
			/* translators: %d count */
			self::send( $u->user_email, sprintf( __( '%d tugas mendekati/lewat deadline', 'eventchecklist' ), count( $items ) ), $body, ECL_Frontend::url(), __( 'Buka dashboard', 'eventchecklist' ) );
		}
	}
}
