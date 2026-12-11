<?php
/**
 * Form handlers (admin-post.php) for events, members, items, files, comments, export.
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Actions.
 */
class ECL_Actions {

	/**
	 * Hooks.
	 */
	public static function init() {
		$actions = array( 'save_event', 'delete_event', 'save_member', 'delete_member', 'save_item', 'delete_item', 'upload', 'delete_file', 'comment', 'export_csv', 'bulk_status' );
		foreach ( $actions as $a ) {
			add_action( 'admin_post_ecl_' . $a, array( __CLASS__, $a ) );
		}
	}

	/**
	 * Verify nonce & login, else die.
	 *
	 * @param string $action Nonce action.
	 */
	private static function verify( $action ) {
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( ECL_Auth::page_url( 'login' ) );
			exit;
		}
		$n = isset( $_REQUEST['_ecl_nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['_ecl_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $n, $action ) ) {
			wp_die( esc_html__( 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.', 'eventchecklist' ), 403 );
		}
	}

	/**
	 * Deny.
	 */
	private static function deny() {
		wp_die( esc_html__( 'Anda tidak memiliki izin untuk tindakan ini.', 'eventchecklist' ), 403 );
	}

	/**
	 * POST value.
	 *
	 * @param string $k Key.
	 * @param mixed  $d Default.
	 * @return mixed
	 */
	private static function p( $k, $d = '' ) {
		return isset( $_POST[ $k ] ) ? wp_unslash( $_POST[ $k ] ) : $d; // phpcs:ignore WordPress.Security
	}

	/**
	 * Sanitize date.
	 *
	 * @param string $v Value.
	 * @return string|null
	 */
	private static function date( $v ) {
		$v = sanitize_text_field( (string) $v );
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : null;
	}

	/**
	 * Sanitize money "1.500.000" / "1500000,50".
	 *
	 * @param string $v Value.
	 * @return float
	 */
	private static function money( $v ) {
		$v = preg_replace( '/[^0-9,\.]/', '', (string) $v );
		if ( preg_match( '/,\d{1,2}$/', $v ) ) {
			$v = str_replace( array( '.', ',' ), array( '', '.' ), $v );
		} else {
			$v = str_replace( array( '.', ',' ), '', $v );
		}
		return round( (float) $v, 2 );
	}

	/* ------------------------------------------------------------------ Events */

	/**
	 * Save event.
	 */
	public static function save_event() {
		self::verify( 'ecl_save_event' );
		$id = absint( self::p( 'event_id', 0 ) );
		if ( $id ? ! ECL_Access::can_manage_event( $id ) : ! ECL_Access::can_create_event() ) {
			self::deny();
		}
		$status = sanitize_key( self::p( 'status', 'planning' ) );
		$color  = sanitize_hex_color( self::p( 'color', '#6029fc' ) );
		$data   = array(
			'title'       => sanitize_text_field( self::p( 'title' ) ),
			'description' => wp_kses_post( self::p( 'description' ) ),
			'venue'       => sanitize_text_field( self::p( 'venue' ) ),
			'start_date'  => self::date( self::p( 'start_date' ) ),
			'end_date'    => self::date( self::p( 'end_date' ) ),
			'status'      => array_key_exists( $status, ECL_Modules::event_statuses() ) ? $status : 'planning',
			'color'       => $color ? $color : '#6029fc',
			'allow_requests' => self::p( 'allow_requests' ) ? 1 : 0,
		);
		if ( '' === $data['title'] ) {
			ECL_Auth::back( wp_get_referer() ? wp_get_referer() : ECL_Frontend::url(), __( 'Nama event wajib diisi.', 'eventchecklist' ) );
		}
		if ( ! $id ) {
			$data['owner_id'] = get_current_user_id();
		}
		$new_id = ECL_Repo::save_event( $data, $id );
		if ( ! $id ) {
			ECL_Repo::save_member(
				array(
					'event_id' => $new_id,
					'user_id'  => get_current_user_id(),
					'email'    => strtolower( wp_get_current_user()->user_email ),
					'role'     => 'admin',
				)
			);
			ECL_Access::flush();
			if ( self::p( 'template' ) ) {
				ECL_Templates_Seed::seed( $new_id, $data['start_date'] );
			}
			ECL_Repo::log( $new_id, 0, __( 'membuat event', 'eventchecklist' ) );
		} else {
			ECL_Repo::log( $id, 0, __( 'memperbarui detail event', 'eventchecklist' ) );
		}
		ECL_Auth::back( ECL_Frontend::url( array( 'ecl_event' => $new_id ) ), __( 'Event tersimpan.', 'eventchecklist' ), 'ok' );
	}

	/**
	 * Delete event.
	 */
	public static function delete_event() {
		self::verify( 'ecl_delete_event' );
		$id = absint( self::p( 'event_id', 0 ) );
		if ( ! $id || ! ECL_Access::can_manage_event( $id ) ) {
			self::deny();
		}
		$ev = ECL_Repo::event( $id );
		if ( ! current_user_can( 'ecl_manage_all' ) && ( ! $ev || (int) $ev->owner_id !== get_current_user_id() ) ) {
			self::deny();
		}
		ECL_Repo::delete_event( $id );
		ECL_Auth::back( ECL_Frontend::url(), __( 'Event dihapus.', 'eventchecklist' ), 'ok' );
	}

	/* ----------------------------------------------------------------- Members */

	/**
	 * Add / update member.
	 */
	public static function save_member() {
		self::verify( 'ecl_save_member' );
		$event_id = absint( self::p( 'event_id', 0 ) );
		if ( ! ECL_Access::can_manage_event( $event_id ) ) {
			self::deny();
		}
		$back      = ECL_Frontend::url( array( 'ecl_event' => $event_id, 'ecl_view' => 'members' ) );
		$member_id = absint( self::p( 'member_id', 0 ) );
		$role      = sanitize_key( self::p( 'role', 'viewer' ) );
		if ( ! array_key_exists( $role, ECL_Access::grantable_roles( $event_id ) ) ) {
			ECL_Auth::back( $back, __( 'Peran tidak valid.', 'eventchecklist' ) );
		}
		$data = array(
			'role'        => $role,
			'division_id' => absint( self::p( 'division_id', 0 ) ),
			'vendor_id'   => 'vendor' === $role ? absint( self::p( 'vendor_id', 0 ) ) : 0,
			'position'    => sanitize_text_field( self::p( 'position' ) ),
		);
		if ( $member_id ) {
			$m = ECL_Repo::member_by_id( $member_id );
			if ( ! $m || (int) $m->event_id !== $event_id ) {
				self::deny();
			}
			ECL_Repo::save_member( $data, $member_id );
			$uid = (int) $m->user_id;
		} else {
			$email = sanitize_email( self::p( 'email' ) );
			if ( ! is_email( $email ) ) {
				ECL_Auth::back( $back, __( 'Email tidak valid.', 'eventchecklist' ) );
			}
			$u   = get_user_by( 'email', $email );
			$uid = $u ? (int) $u->ID : 0;
			if ( $uid && ECL_Repo::member( $event_id, $uid ) ) {
				ECL_Auth::back( $back, __( 'Pengguna sudah menjadi anggota event ini.', 'eventchecklist' ) );
			}
			$data['event_id'] = $event_id;
			$data['user_id']  = $uid;
			$data['email']    = strtolower( $email );
			ECL_Repo::save_member( $data );
			ECL_Notify::invited( $event_id, $email, $role, (bool) $uid );
		}
		// Team-level event roles require at least the global "Team Event" role.
		ECL_Join::ensure_global_role( $uid, $role );
		ECL_Access::flush();
		ECL_Repo::log( $event_id, 0, __( 'memperbarui anggota tim', 'eventchecklist' ) );
		ECL_Auth::back( $back, __( 'Anggota tersimpan.', 'eventchecklist' ), 'ok' );
	}

	/**
	 * Remove member.
	 */
	public static function delete_member() {
		self::verify( 'ecl_delete_member' );
		$m = ECL_Repo::member_by_id( absint( self::p( 'member_id', 0 ) ) );
		if ( ! $m || ! ECL_Access::can_manage_event( $m->event_id ) ) {
			self::deny();
		}
		if ( 'chair' === $m->role && ! in_array( ECL_Access::role( $m->event_id ), array( 'superadmin', 'chair' ), true ) ) {
			self::deny();
		}
		ECL_Repo::delete_member( $m->id );
		ECL_Auth::back( ECL_Frontend::url( array( 'ecl_event' => $m->event_id, 'ecl_view' => 'members' ) ), __( 'Anggota dihapus dari event.', 'eventchecklist' ), 'ok' );
	}

	/* ------------------------------------------------------------------- Items */

	/**
	 * Create / update item.
	 */
	public static function save_item() {
		self::verify( 'ecl_save_item' );
		$item_id  = absint( self::p( 'item_id', 0 ) );
		$event_id = absint( self::p( 'event_id', 0 ) );
		$module   = sanitize_key( self::p( 'module' ) );
		$old      = null;

		if ( $item_id ) {
			$old = ECL_Repo::item( $item_id );
			if ( ! $old ) {
				self::deny();
			}
			$event_id = (int) $old->event_id;
			$module   = $old->module;
		}
		$def = ECL_Modules::get( $module );
		if ( ! $def ) {
			self::deny();
		}
		$full = $old ? ECL_Access::can_edit_item( $old ) : ECL_Access::can_create( $event_id, $module );
		$lite = $old && ECL_Access::can_update_item( $old );
		if ( ! $full && ! $lite ) {
			self::deny();
		}

		$data = array();
		$meta = $old ? $old->meta : array();
		$back = ECL_Frontend::url( array( 'ecl_event' => $event_id, 'ecl_module' => $module ) );

		if ( $full ) {
			$divisions = ECL_Repo::options( $event_id, 'division' );
			$vendors   = ECL_Repo::options( $event_id, 'vendor' );
			$users     = ECL_Repo::member_users( $event_id );
			foreach ( $def['fields'] as $key => $f ) {
				$raw = self::p( 'f_' . $key, '' );
				switch ( $f['type'] ) {
					case 'textarea':
						$val = sanitize_textarea_field( $raw );
						break;
					case 'number':
						$val = '' === $raw ? '' : (float) $raw;
						break;
					case 'money':
						$val = '' === $raw ? 0 : self::money( $raw );
						break;
					case 'progress':
						$val = max( 0, min( 100, (int) $raw ) );
						break;
					case 'date':
						$val = self::date( $raw );
						break;
					case 'url':
						$val = esc_url_raw( $raw );
						break;
					case 'email':
						$val = sanitize_email( $raw );
						break;
					case 'color':
						$val = sanitize_hex_color( $raw );
						$val = $val ? $val : '';
						break;
					case 'select':
						$val = array_key_exists( $raw, $f['options'] ) ? $raw : '';
						break;
					case 'priority':
						$val = array_key_exists( $raw, ECL_Modules::priorities() ) ? $raw : 'medium';
						break;
					case 'division':
						$val = isset( $divisions[ (int) $raw ] ) ? (int) $raw : 0;
						break;
					case 'vendor':
						$val = isset( $vendors[ (int) $raw ] ) ? (int) $raw : 0;
						break;
					case 'user':
						$val = isset( $users[ (int) $raw ] ) ? (int) $raw : 0;
						break;
					default:
						$val = sanitize_text_field( $raw );
				}
				if ( ! empty( $f['req'] ) && ( '' === $val || null === $val ) ) {
					/* translators: %s field label */
					ECL_Auth::back( wp_get_referer() ? wp_get_referer() : $back, sprintf( __( '%s wajib diisi.', 'eventchecklist' ), $f['label'] ) );
				}
				if ( ! empty( $f['col'] ) ) {
					$data[ $key ] = $val;
				} else {
					$meta[ $key ] = $val;
				}
			}
			// RAB: total = volume × harga satuan if left empty.
			if ( 'budget' === $module && empty( $data['amount_plan'] ) && ! empty( $meta['qty'] ) && ! empty( $meta['unit_price'] ) ) {
				$data['amount_plan'] = round( (float) $meta['qty'] * (float) $meta['unit_price'], 2 );
			}
			$data['meta'] = $meta;
		} elseif ( isset( $def['fields']['progress'] ) && '' !== self::p( 'f_progress', '' ) ) {
			$data['progress'] = max( 0, min( 100, (int) self::p( 'f_progress' ) ) );
		}

		// Status (with approval rules).
		$status = sanitize_key( self::p( 'status', '' ) );
		if ( $status && isset( $def['statuses'][ $status ] ) ) {
			if ( $old ? ECL_Access::can_set_status( $old, $status ) : ( ! in_array( $status, isset( $def['approval'] ) ? $def['approval'] : array(), true ) || ECL_Access::level( $event_id ) >= ECL_Access::LEVEL['admin'] ) ) {
				$data['status'] = $status;
			} elseif ( ! $old ) {
				$data['status'] = ECL_Modules::default_status( $module );
			}
		} elseif ( ! $old ) {
			$data['status'] = ECL_Modules::default_status( $module );
		}

		if ( $old ) {
			ECL_Repo::save_item( $data, $item_id );
			$changes = array();
			if ( isset( $data['status'] ) && $data['status'] !== $old->status ) {
				$changes[] = sprintf(
					/* translators: 1 old status 2 new status */
					__( 'status %1$s → %2$s', 'eventchecklist' ),
					ECL_Modules::status( $module, $old->status )['label'],
					ECL_Modules::status( $module, $data['status'] )['label']
				);
			}
			if ( isset( $data['progress'] ) && (int) $data['progress'] !== (int) $old->progress ) {
				/* translators: %d percent */
				$changes[] = sprintf( __( 'progress %d%%', 'eventchecklist' ), (int) $data['progress'] );
			}
			ECL_Repo::log( $event_id, $item_id, $changes ? __( 'mengubah', 'eventchecklist' ) . ' ' . implode( ', ', $changes ) : __( 'memperbarui data', 'eventchecklist' ) );
			if ( ! empty( $data['assignee_id'] ) && (int) $data['assignee_id'] !== (int) $old->assignee_id ) {
				ECL_Notify::assigned( $item_id );
			}
		} else {
			$data['event_id']   = $event_id;
			$data['module']     = $module;
			$data['created_by'] = get_current_user_id();
			$item_id            = ECL_Repo::save_item( $data );
			ECL_Repo::log( $event_id, $item_id, __( 'menambahkan', 'eventchecklist' ) . ' ' . $def['singular'] );
			if ( ! empty( $data['assignee_id'] ) ) {
				ECL_Notify::assigned( $item_id );
			}
		}

		// Uploads.
		$item = ECL_Repo::item( $item_id );
		list( $n, $errors ) = ECL_Files::handle_upload( $item, 'ecl_files', sanitize_key( self::p( 'file_label', '' ) ) );
		if ( $n ) {
			/* translators: %d count */
			ECL_Repo::log( $event_id, $item_id, sprintf( _n( 'mengunggah %d file', 'mengunggah %d file', $n, 'eventchecklist' ), $n ) );
		}
		$errors = array_merge( $errors, self::save_links( $item ) );
		$url = ECL_Frontend::url( array( 'ecl_event' => $event_id, 'ecl_module' => $module, 'ecl_item' => $item_id ) );
		if ( $errors ) {
			ECL_Auth::back( $url, implode( ' ', $errors ) );
		}
		ECL_Auth::back( $url, __( 'Data tersimpan.', 'eventchecklist' ), 'ok' );
	}

	/**
	 * Delete item.
	 */
	public static function delete_item() {
		self::verify( 'ecl_delete_item' );
		$item = ECL_Repo::item( absint( self::p( 'item_id', 0 ) ) );
		if ( ! $item || ! ECL_Access::can_delete_item( $item ) ) {
			self::deny();
		}
		ECL_Repo::delete_item( $item->id );
		ECL_Repo::log( $item->event_id, 0, __( 'menghapus', 'eventchecklist' ) . ' "' . $item->title . '"' );
		ECL_Auth::back( ECL_Frontend::url( array( 'ecl_event' => $item->event_id, 'ecl_module' => $item->module ) ), __( 'Data dihapus.', 'eventchecklist' ), 'ok' );
	}

	/**
	 * Upload files to item.
	 */
	public static function upload() {
		self::verify( 'ecl_upload' );
		$item = ECL_Repo::item( absint( self::p( 'item_id', 0 ) ) );
		if ( ! $item || ! ECL_Access::can_update_item( $item ) ) {
			self::deny();
		}
		$has_files = ! empty( $_FILES['ecl_files']['name'][0] ); // phpcs:ignore WordPress.Security.NonceVerification
		$n         = 0;
		$errors    = array();
		if ( $has_files ) {
			list( $n, $errors ) = ECL_Files::handle_upload( $item, 'ecl_files', sanitize_key( self::p( 'file_label', '' ) ) );
			if ( $n ) {
				/* translators: %d count */
				ECL_Repo::log( $item->event_id, $item->id, sprintf( _n( 'mengunggah %d file', 'mengunggah %d file', $n, 'eventchecklist' ), $n ) );
			}
		}
		$before = count( $errors );
		$errors = array_merge( $errors, self::save_links( $item ) );
		$links  = '' !== trim( (string) self::p( 'link_url' ) ) && count( $errors ) === $before;
		$url    = ECL_Frontend::url( array( 'ecl_event' => $item->event_id, 'ecl_module' => $item->module, 'ecl_item' => $item->id ) );
		if ( ! $has_files && '' === trim( (string) self::p( 'link_url' ) ) ) {
			ECL_Auth::back( $url, __( 'Pilih file atau isi link terlebih dahulu.', 'eventchecklist' ) );
		}
		$ok = $links && ! $n ? __( 'Link tersimpan.', 'eventchecklist' ) : ( $links ? __( 'File dan link tersimpan.', 'eventchecklist' ) : __( 'File terunggah.', 'eventchecklist' ) );
		ECL_Auth::back( $url, $errors ? implode( ' ', $errors ) : $ok, $errors ? 'error' : 'ok' );
	}

	/**
	 * Save the optional link fields of a form.
	 *
	 * @param object $item Item.
	 * @return array Errors.
	 */
	private static function save_links( $item ) {
		$link = trim( (string) self::p( 'link_url' ) );
		if ( '' === $link ) {
			return array();
		}
		$res = ECL_Files::add_link( $item, $link, self::p( 'link_name' ), sanitize_key( self::p( 'link_label', self::p( 'file_label', '' ) ) ) );
		if ( true !== $res ) {
			return array( $res );
		}
		$p = ECL_Files::provider( $link );
		/* translators: %s provider */
		ECL_Repo::log( $item->event_id, $item->id, sprintf( __( 'menambahkan link %s', 'eventchecklist' ), $p['label'] ) );
		return array();
	}

	/**
	 * Delete file.
	 */
	public static function delete_file() {
		self::verify( 'ecl_delete_file' );
		$f    = ECL_Repo::file( absint( self::p( 'file_id', 0 ) ) );
		$item = $f ? ECL_Repo::item( $f->item_id ) : null;
		if ( ! $f || ! $item || ! ( ECL_Access::can_edit_item( $item ) || ( (int) $f->user_id === get_current_user_id() && ECL_Access::can_update_item( $item ) ) ) ) {
			self::deny();
		}
		$is_link = ECL_Files::is_link( $f );
		ECL_Files::delete( $f );
		ECL_Repo::log( $item->event_id, $item->id, ( $is_link ? __( 'menghapus link', 'eventchecklist' ) : __( 'menghapus file', 'eventchecklist' ) ) . ' ' . $f->name );
		ECL_Auth::back( ECL_Frontend::url( array( 'ecl_event' => $item->event_id, 'ecl_module' => $item->module, 'ecl_item' => $item->id ) ), $is_link ? __( 'Link dihapus.', 'eventchecklist' ) : __( 'File dihapus.', 'eventchecklist' ), 'ok' );
	}

	/**
	 * Add comment.
	 */
	public static function comment() {
		self::verify( 'ecl_comment' );
		$item = ECL_Repo::item( absint( self::p( 'item_id', 0 ) ) );
		if ( ! $item || ! ECL_Access::can_view_item( $item ) || ECL_Access::level( $item->event_id ) < ECL_Access::LEVEL['vendor'] ) {
			self::deny();
		}
		$msg = sanitize_textarea_field( self::p( 'message' ) );
		if ( $msg ) {
			ECL_Repo::log( $item->event_id, $item->id, $msg, 'comment' );
			ECL_Notify::commented( $item, $msg );
		}
		ECL_Auth::back( ECL_Frontend::url( array( 'ecl_event' => $item->event_id, 'ecl_module' => $item->module, 'ecl_item' => $item->id ) ) . '#ecl-activity' );
	}

	/**
	 * Bulk status change.
	 */
	public static function bulk_status() {
		self::verify( 'ecl_bulk_status' );
		$ids    = array_map( 'absint', (array) self::p( 'ids', array() ) );
		$status = sanitize_key( self::p( 'bulk_status' ) );
		$back   = wp_get_referer() ? wp_get_referer() : ECL_Frontend::url();
		$n      = 0;
		foreach ( $ids as $id ) {
			$item = ECL_Repo::item( $id );
			if ( $item && ECL_Access::can_set_status( $item, $status ) ) {
				ECL_Repo::save_item( array( 'status' => $status ), $id );
				ECL_Repo::log( $item->event_id, $id, __( 'mengubah status menjadi', 'eventchecklist' ) . ' ' . ECL_Modules::status( $item->module, $status )['label'] );
				++$n;
			}
		}
		/* translators: %d count */
		ECL_Auth::back( $back, sprintf( __( '%d data diperbarui.', 'eventchecklist' ), $n ), 'ok' );
	}

	/**
	 * CSV export of module / all modules (Excel-friendly).
	 */
	public static function export_csv() {
		self::verify( 'ecl_export' );
		$event_id = absint( isset( $_GET['event_id'] ) ? $_GET['event_id'] : 0 ); // phpcs:ignore WordPress.Security.NonceVerification
		$module   = isset( $_GET['module'] ) ? sanitize_key( $_GET['module'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$division = isset( $_GET['division'] ) ? absint( $_GET['division'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$ev       = ECL_Repo::event( $event_id );
		if ( ! $ev || ! ECL_Access::can_view_event( $event_id ) ) {
			self::deny();
		}
		if ( $division && ! ECL_Access::can_view_report( $event_id, 'division', $division ) ) {
			self::deny();
		}
		$mods = $module ? array( $module ) : array_keys( ECL_Modules::all() );
		$divs = ECL_Repo::options( $event_id, 'division' );
		$vens = ECL_Repo::options( $event_id, 'vendor' );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $ev->title . ( $module ? '-' . $module : '' ) . '-' . ecl_today() ) . '.csv"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- BOM for Excel.
		fputcsv( $out, array( 'Modul', 'Judul', 'Status', 'Progress %', 'Prioritas', 'Divisi', 'Vendor', 'PIC', 'Mulai', 'Deadline', 'Target', 'Rencana (Rp)', 'Realisasi (Rp)', 'Detail', 'Diperbarui' ), ';' );
		foreach ( $mods as $mk ) {
			$def = ECL_Modules::get( $mk );
			if ( ! $def || ! ECL_Access::can_view_module( $event_id, $mk ) ) {
				continue;
			}
			$args = ECL_Access::scope_query( $event_id, $mk, array( 'event_id' => $event_id, 'module' => $mk ) );
			if ( $division ) {
				$args['division_id'] = $division;
			}
			foreach ( ECL_Repo::items( $args ) as $it ) {
				$detail = array();
				foreach ( $it->meta as $k => $v ) {
					if ( '' !== $v && null !== $v && isset( $def['fields'][ $k ] ) ) {
						$f        = $def['fields'][ $k ];
						$v        = ( 'select' === $f['type'] && isset( $f['options'][ $v ] ) ) ? $f['options'][ $v ] : $v;
						$detail[] = $f['label'] . ': ' . $v;
					}
				}
				$p = ECL_Modules::item_progress( $it );
				fputcsv(
					$out,
					array(
						$def['label'],
						$it->title,
						ECL_Modules::status( $mk, $it->status )['label'],
						null === $p ? '' : $p,
						$it->priority,
						isset( $divs[ $it->division_id ] ) ? $divs[ $it->division_id ] : '',
						isset( $vens[ $it->vendor_id ] ) ? $vens[ $it->vendor_id ] : '',
						$it->assignee_id ? ecl_user_name( $it->assignee_id ) : '',
						$it->start_date,
						$it->deadline,
						$it->target,
						$it->amount_plan,
						$it->amount_actual,
						implode( ' | ', $detail ),
						$it->updated_at,
					),
					';'
				);
			}
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
}
