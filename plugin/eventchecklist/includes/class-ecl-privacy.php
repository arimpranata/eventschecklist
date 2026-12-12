<?php
/**
 * Privacy / UU PDP (UU 27/2022) support:
 * - Notice snippet (7 unsur Pasal 21) for every form that collects personal data.
 * - Consent proof log (Pasal 24), age confirmation (Pasal 25).
 * - WordPress personal data exporter & eraser (Pasal 7, 8, 13).
 * - Data subject request form from the profile page (Pasal 14).
 * - Suggested privacy policy text.
 *
 * @package EventChecklist
 */

defined( 'ABSPATH' ) || exit;

/**
 * Privacy.
 */
class ECL_Privacy {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'policy_text' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
		add_action( 'admin_post_ecl_privacy_request', array( __CLASS__, 'handle_request' ) );
		add_action( 'admin_post_ecl_profile', array( __CLASS__, 'handle_profile' ) );
		add_shortcode( 'ecl_privacy_notice', array( __CLASS__, 'sc_notice' ) );
	}

	/**
	 * Controller (pengendali) name & contact.
	 *
	 * @return array [name, contact]
	 */
	public static function controller() {
		return array(
			ecl_opt( 'controller_name', get_bloginfo( 'name' ) ),
			ecl_opt( 'controller_contact', get_option( 'admin_email' ) ),
		);
	}

	/**
	 * Privacy policy URL.
	 *
	 * @return string
	 */
	public static function policy_url() {
		$u = get_privacy_policy_url();
		if ( ! $u && ECL_Policy::page_id() ) {
			$u = get_permalink( ECL_Policy::page_id() );
		}
		return $u ? $u : home_url( '/' );
	}

	/**
	 * [ecl_privacy_notice context="register" button="Kirim"] — place inside any form.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function sc_notice( $atts ) {
		$atts = shortcode_atts( array( 'context' => 'register', 'button' => __( 'Kirim', 'eventchecklist' ) ), $atts, 'ecl_privacy_notice' );
		ob_start();
		self::notice( sanitize_key( $atts['context'] ), sanitize_text_field( $atts['button'] ) );
		return ob_get_clean();
	}

	/**
	 * Notice block (Pasal 21 (1)) — echo inside forms above the submit button.
	 *
	 * @param string $context register|oauth|member_invite|upload.
	 * @param string $button  Submit button label.
	 */
	public static function notice( $context, $button ) {
		list( $name, $contact ) = self::controller();
		$texts = array(
			'register'      => array(
				'data'    => __( 'nama, alamat email, kata sandi (tersimpan terenkripsi), catatan waktu persetujuan, serta (bila diisi) event yang ingin Anda ikuti dan pesan untuk admin event', 'eventchecklist' ),
				'purpose' => __( 'membuat dan mengelola akun Anda, memberi akses ke event tempat Anda diundang, dan mengirim notifikasi tugas/deadline', 'eventchecklist' ),
			),
			'join_request'  => array(
				'data'    => __( 'nama, alamat email, peran yang diminta, dan pesan Anda', 'eventchecklist' ),
				'purpose' => __( 'meneruskan permintaan bergabung ke Ketua/Admin event yang Anda pilih agar dapat ditinjau', 'eventchecklist' ),
			),
			'invite_link'   => array(
				'data'    => __( 'nama, alamat email, serta peran dan divisi yang ditetapkan oleh link undangan', 'eventchecklist' ),
				'purpose' => __( 'menambahkan Anda sebagai anggota tim event yang mengundang', 'eventchecklist' ),
			),
			'member_invite' => array(
				'data'    => __( 'alamat email anggota yang diundang, peran, dan divisi', 'eventchecklist' ),
				'purpose' => __( 'mengirim undangan dan mengatur hak akses anggota tim event', 'eventchecklist' ),
			),
			'upload'        => array(
				'data'    => __( 'file yang Anda unggah beserta nama pengunggah dan waktu unggah', 'eventchecklist' ),
				'purpose' => __( 'penyimpanan dokumen kerja event yang hanya dapat diakses anggota tim berwenang', 'eventchecklist' ),
			),
			'roster'        => array(
				'data'    => __( 'nama, jabatan/peran, divisi, dan nomor telepon anggota tim', 'eventchecklist' ),
				'purpose' => __( 'koordinasi kepanitiaan; hanya terlihat oleh anggota tim event ini', 'eventchecklist' ),
			),
		);
		$t = isset( $texts[ $context ] ) ? $texts[ $context ] : $texts['register'];
		ob_start();
		?>
		<p class="ecl-pdp__lead">
			<?php
			printf(
				/* translators: 1 controller 2 data 3 purpose */
				esc_html__( '%1$s memproses %2$s untuk %3$s.', 'eventchecklist' ),
				'<strong>' . esc_html( $name ) . '</strong>', // phpcs:ignore WordPress.Security.EscapeOutput
				esc_html( $t['data'] ),
				esc_html( $t['purpose'] )
			);
			?>
		</p>
		<ul>
			<li><strong><?php esc_html_e( 'Dasar pemrosesan:', 'eventchecklist' ); ?></strong> <?php esc_html_e( 'pelaksanaan perjanjian penggunaan layanan (UU 27/2022 Pasal 20 ayat 2 huruf b).', 'eventchecklist' ); ?></li>
			<li><strong><?php esc_html_e( 'Tujuan:', 'eventchecklist' ); ?></strong> <?php echo esc_html( $t['purpose'] ); ?>.</li>
			<li><strong><?php esc_html_e( 'Jenis & rincian data:', 'eventchecklist' ); ?></strong> <?php echo esc_html( $t['data'] ); ?>. <?php esc_html_e( 'Kami tidak meminta NIK, tanggal lahir, atau data spesifik.', 'eventchecklist' ); ?></li>
			<li><strong><?php esc_html_e( 'Masa retensi:', 'eventchecklist' ); ?></strong>
				<?php
				/* translators: %d months */
				printf( esc_html__( 'selama akun aktif; data event disimpan hingga %d bulan setelah event selesai lalu dihapus/anonimkan, kecuali wajib disimpan menurut hukum.', 'eventchecklist' ), (int) ecl_opt( 'retention_months', 12 ) );
				?>
			</li>
			<li><strong><?php esc_html_e( 'Jangka waktu pemrosesan:', 'eventchecklist' ); ?></strong> <?php esc_html_e( 'sejak pendaftaran sampai akun dihapus atau Anda menarik diri dari event.', 'eventchecklist' ); ?></li>
			<li><strong><?php esc_html_e( 'Penerima:', 'eventchecklist' ); ?></strong> <?php esc_html_e( 'anggota tim event sesuai peran; penyedia hosting & email situs ini (prosesor). Masuk dengan Google berarti data akun diterima dari Google LLC yang berada di luar negeri (Pasal 56).', 'eventchecklist' ); ?></li>
			<li><strong><?php esc_html_e( 'Riwayat akses:', 'eventchecklist' ); ?></strong>
				<?php
				printf(
					/* translators: 1 IP wording 2 days */
					esc_html__( 'waktu masuk/keluar, halaman yang dibuka, aksi, %1$s, dan jenis perangkat dicatat untuk keamanan sistem dan akun (kepentingan yang sah, Pasal 20 ayat 2 huruf f), disimpan %2$d hari lalu dihapus otomatis.', 'eventchecklist' ),
					ecl_opt( 'log_full_ip', 1 ) ? esc_html__( 'alamat IP', 'eventchecklist' ) : esc_html__( 'alamat IP (disamarkan)', 'eventchecklist' ),
					(int) ecl_opt( 'log_retention_days', 180 )
				);
				?>
			</li>
			<li><strong><?php esc_html_e( 'Hak Anda:', 'eventchecklist' ); ?></strong> <?php esc_html_e( 'mengakses, memperbaiki, meminta salinan, menghapus, menarik persetujuan, dan mengajukan keberatan (Pasal 5–13), melalui menu Profil atau', 'eventchecklist' ); ?> <?php echo esc_html( $contact ); ?>. <?php esc_html_e( 'Permintaan diproses paling lama 3 × 24 jam.', 'eventchecklist' ); ?></li>
		</ul>
		<p class="ecl-pdp__btn">
			<?php
			printf(
				/* translators: 1 button 2 controller */
				esc_html__( 'Dengan menekan "%1$s", Anda meminta %2$s memproses data di atas sesuai rincian tersebut.', 'eventchecklist' ),
				esc_html( $button ),
				esc_html( $name )
			);
			?>
		</p>
		<?php
		$body = ob_get_clean();
		?>
		<div class="ecl-pdp">
			<input type="hidden" name="pdp_context" value="<?php echo esc_attr( $context ); ?>">
			<input type="hidden" name="pdp_notice_version" value="<?php echo esc_attr( ecl_notice_version() ); ?>">
			<?php
			self::info(
				__( 'Data di formulir ini diproses sesuai UU PDP.', 'eventchecklist' ),
				$body
			);
			?>
		</div>
		<?php
	}

	/**
	 * Compact one-line privacy note with the full text in a popup.
	 * Uses the native Popover API (no script needed in current browsers).
	 *
	 * @param string $line  Short visible sentence (plain text).
	 * @param string $body  Popup HTML (already escaped).
	 * @param string $title Popup title.
	 */
	public static function info( $line, $body, $title = '' ) {
		static $n = 0;
		$id    = 'ecl-pdp-' . ( ++$n ) . '-' . wp_rand( 100, 999 );
		$title = $title ? $title : __( 'Informasi data pribadi', 'eventchecklist' );
		?>
		<p class="ecl-pdpline">
			<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/></svg>
			<span><?php echo esc_html( $line ); ?></span>
			<button type="button" class="ecl-pdpline__btn" popovertarget="<?php echo esc_attr( $id ); ?>" aria-haspopup="dialog"><?php esc_html_e( 'Info data pribadi', 'eventchecklist' ); ?></button>
			<a class="ecl-pdpline__a" href="<?php echo esc_url( self::policy_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Kebijakan Privasi', 'eventchecklist' ); ?></a>
		</p>
		<div class="ecl-pdpop" id="<?php echo esc_attr( $id ); ?>" popover role="dialog" aria-labelledby="<?php echo esc_attr( $id ); ?>-t">
			<div class="ecl-pdpop__h">
				<strong id="<?php echo esc_attr( $id ); ?>-t"><?php echo esc_html( $title ); ?></strong>
				<button type="button" class="ecl-pdpop__x" popovertarget="<?php echo esc_attr( $id ); ?>" popovertargetaction="hide" aria-label="<?php esc_attr_e( 'Tutup', 'eventchecklist' ); ?>">×</button>
			</div>
			<div class="ecl-pdpop__b">
				<?php echo $body; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by caller. ?>
				<p class="ecl-pdpop__f"><a href="<?php echo esc_url( self::policy_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Baca Kebijakan Privasi lengkap', 'eventchecklist' ); ?></a></p>
			</div>
		</div>
		<?php
	}

	/**
	 * Suggested privacy policy content (Settings → Privacy).
	 */
	public static function policy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$c = '<h2>Event Checklist Pro</h2>'
			. '<p><strong>Data yang dikumpulkan:</strong> nama, email, kata sandi terenkripsi; ID akun Google bila Anda memilih masuk dengan Google; peran & divisi dalam event; data kerja (tugas, komentar, file unggahan); nama, jabatan, dan nomor telepon anggota panitia/vendor yang diinput oleh pengurus event; catatan persetujuan (waktu, versi teks, hash IP).</p>'
			. '<p><strong>Dasar & tujuan:</strong> pelaksanaan perjanjian layanan (UU 27/2022 Pasal 20 ayat 2 huruf b) untuk mengelola kepanitiaan event. Tidak ada pelacakan iklan, Pixel, atau Google Fonts eksternal.</p>'
			. '<p><strong>Pihak penerima:</strong> anggota tim event sesuai hak akses; penyedia hosting/email. Login dengan Google melibatkan Google LLC (transfer data lintas negara, Pasal 56). Kebijakan lengkap dibuat otomatis di halaman Kebijakan Privasi.</p>'
			. '<p><strong>Retensi:</strong> data akun selama akun aktif; data event hingga ' . (int) ecl_opt( 'retention_months', 12 ) . ' bulan setelah event selesai; log persetujuan disimpan sebagai bukti sesuai Pasal 24; riwayat akses (waktu masuk/keluar, halaman yang dibuka, aksi, ' . ( ecl_opt( 'log_full_ip', 1 ) ? 'alamat IP' : 'alamat IP yang disamarkan' ) . ', dan jenis perangkat) disimpan ' . (int) ecl_opt( 'log_retention_days', 180 ) . ' hari untuk keamanan sistem dan akun (kepentingan yang sah, Pasal 20 ayat 2 huruf f) lalu dihapus otomatis.</p>'
			. '<p><strong>Keamanan:</strong> file event disimpan di direktori privat dan hanya dapat diunduh oleh anggota berwenang; email notifikasi tidak memuat data keuangan atau data spesifik.</p>'
			. '<p><strong>Hak subjek data:</strong> akses, perbaikan, salinan, penghapusan, penarikan persetujuan, dan keberatan melalui halaman Profil atau kontak pengendali. Permintaan ditanggapi maksimal 3 × 24 jam. Kebocoran data diberitahukan paling lambat 3 × 24 jam (Pasal 46).</p>';
		wp_add_privacy_policy_content( 'Event Checklist Pro', wp_kses_post( $c ) );
	}

	/**
	 * Register exporter.
	 *
	 * @param array $ex Exporters.
	 * @return array
	 */
	public static function register_exporter( $ex ) {
		$ex['eventchecklist'] = array(
			'exporter_friendly_name' => __( 'Event Checklist Pro', 'eventchecklist' ),
			'callback'               => array( __CLASS__, 'exporter' ),
		);
		return $ex;
	}

	/**
	 * Register eraser.
	 *
	 * @param array $er Erasers.
	 * @return array
	 */
	public static function register_eraser( $er ) {
		$er['eventchecklist'] = array(
			'eraser_friendly_name' => __( 'Event Checklist Pro', 'eventchecklist' ),
			'callback'             => array( __CLASS__, 'eraser' ),
		);
		return $er;
	}

	/**
	 * Export personal data.
	 *
	 * @param string $email Email.
	 * @param int    $page  Page.
	 * @return array
	 */
	public static function exporter( $email, $page = 1 ) {
		global $wpdb;
		$data = array();
		$user = get_user_by( 'email', $email );
		$uid  = $user ? (int) $user->ID : 0;

		$members = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . ECL_Install::table( 'members' ) . ' WHERE email = %s OR (user_id > 0 AND user_id = %d)', strtolower( $email ), $uid ) ); // phpcs:ignore WordPress.DB
		$roles   = ECL_Modules::event_roles();
		foreach ( $members as $m ) {
			$ev     = ECL_Repo::event( $m->event_id );
			$data[] = array(
				'group_id'    => 'ecl-membership',
				'group_label' => __( 'Keanggotaan Event', 'eventchecklist' ),
				'item_id'     => 'ecl-member-' . $m->id,
				'data'        => array(
					array( 'name' => __( 'Event', 'eventchecklist' ), 'value' => $ev ? $ev->title : '#' . $m->event_id ),
					array( 'name' => __( 'Peran', 'eventchecklist' ), 'value' => isset( $roles[ $m->role ] ) ? $roles[ $m->role ] : $m->role ),
					array( 'name' => __( 'Jabatan', 'eventchecklist' ), 'value' => $m->position ),
					array( 'name' => __( 'Bergabung', 'eventchecklist' ), 'value' => $m->created_at ),
				),
			);
		}
		if ( $uid ) {
			foreach ( ECL_Join::requests( array( 'user_id' => $uid ) ) as $r ) {
				$ev     = ECL_Repo::event( $r->event_id );
				$data[] = array(
					'group_id'    => 'ecl-requests',
					'group_label' => __( 'Permintaan Bergabung', 'eventchecklist' ),
					'item_id'     => 'ecl-request-' . $r->id,
					'data'        => array(
						array( 'name' => __( 'Event', 'eventchecklist' ), 'value' => $ev ? $ev->title : '#' . $r->event_id ),
						array( 'name' => __( 'Peran', 'eventchecklist' ), 'value' => isset( $roles[ $r->role ] ) ? $roles[ $r->role ] : $r->role ),
						array( 'name' => __( 'Pesan', 'eventchecklist' ), 'value' => $r->message ),
						array( 'name' => __( 'Status', 'eventchecklist' ), 'value' => $r->status ),
						array( 'name' => __( 'Waktu', 'eventchecklist' ), 'value' => $r->created_at ),
					),
				);
			}
		}
		$consents = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . ECL_Install::table( 'consents' ) . ' WHERE email = %s OR (user_id > 0 AND user_id = %d)', strtolower( $email ), $uid ) ); // phpcs:ignore WordPress.DB
		foreach ( $consents as $c ) {
			$data[] = array(
				'group_id'    => 'ecl-consents',
				'group_label' => __( 'Catatan Persetujuan / Pemberitahuan', 'eventchecklist' ),
				'item_id'     => 'ecl-consent-' . $c->id,
				'data'        => array(
					array( 'name' => __( 'Konteks', 'eventchecklist' ), 'value' => $c->context ),
					array( 'name' => __( 'Tujuan', 'eventchecklist' ), 'value' => $c->purpose ),
					array( 'name' => __( 'Versi teks', 'eventchecklist' ), 'value' => $c->notice_version ),
					array( 'name' => __( 'Waktu', 'eventchecklist' ), 'value' => $c->created_at ),
				),
			);
		}
		if ( $uid ) {
			$comments = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . ECL_Install::table( 'activity' ) . " WHERE user_id = %d AND type = 'comment'", $uid ) ); // phpcs:ignore WordPress.DB
			foreach ( $comments as $c ) {
				$data[] = array(
					'group_id'    => 'ecl-comments',
					'group_label' => __( 'Komentar', 'eventchecklist' ),
					'item_id'     => 'ecl-comment-' . $c->id,
					'data'        => array(
						array( 'name' => __( 'Komentar', 'eventchecklist' ), 'value' => $c->message ),
						array( 'name' => __( 'Waktu', 'eventchecklist' ), 'value' => $c->created_at ),
					),
				);
			}
			$logs = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . ECL_Install::table( 'access_log' ) . ' WHERE user_id = %d ORDER BY id DESC LIMIT 1000', $uid ) ); // phpcs:ignore WordPress.DB
			$lt   = ECL_Log::types();
			foreach ( $logs as $l ) {
				$data[] = array(
					'group_id'    => 'ecl-access-log',
					'group_label' => __( 'Riwayat Akses', 'eventchecklist' ),
					'item_id'     => 'ecl-log-' . $l->id,
					'data'        => array(
						array( 'name' => __( 'Waktu', 'eventchecklist' ), 'value' => $l->created_at ),
						array( 'name' => __( 'Jenis', 'eventchecklist' ), 'value' => $lt[ $l->type ][0] ?? $l->type ),
						array( 'name' => __( 'Objek', 'eventchecklist' ), 'value' => $l->object ),
						array( 'name' => __( 'Detail', 'eventchecklist' ), 'value' => $l->detail ),
						array( 'name' => __( 'IP', 'eventchecklist' ), 'value' => $l->ip ),
						array( 'name' => __( 'Perangkat', 'eventchecklist' ), 'value' => $l->device ),
					),
				);
			}
			foreach ( array( 'google', 'facebook' ) as $p ) {
				$v = get_user_meta( $uid, 'ecl_' . $p . '_id', true );
				if ( $v ) {
					$data[] = array(
						'group_id'    => 'ecl-social',
						'group_label' => __( 'Akun Login Sosial', 'eventchecklist' ),
						'item_id'     => 'ecl-social-' . $p,
						'data'        => array( array( 'name' => ucfirst( $p ) . ' ID', 'value' => $v ) ),
					);
				}
			}
		}
		return array( 'data' => $data, 'done' => true );
	}

	/**
	 * Erase / anonymize personal data.
	 *
	 * @param string $email Email.
	 * @param int    $page  Page.
	 * @return array
	 */
	public static function eraser( $email, $page = 1 ) {
		global $wpdb;
		$user    = get_user_by( 'email', $email );
		$uid     = $user ? (int) $user->ID : 0;
		$removed = 0;
		$retain  = array();

		$removed += (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . ECL_Install::table( 'members' ) . ' WHERE email = %s OR (user_id > 0 AND user_id = %d)', strtolower( $email ), $uid ) ); // phpcs:ignore WordPress.DB
		if ( $uid ) {
			$removed += (int) $wpdb->query( $wpdb->prepare( 'UPDATE ' . ECL_Install::table( 'activity' ) . " SET message = %s WHERE user_id = %d AND type = 'comment'", __( '[komentar dihapus atas permintaan pemilik data]', 'eventchecklist' ), $uid ) ); // phpcs:ignore WordPress.DB
			$wpdb->query( $wpdb->prepare( 'UPDATE ' . ECL_Install::table( 'activity' ) . ' SET user_id = 0 WHERE user_id = %d', $uid ) ); // phpcs:ignore WordPress.DB
			$removed += (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . ECL_Install::table( 'requests' ) . ' WHERE user_id = %d', $uid ) ); // phpcs:ignore WordPress.DB
			$removed += (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . ECL_Install::table( 'access_log' ) . ' WHERE user_id = %d', $uid ) ); // phpcs:ignore WordPress.DB
			foreach ( array( 'google', 'facebook' ) as $p ) {
				if ( delete_user_meta( $uid, 'ecl_' . $p . '_id' ) ) {
					++$removed;
				}
			}
			$retain[] = __( 'Dokumen/file kerja event yang Anda unggah tetap disimpan sebagai arsip milik penyelenggara event (pengendali); hubungi admin event untuk penghapusan.', 'eventchecklist' );
		}
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . ECL_Install::table( 'consents' ) . ' SET email = %s WHERE email = %s', 'anon-' . substr( hash( 'sha256', strtolower( $email ) ), 0, 12 ), strtolower( $email ) ) ); // phpcs:ignore WordPress.DB
		$retain[] = __( 'Catatan persetujuan disimpan dalam bentuk anonim sebagai bukti kepatuhan (Pasal 24).', 'eventchecklist' );

		return array(
			'items_removed'  => $removed,
			'items_retained' => true,
			'messages'       => $retain,
			'done'           => true,
		);
	}

	/**
	 * Data subject request from profile (export / erase) → WP core confirmation flow.
	 */
	public static function handle_request() {
		if ( ! is_user_logged_in() || ! isset( $_POST['_ecl_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_ecl_nonce'] ) ), 'ecl_privacy_request' ) ) {
			wp_die( esc_html__( 'Sesi kedaluwarsa.', 'eventchecklist' ), 403 );
		}
		$type = isset( $_POST['request_type'] ) && 'remove_personal_data' === $_POST['request_type'] ? 'remove_personal_data' : 'export_personal_data';
		$req  = wp_create_user_request( wp_get_current_user()->user_email, $type );
		$back = ECL_Frontend::url( array( 'ecl_view' => 'profile' ) );
		if ( is_wp_error( $req ) ) {
			ECL_Auth::back( $back, $req->get_error_message() );
		}
		wp_send_user_request( $req );
		ECL_Auth::back( $back, __( 'Permintaan tercatat. Cek email Anda untuk konfirmasi; admin akan memproses maksimal 3 × 24 jam.', 'eventchecklist' ), 'ok' );
	}

	/**
	 * Profile update (name, email notifications).
	 */
	public static function handle_profile() {
		if ( ! is_user_logged_in() || ! isset( $_POST['_ecl_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_ecl_nonce'] ) ), 'ecl_profile' ) ) {
			wp_die( esc_html__( 'Sesi kedaluwarsa.', 'eventchecklist' ), 403 );
		}
		$uid  = get_current_user_id();
		$name = isset( $_POST['display_name'] ) ? sanitize_text_field( wp_unslash( $_POST['display_name'] ) ) : '';
		if ( $name ) {
			wp_update_user( array( 'ID' => $uid, 'display_name' => $name ) );
		}
		update_user_meta( $uid, 'ecl_mute_email', empty( $_POST['notify_email'] ) ? 1 : 0 );
		$pass = isset( $_POST['new_password'] ) ? (string) wp_unslash( $_POST['new_password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( '' !== $pass ) {
			if ( strlen( $pass ) < 8 ) {
				ECL_Auth::back( ECL_Frontend::url( array( 'ecl_view' => 'profile' ) ), __( 'Kata sandi minimal 8 karakter.', 'eventchecklist' ) );
			}
			wp_set_password( $pass, $uid );
			wp_set_auth_cookie( $uid, false, is_ssl() );
		}
		ECL_Auth::back( ECL_Frontend::url( array( 'ecl_view' => 'profile' ) ), __( 'Profil diperbarui.', 'eventchecklist' ), 'ok' );
	}
}
