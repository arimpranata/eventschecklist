<?php
/**
 * Private file uploads with permission-checked download.
 *
 * Files are stored in uploads/ecl-private/{event}/ (direct web access denied) and served
 * through ?ecl_file=ID&_wpnonce=… only to users who can see the related item.
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Files.
 */
class ECL_Files {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_serve' ) );
	}

	/**
	 * Allowed mime types.
	 *
	 * @return array ext => mime
	 */
	public static function allowed_mimes() {
		$m = array(
			'jpg|jpeg' => 'image/jpeg',
			'png'      => 'image/png',
			'gif'      => 'image/gif',
			'webp'     => 'image/webp',
			'pdf'      => 'application/pdf',
			'doc'      => 'application/msword',
			'docx'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
			'xls'      => 'application/vnd.ms-excel',
			'xlsx'     => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
			'ppt'      => 'application/vnd.ms-powerpoint',
			'pptx'     => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
			'csv'      => 'text/csv',
			'txt'      => 'text/plain',
			'zip'      => 'application/zip',
			'mp4'      => 'video/mp4',
			'mp3'      => 'audio/mpeg',
			'ai'       => 'application/postscript',
			'eps'      => 'application/postscript',
			'psd'      => 'image/vnd.adobe.photoshop',
			'cdr'      => 'application/vnd.corel-draw',
		);
		return apply_filters( 'ecl_allowed_mimes', $m );
	}

	/**
	 * Max upload size in bytes.
	 *
	 * @return int
	 */
	public static function max_size() {
		$mb = (int) ecl_opt( 'max_upload_mb', 25 );
		return min( $mb * MB_IN_BYTES, wp_max_upload_size() );
	}

	/**
	 * Handle uploaded files from $_FILES[$field] for an item.
	 *
	 * @param object $item  Item.
	 * @param string $field Field name.
	 * @param string $label Label (draft/final/contract/...).
	 * @return array{0:int,1:array} count, errors.
	 */
	public static function handle_upload( $item, $field = 'ecl_files', $label = '' ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified by caller.
		if ( empty( $_FILES[ $field ] ) || empty( $_FILES[ $field ]['name'] ) ) {
			return array( 0, array() );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$files  = $_FILES[ $field ]; // phpcs:ignore WordPress.Security
		$count  = 0;
		$errors = array();
		$names  = (array) $files['name'];
		$base   = ECL_Install::protect_upload_dir() . '/' . (int) $item->event_id;
		wp_mkdir_p( $base );

		foreach ( $names as $i => $name ) {
			if ( '' === $name ) {
				continue;
			}
			$one = array(
				'name'     => is_array( $files['name'] ) ? $files['name'][ $i ] : $files['name'],
				'type'     => is_array( $files['type'] ) ? $files['type'][ $i ] : $files['type'],
				'tmp_name' => is_array( $files['tmp_name'] ) ? $files['tmp_name'][ $i ] : $files['tmp_name'],
				'error'    => is_array( $files['error'] ) ? $files['error'][ $i ] : $files['error'],
				'size'     => is_array( $files['size'] ) ? $files['size'][ $i ] : $files['size'],
			);
			if ( $one['size'] > self::max_size() ) {
				/* translators: %s file name */
				$errors[] = sprintf( __( '%s melebihi batas ukuran.', 'eventchecklist' ), $one['name'] );
				continue;
			}
			$check = wp_check_filetype_and_ext( $one['tmp_name'], $one['name'], self::allowed_mimes() );
			if ( empty( $check['ext'] ) ) {
				/* translators: %s file name */
				$errors[] = sprintf( __( 'Tipe file %s tidak diizinkan.', 'eventchecklist' ), $one['name'] );
				continue;
			}
			$filter = static function ( $dirs ) use ( $base, $item ) {
				$dirs['path']   = $base;
				$dirs['url']    = '';
				$dirs['subdir'] = '/ecl-private/' . (int) $item->event_id;
				return $dirs;
			};
			add_filter( 'upload_dir', $filter );
			$res = wp_handle_upload(
				$one,
				array(
					'test_form'                => false,
					'mimes'                    => self::allowed_mimes(),
					'unique_filename_callback' => static function ( $dir, $n, $ext ) {
						return wp_generate_password( 20, false ) . strtolower( $ext );
					},
				)
			);
			remove_filter( 'upload_dir', $filter );
			if ( isset( $res['error'] ) ) {
				$errors[] = $one['name'] . ': ' . $res['error'];
				continue;
			}
			ECL_Repo::add_file(
				array(
					'event_id' => (int) $item->event_id,
					'item_id'  => (int) $item->id,
					'user_id'  => get_current_user_id(),
					'name'     => sanitize_file_name( $one['name'] ),
					'path'     => (int) $item->event_id . '/' . basename( $res['file'] ),
					'mime'     => $res['type'],
					'size'     => (int) $one['size'],
					'label'    => sanitize_key( $label ),
				)
			);
			++$count;
		}
		return array( $count, $errors );
	}

	/**
	 * Absolute path of file row.
	 *
	 * @param object $f File row.
	 * @return string
	 */
	public static function path( $f ) {
		return ECL_Install::protect_upload_dir() . '/' . ltrim( str_replace( '..', '', $f->path ), '/' );
	}

	/**
	 * Delete file and row.
	 *
	 * @param object $f File row.
	 */
	public static function delete( $f ) {
		$p = self::path( $f );
		if ( file_exists( $p ) ) {
			wp_delete_file( $p );
		}
		ECL_Repo::delete_file_row( $f->id );
	}

	/**
	 * Download/preview URL.
	 *
	 * @param object $f      File.
	 * @param bool   $inline Inline (preview images).
	 * @return string
	 */
	public static function url( $f, $inline = false ) {
		$args = array(
			'ecl_file' => (int) $f->id,
			'_wpnonce' => wp_create_nonce( 'ecl_file_' . $f->id ),
		);
		if ( $inline ) {
			$args['inline'] = 1;
		}
		return add_query_arg( $args, home_url( '/' ) );
	}

	/**
	 * Is image?
	 *
	 * @param object $f File.
	 * @return bool
	 */
	public static function is_image( $f ) {
		return in_array( $f->mime, array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp' ), true );
	}

	/**
	 * Human size.
	 *
	 * @param int $b Bytes.
	 * @return string
	 */
	public static function size( $b ) {
		return size_format( (int) $b, 1 );
	}

	/**
	 * Serve file when requested.
	 */
	public static function maybe_serve() {
		if ( empty( $_GET['ecl_file'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$id = absint( $_GET['ecl_file'] ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! is_user_logged_in() || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'ecl_file_' . $id ) ) {
			wp_die( esc_html__( 'Tautan tidak valid atau sesi berakhir.', 'eventchecklist' ), 403 );
		}
		$f    = ECL_Repo::file( $id );
		$item = $f ? ECL_Repo::item( $f->item_id ) : null;
		if ( ! $f || ! $item || ! ECL_Access::can_view_item( $item ) ) {
			wp_die( esc_html__( 'Anda tidak memiliki akses ke file ini.', 'eventchecklist' ), 403 );
		}
		$path = self::path( $f );
		if ( ! file_exists( $path ) ) {
			wp_die( esc_html__( 'File tidak ditemukan.', 'eventchecklist' ), 404 );
		}
		$inline = ! empty( $_GET['inline'] ) && self::is_image( $f ); // phpcs:ignore WordPress.Security.NonceVerification
		nocache_headers();
		header( 'Content-Type: ' . $f->mime );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Disposition: ' . ( $inline ? 'inline' : 'attachment' ) . '; filename="' . rawurlencode( $f->name ) . '"' );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
}
